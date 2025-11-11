<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Report;
use App\Models\Employee;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use App\Models\File;
use Illuminate\Support\Facades\Log;

class EmployeeController extends Controller
{
    public function index()
    {
        $employee = Auth::guard('employee')->user();
        
        if (!$employee) {
            return redirect()->route('login');
        }

        return Inertia::render('Employee/Index', [
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->name,
                'surname' => $employee->surname,
                'patronymic' => $employee->patronymic,
                'fullName' => $employee->fullName,
                'login' => $employee->login,
                'email' => $employee->email ?? null,
                'roles' => $this->getEmployeeRoles($employee),
            ]
        ]);
    }

    private function getEmployeeRoles(Employee $employee): array
    {
        $role = $employee->role;
        
        if (empty($role)) {
            return ['Преподаватель'];
        }
        if (is_array($role)) {
            return $role;
        }
        
        $roles = explode(',', $role);
        $formattedRoles = array_map(function($role) {
            $role = trim($role);
            return match($role) {
                'teacher' => 'Преподаватель',
                'admin' => 'Администратор',
                'employee' => 'Сотрудник',
                'преподаватель' => 'Преподаватель',
                'администратор' => 'Администратор',
                'сотрудник' => 'Сотрудник',
                default => ucfirst($role)
            };
        }, $roles);
        
        return array_filter($formattedRoles);
    }

    public function review(Request $request)
    {
        $query = Student::query()->with('reports');

        if ($request->filled('plan')) {
            $query->where('plan', $request->plan);
        }

        if ($request->filled('group')) {
            $query->where('group', $request->group);
        }

        if ($request->filled('status')) {
            $query->whereHas('reports', function ($q) use ($request) {
                $q->where('status', $request->status);
            });
        }

        $sortBy = $request->get('sortBy', 'surname');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortBy, $sortDirection);

        $students = $query->paginate(15)->through(function ($student) {
            $latestReport = $student->reports->sortByDesc('created_at')->first();
            
            return [
                'id' => $student->id,
                'plan' => $student->plan,
                'group' => $student->group,
                'fullName' => $student->surname . ' ' . $student->name . ' ' . $student->patronymic,
                'project_theme' => $student->project_theme,
                'report_id' => $latestReport ? $latestReport->id : null,
                'status' => [
                    'key' => $latestReport ? $latestReport->status : 'new',
                    'name' => $this->getStatusName($latestReport ? $latestReport->status : 'new')
                ]
            ];
        });

        $availablePlans = Student::distinct()->pluck('plan')->filter()->values();
        $availableGroups = Student::distinct()->pluck('group')->filter()->values();

        return Inertia::render('Employee/Review', [
            'students' => $students,
            'filters' => $request->only(['plan', 'group', 'status', 'sortBy', 'sortDirection']),
            'availablePlans' => $availablePlans,
            'availableGroups' => $availableGroups,
        ]);
    }

    public function createAndShowReport(Student $student)
    {
        try {
            $employee = Auth::guard('employee')->user();
            
            if (!$employee) {
                Log::error('EmployeeController::createAndShowReport - Преподаватель не авторизован');
                return redirect()->route('employee.review')
                    ->with('error', 'Ошибка авторизации. Пожалуйста, войдите снова.');
            }

            Log::info('EmployeeController::createAndShowReport - Начало создания отчета', [
                'student_id' => $student->id,
                'employee_id' => $employee->id
            ]);

            $existingReport = $student->reports()
                ->where('employees_id', $employee->id)
                ->latest()
                ->first();

            if ($existingReport) {
                Log::info('EmployeeController::createAndShowReport - Отчет уже существует', [
                    'report_id' => $existingReport->id
                ]);
                return redirect()->route('employee.report.show', ['report' => $existingReport->id])
                    ->with('info', 'Отчет уже существует');
            }

            $studentLogin = $student->login ?? $student->id;
            
            $file = File::create([
                'students_id' => $student->id,
                'reference' => "https://gitlab.irkat.ru/{$studentLogin}/kp_v.02.git",
                'status' => 'loaded',
                'date' => now(),
            ]);

            Log::info('EmployeeController::createAndShowReport - Файл создан', [
                'file_id' => $file->id
            ]);

            $studentFullName = $student->fullName ?? 
                               ($student->surname . ' ' . $student->name . ' ' . ($student->patronymic ?? ''));
            
            $report = Report::create([
                'title' => 'Курсовая работа: ' . $studentFullName,
                'students_id' => $student->id,
                'employees_id' => $employee->id,
                'files_id' => $file->id,
            ]);

            Log::info('EmployeeController::createAndShowReport - Отчет создан успешно', [
                'report_id' => $report->id
            ]);

            return redirect()->route('employee.report.show', ['report' => $report->id])
                ->with('success', 'Карточка работы успешно создана!');

        } catch (\Exception $e) {
            Log::error('EmployeeController::createAndShowReport - Ошибка при создании отчета', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'student_id' => $student->id ?? null
            ]);

            return redirect()->route('employee.review')
                ->with('error', 'Ошибка при создании отчета: ' . $e->getMessage());
        }
    }

    public function storeReport(Request $request, Student $student)
    {
        $validated = $request->validate([
            'status' => 'required|in:new,approved,refinement,rejected',
            'comment' => 'nullable|string',
        ]);

        $employee = Auth::guard('employee')->user();
        $report = Report::updateOrCreate(
            [
                'students_id' => $student->id,
                'employees_id' => $employee->id
            ],
            [
                'status' => $validated['status'],
                'comment' => $validated['comment'] ?? null,
            ]
        );

        return redirect()->route('employee.report.show', ['report' => $report->id])
            ->with('success', 'Отчёт успешно сохранён');
    }

    public function showReport(Report $report)
    {
        try {
            $report->load([
                'student', 
                'employee', 
                'file', 
                'orderDetails.employee',
                'mistakes.criteria' 
            ]);

            if (!$report->student) {
                $student = Student::find($report->students_id);
                if (!$student) {
                    abort(404, "Студент не найден. ID студента: {$report->students_id}");
                }
                $report->setRelation('student', $student);
            }
            $timezone = 'Asia/Irkutsk';
            $reportData = [
                'id' => $report->id,
                'title' => $report->title,
                'status' => $report->status ?? 'new',
                'comment' => $report->comment,
                'created_at' => $report->created_at ? 
                    $report->created_at->setTimezone($timezone)->format('d.m.Y H:i') : 'Не указано',
                'updated_at' => $report->updated_at ? 
                    $report->updated_at->setTimezone($timezone)->format('d.m.Y H:i') : 'Не указано',
                'created_at_raw' => $report->created_at ? 
                    $report->created_at->setTimezone($timezone)->toISOString() : null,
                'updated_at_raw' => $report->updated_at ? 
                    $report->updated_at->setTimezone($timezone)->toISOString() : null,
            ];

            $studentData = [
                'id' => $report->student->id,
                'fullName' => $report->student->fullName,
                'group' => $report->student->group,
                'plan' => $report->student->plan,
                'project_theme' => $report->student->project_theme,
            ];

            $orderDetailsData = $report->orderDetails->map(function($detail) use ($timezone) {
                return [
                    'id' => $detail->id,
                    'status' => $detail->status,
                    'remarks' => $detail->remarks,
                    'analysis_result' => $detail->analysis_result ? json_decode($detail->analysis_result, true) : null,
                    'employee_name' => $detail->employee->fullName ?? 'Неизвестно',
                    'created_at' => $detail->created_at ? 
                        $detail->created_at->setTimezone($timezone)->format('d.m.Y H:i') : 'Не указано',
                    'created_at_raw' => $detail->created_at ? 
                        $detail->created_at->setTimezone($timezone)->toISOString() : null,
                ];
            })->toArray();

            $mistakesData = $report->mistakes->map(function($mistake) use ($timezone) {
                return [
                    'id' => $mistake->id,
                    'title' => $mistake->title,
                    'criteria_id' => $mistake->criterias_id,
                    'criteria_name' => $mistake->criteria->criteria_name ?? null,
                    'created_at' => $mistake->created_at ? 
                        $mistake->created_at->setTimezone($timezone)->format('d.m.Y H:i') : 'Не указано',
                    'created_at_raw' => $mistake->created_at ? 
                        $mistake->created_at->setTimezone($timezone)->toISOString() : null,
                ];
            })->toArray();

            return Inertia::render('Employee/Show', [
                'report' => $reportData,
                'student' => $studentData,
                'orderDetails' => $orderDetailsData,
                'mistakes' => $mistakesData, 
                'flash' => [
                    'success' => session('success'),
                    'error' => session('error'),
                    'info' => session('info'),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in showReport method', [
                'error' => $e->getMessage(),
                'report_id' => $report->id ?? 'unknown',
            ]);
            
            return redirect()->route('employee.review')
                ->with('error', 'Ошибка при загрузке отчета: ' . $e->getMessage());
        }
    }

    public function createReport(Student $student)
    {
        return Inertia::render('Employee/CreateReport', [
            'student' => [
                'id' => $student->id,
                'fullName' => $student->fullName,
                'group' => $student->group,
                'plan' => $student->plan,
            ],
        ]);
    }

    private function getStatusName($status)
    {
        return match($status) {
            'approved' => 'Одобрено',
            'refinement' => 'Доработка',
            'rejected' => 'Отказ',
            'new' => 'На проверке',
            default => 'Неизвестно'
        };
    }
}