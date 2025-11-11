<?php

namespace App\Http\Controllers;

use App\Models\File;
use Inertia\Inertia;
use App\Models\Report;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Rules\GitlabLinkMatchesStudentLogin;

class StudentController extends Controller
{
    // Страница студента
    public function index()
    {
        $student = Auth::guard('student')->user();

        if (!$student) {   
            return response()->json(['error' => 'Пользователь не аутентифицирован.'], 401); 
        }

        // Загружаем файлы студента
        $student = Student::with('files')->find($student->id);

        // Формируем полное имя
        $fullName = trim("{$student->surname} {$student->name} {$student->patronymic}");

        return Inertia::render('Student/Index', [
            'student' => [
                'id' => $student->id,
                'fullName' => $fullName,
                'group' => $student->group,
                'login' => $student->login,
                'plan' => $student->plan,
                'files' => $student->files,
            ],
        ]);
    }

    // Логаут студента
    public function logout()
    {
        Auth::guard('student')->logout();
        return redirect('/login');
    }

    public function updateGitlabLink(Request $request)
    {
        $student = Auth::guard('student')->user();

        $request->validate([
            'reference' => [
                'required',
                'url',
                'max:255',
                new GitlabLinkMatchesStudentLogin,
            ]
        ]);

        // Создаем или обновляем запись в files
        $file = File::updateOrCreate(
            [
                'students_id' => $student->id
            ],
            [
                'reference' => $request->reference,
                'status' => 'loaded',
                'date' => now(),
            ]
        );

        return redirect()->back()->with('success', 'Ссылка успешно сохранена!');
    }

   

    public function getReports(Request $request)
    {
        try {
            $student = Auth::guard('student')->user();
            
            if (!$student) {
                return response()->json(['error' => 'Не авторизован'], 401);
            }

            Log::info('Loading reports for student: ' . $student->id);

            $reports = Report::where('students_id', $student->id)
                ->with(['orderDetails' => function($query) {
                    $query->latest()->limit(1);
                }, 'mistakes'])
                ->latest()
                ->get()
                ->map(function($report) {
                    $latestReview = $report->orderDetails->first();
                    $recentMistakes = $report->mistakes->take(3);
                    
                    // Получаем все критерии для этой работы из БД
                    $allCriteria = $this->getAllCriteriaForReport($report);
                    
                    // Получаем найденные критерии (те, которых нет в ошибках)
                    $foundCriteria = $this->getFoundCriteria($allCriteria, $report->mistakes);
                    
                    return [
                        'id' => $report->id,
                        'title' => $report->title ?? 'Без названия',
                        'status' => $report->status ?? 'new',
                        'created_at' => $report->created_at?->toISOString() ?? now()->toISOString(),
                        'updated_at' => $report->updated_at?->toISOString() ?? now()->toISOString(),
                        'latest_review' => $latestReview ? [
                            'id' => $latestReview->id,
                            'status' => $latestReview->status,
                            'remarks' => $latestReview->remarks,
                            'created_at' => $latestReview->created_at?->toISOString(),
                        ] : null,
                        'mistakes_count' => $report->mistakes->count(),
                        'recent_mistakes' => $recentMistakes->map(function($mistake) {
                            return [
                                'id' => $mistake->id,
                                'title' => $mistake->title ?? 'Ошибка',
                            ];
                        }),
                        // Добавляем информацию о критериях
                        'all_criteria' => $allCriteria,
                        'found_criteria' => $foundCriteria,
                        'found_criteria_count' => count($foundCriteria),
                        'total_criteria_count' => count($allCriteria),
                    ];
                });

            Log::info('Reports loaded successfully: ' . $reports->count() . ' reports found');

            return response()->json($reports);

        } catch (\Exception $e) {
            Log::error('Error loading reports: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'error' => 'Внутренняя ошибка сервера',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Получить все критерии для отчета из базы данных
     */
    private function getAllCriteriaForReport($report)
    {
        try {
            // Получаем все критерии из базы данных
            $criteria = DB::table('criterias')
                ->join('subsections', 'criterias.subsection_id', '=', 'subsections.id')
                ->join('sections', 'subsections.section_id', '=', 'sections.id')
                ->select(
                    'criterias.id',
                    'criterias.criteria_name as title',
                    'subsections.subsection_name as section_title',
                    'sections.section_name as main_section'
                )
                ->orderBy('sections.order')
                ->orderBy('subsections.order')
                ->orderBy('criterias.order')
                ->get();

            // Форматируем критерии для фронтенда
            $formattedCriteria = [];
            foreach ($criteria as $criterion) {
                $formattedCriteria[] = [
                    'id' => $criterion->id,
                    'title' => $criterion->title,
                    'description' => "Раздел: {$criterion->main_section} -> {$criterion->section_title}",
                    'section' => $criterion->section_title,
                    'main_section' => $criterion->main_section
                ];
            }

            return $formattedCriteria;

        } catch (\Exception $e) {
            Log::error('Error loading criteria from database: ' . $e->getMessage());
            
            // Fallback - возвращаем базовые критерии если БД недоступна
            return [
                ['id' => 1, 'title' => 'Наличие README файла', 'description' => 'Файл README.md должен содержать описание проекта'],
                ['id' => 2, 'title' => 'Структура проекта', 'description' => 'Проект должен иметь правильную структуру папок'],
            ];
        }
    }

    /**
     * Получить найденные критерии (те, которых нет в ошибках)
     */
    private function getFoundCriteria($allCriteria, $mistakes)
    {
        $mistakeTitles = $mistakes->pluck('title')->toArray();
        
        $found = [];
        foreach ($allCriteria as $criterion) {
            // Если критерия нет в ошибках - значит он найден
            $isFound = true;
            foreach ($mistakeTitles as $mistakeTitle) {
                if (str_contains($mistakeTitle, $criterion['title']) || 
                    str_contains($criterion['title'], $mistakeTitle)) {
                    $isFound = false;
                    break;
                }
            }
            
            if ($isFound) {
                $found[] = $criterion;
            }
        }
        
        return $found;
    }

  public function generatePDF()
{
    try {
        $student = Auth::guard('student')->user();
        
        if (!$student) {
            return response()->json(['error' => 'Не авторизован'], 401);
        }

        Log::info('Starting PDF generation for student: ' . $student->id);

        // Получаем отчеты
        $reports = Report::where('students_id', $student->id)
            ->with(['mistakes', 'orderDetails'])
            ->latest()
            ->get();

        Log::info('Found ' . $reports->count() . ' reports for PDF generation');

        // Упрощаем - используем только базовые данные без сложных критериев
        $fullName = trim("{$student->surname} {$student->name} {$student->patronymic}");

        // Создаем простой PDF
        $pdf = PDF::loadView('student.report-pdf', [
            'student' => $student,
            'reports' => $reports,
            'date' => now()->format('d.m.Y H:i')
        ]);

        // Базовые настройки PDF
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOption('defaultFont', 'Arial'); // Используем Arial вместо DejaVu Sans

        $fileName = "отчет_{$student->surname}_{$student->name}_" . now()->format('d-m-Y') . '.pdf';
        
        Log::info('PDF generated successfully: ' . $fileName);

        return $pdf->download($fileName);

    } catch (\Exception $e) {
        Log::error('Error generating PDF: ' . $e->getMessage());
        Log::error('Stack trace: ' . $e->getTraceAsString());
        Log::error('PDF Error details: ', ['exception' => $e]);
        
        return response()->json([
            'error' => 'Ошибка при генерации PDF отчета',
            'message' => $e->getMessage()
        ], 500);
    }
}

    private function getStatusText($status)
    {
        $statuses = [
            'new' => 'На проверке',
            'approved' => 'Одобрено',
            'refinement' => 'Доработка',
            'rejected' => 'Отклонено'
        ];
        
        return $statuses[$status] ?? $status;
    }
}