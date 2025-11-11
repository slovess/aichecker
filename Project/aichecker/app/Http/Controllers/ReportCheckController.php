<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Order;
use App\Models\Report;
use App\Models\Mistake;
use App\Models\OrderDetail;
use App\Services\TocChecker;
use Illuminate\Http\Request;
use App\Services\DocxExtractor;
use App\Services\GitLabFileFetcher;
use App\Services\TitlePageParser;
use App\Services\YandexGptClient;
use App\Services\StructureChecker;
use App\Services\StructureAnalyzer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\TitlePageValidator;
use Illuminate\Support\Facades\Http;

class ReportCheckController extends Controller
{
    /**
     * Отображает страницу проверки с документом и панелью анализа.
     */
    public function show(Report $report)
    {
        // Загружаем связанные данные
        $report->load(['student', 'orderDetails.employee', 'mistakes.criteria']);

        // Получаем временные результаты анализа (флеш-сессия), если есть
        $analysis = session('analysis_result', null);
        $error = session('error', null);

        // Загружаем список секций и подразделов (критерии) с вложенными критериями
        $sections = \App\Models\Section::with(['subsections.criterias' => function($query) {
            $query->orderBy('order');
        }])->orderBy('id')->get();

        // Преобразуем секции в более удобный формат для фронтенда
        $formattedSections = $sections->map(function($section) {
            return [
                'id' => $section->id,
                'name' => $section->section_name,
                'subsections' => $section->subsections->map(function($subsection) {
                    return [
                        'id' => $subsection->id,
                        'name' => $subsection->subsection_name,
                        'section_id' => $subsection->section_id,
                        'criterias' => $subsection->criterias->map(function($criteria) {
                            return [
                                'id' => $criteria->id,
                                'name' => $criteria->criteria_name,
                                'subsection_id' => $criteria->subsection_id,
                                'order' => $criteria->order
                            ];
                        })
                    ];
                })
            ];
        });

        return Inertia::render('Employee/Check', [
            'report' => $report,
            'student' => $report->student,
            'orderDetails' => $report->orderDetails->map(function($detail) {
                return array_merge($detail->toArray(), [
                    'analysis_result' => $detail->analysis_result ? json_decode($detail->analysis_result, true) : null
                ]);
            }),
            'mistakes' => $report->mistakes->map(function($mistake) {
                return [
                    'id' => $mistake->id,
                    'title' => $mistake->title,
                    'criteria_id' => $mistake->criterias_id,
                    'criteria_name' => $mistake->criteria->criteria_name ?? null,
                    'created_at' => $mistake->created_at,
                ];
            }),
            'sections' => $formattedSections,
            'flash' => session()->get('flash', []),
            'downloadUrl' => route('employee.report.document.download', $report),
            'analysisResult' => $analysis,
            'analysisError' => $error,
        ]);
    }

    /**
     * Сохраняет результаты проверки преподавателя.
     */
    public function submitReview(Request $request, Report $report)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:approved,refinement,rejected'],
            'remarks' => ['required', 'string', 'min:10'],
            'structure_results' => ['sometimes', 'array'], // Результаты проверки структуры
        ]);

        // Получаем текущего аутентифицированного преподавателя
        $employee = Auth::guard('employee')->user();
        
        // Загружаем студента, если он еще не загружен
        $report->load('student');

        // Начинаем транзакцию для сохранения всех данных
        DB::transaction(function () use ($report, $employee, $validated) {
            // 1. Создаем "заказ" на проверку
            $order = Order::create([
                'students_id' => $report->student->id,
                'reports_id' => $report->id,
                'date' => now(),
                'type' => 1, // Проверка преподавателем
            ]);

            // 2. Создаем детали этой проверки (вердикт)
            $orderDetail = OrderDetail::create([
                'orders_id' => $order->id,
                'employees_id' => $employee->id,
                'status' => $validated['status'],
                'remarks' => $validated['remarks'],
            ]);

            // 3. Сохраняем результаты проверки структуры документа в mistakes
            if (isset($validated['structure_results'])) {
                $structureResults = is_array($validated['structure_results']) 
                    ? $validated['structure_results'] 
                    : json_decode($validated['structure_results'], true);
                
                if (is_array($structureResults)) {
                    $this->saveStructureMistakes($report, $structureResults, $orderDetail);
                }
            }

            // 4. Сохраняем анализ в order_details для истории
            $orderDetail->update([
                'analysis_result' => json_encode([
                    'structure_check' => $structureResults ?? [],
                    'checked_at' => now()->toDateTimeString(),
                    'checked_by' => $employee->name,
                ])
            ]);
        });

        return to_route('employee.report.show', $report->id)
            ->with('success', 'Результаты проверки успешно сохранены!');
    }

    /**
     * Сохраняет ошибки структуры документа
     */
    private function saveStructureMistakes(Report $report, array $structureResults, OrderDetail $orderDetail)
    {
        // Удаляем предыдущие ошибки для этого отчета
        Mistake::where('reports_id', $report->id)->delete();

        foreach ($structureResults as $result) {
            if (!$result['present']) {
                // Создаем запись об ошибке для отсутствующего критерия
                Mistake::create([
                    'title' => $this->generateMistakeTitle($result),
                    'reports_id' => $report->id,
                    'criterias_id' => $result['criteria_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Логируем сохранение ошибок
        Log::info('Structure mistakes saved', [
            'report_id' => $report->id,
            'order_detail_id' => $orderDetail->id,
            'mistakes_count' => count(array_filter($structureResults, fn($r) => !$r['present']))
        ]);
    }

    /**
     * Генерирует заголовок ошибки (ограниченный 45 символами)
     */
    private function generateMistakeTitle($result)
    {
        // Получаем название критерия из базы данных
        $criteria = DB::table('criterias')
            ->where('id', $result['criteria_id'])
            ->first();

        $criteriaName = $criteria->criteria_name ?? 'Критерий';
        
        // Сокращаем длинное название до 30 символов (чтобы вместить "Отсутствует: ")
        if (mb_strlen($criteriaName) > 30) {
            $criteriaName = mb_substr($criteriaName, 0, 27) . '...';
        }

        $title = "Отсутствует: {$criteriaName}";
        
        // Дополнительная проверка на длину (максимум 45 символов)
        if (mb_strlen($title) > 255) {
            $title = mb_substr($title, 0, 252) . '...';
        }

        return $title;
    }

    /**
     * Безопасно отдает файл для скачивания напрямую из GitLab через API.
     */
    public function serveDocument(Report $report)
    {
        try {
            // Проверяем, что отчет существует и загружен студент
            if (!$report->exists) {
                abort(404, 'Отчет не найден');
            }
            
            $report->load('student');
            
            if (!$report->student) {
                abort(404, 'Студент не найден для данного отчета');
            }
            
            if (empty($report->student->login)) {
                abort(400, 'У студента не указан логин для GitLab');
            }
            
            Log::info('Downloading document directly from GitLab API', [
                'report_id' => $report->id,
                'student_login' => $report->student->login
            ]);

            // Используем GitLab API для прямого скачивания файла
            $gitlabToken = env('GITLAB_PRIVATE_TOKEN');
            if (empty($gitlabToken)) {
                throw new \Exception("Токен доступа к GitLab не настроен");
            }

            $projectPath = urlencode("{$report->student->login}/kp_v.02");
            $gitlabApiUrl = config('app.gitlab_api_url', 'https://gitlab.irkat.ru/api/v4');
            
            // Пробуем разные возможные пути к файлу
            $possiblePaths = [
                'Docs/пз.docx',
                'Docs/ПЗ.docx',
                'docs/пз.docx',
                'docs/ПЗ.docx',
                'пз.docx',
                'ПЗ.docx',
            ];
            
            // Пробуем разные ветки
            $possibleBranches = ['main', 'master', 'develop'];

            foreach ($possibleBranches as $branch) {
                foreach ($possiblePaths as $filePath) {
                    // Правильное кодирование пути для GitLab API
                    // GitLab API требует правильное кодирование пути
                    $encodedFilePath = rawurlencode($filePath);
                    $apiUrl = "{$gitlabApiUrl}/projects/{$projectPath}/repository/files/{$encodedFilePath}/raw?ref={$branch}";
                    
                    try {
                        Log::debug('Trying to download file from GitLab API', [
                            'file_path' => $filePath,
                            'branch' => $branch,
                            'api_url' => $apiUrl
                        ]);
                        
                        $response = Http::withHeaders([
                            'PRIVATE-TOKEN' => $gitlabToken,
                        ])->withOptions([
                            'verify' => false, // Отключаем проверку SSL для внутреннего сервера
                        ])->timeout(60)->get($apiUrl);

                        if ($response->successful()) {
                            $fileName = 'ПЗ_' . $report->student->fullName . '.docx';
                            
                            Log::info('File downloaded successfully from GitLab API', [
                                'file_path' => $filePath,
                                'branch' => $branch,
                                'api_url' => $apiUrl,
                                'file_size' => strlen($response->body())
                            ]);

                            return response($response->body(), 200, [
                                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                                'Content-Length' => strlen($response->body()),
                            ]);
                        } else {
                            Log::debug('GitLab API request failed', [
                                'file_path' => $filePath,
                                'branch' => $branch,
                                'status' => $response->status(),
                                'response' => substr($response->body(), 0, 200)
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::warning('Failed to download file from GitLab API', [
                            'file_path' => $filePath,
                            'branch' => $branch,
                            'error' => $e->getMessage()
                        ]);
                        continue;
                    }
                }
            }

            // Если ни один файл не найден, пробуем через API получить список файлов
            throw new \Exception(
                "Файл документа не найден в репозитории.\n" .
                "Проверьте наличие файла Docs/пз.docx в репозитории: https://gitlab.irkat.ru/{$report->student->login}/kp_v.02"
            );

        } catch (\Throwable $e) {
            Log::error('GitLab API document download failed', [
                'report_id' => $report->id,
                'student_login' => $report->student->login,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            abort(404, 'Ошибка при загрузке документа из GitLab: ' . $e->getMessage());
        }
    }

    public function downloadDocument(Report $report)
    {
        try {
            Log::info('Download document method called', [
                'report_id' => $report->id,
                'student_login' => $report->student->login ?? 'unknown'
            ]);
            
            // Перенаправляем на serveDocument, который теперь скачивает напрямую из GitLab
            return $this->serveDocument($report);
        } catch (\Exception $e) {
            Log::error('Error in downloadDocument', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            abort(500, 'Ошибка при скачивании документа: ' . $e->getMessage());
        }
    }

    /**
     * Запускает анализ документа с помощью YandexGPT и других сервисов.
     */
    public function analyze(
        Report $report,
        GitLabFileFetcher $fetcher,
        DocxExtractor $extractor,
        YandexGptClient $gpt,
        StructureChecker $structureChecker,
        TitlePageParser $titleParser,
        TitlePageValidator $titleValidator,
        TocChecker $tocChecker,
        StructureAnalyzer $structureAnalyzer
    ) {
        $report->load('student');

        // Увеличиваем лимит времени исполнения для долгих операций (загрузка из GitLab, вызов AI)
        if (function_exists('set_time_limit')) {
            @set_time_limit(300); // 5 минут
        }

        try {
            // 1. Получаем путь к файлу из GitLab
            $documentPath = $fetcher->fetchDocument($report->student);

            // 2. Извлекаем текст
            $text = $extractor->extractText($documentPath);

            // 3. Загружаем ВСЕ критерии для структурированного анализа
            $allCriterias = DB::table('criterias')
                ->join('subsections', 'criterias.subsection_id', '=', 'subsections.id')
                ->join('sections', 'subsections.section_id', '=', 'sections.id')
                ->orderBy('subsections.order')
                ->orderBy('criterias.order')
                ->select(
                    'sections.section_name',
                    'subsections.id as subsection_id',
                    'subsections.subsection_name',
                    'criterias.id as criteria_id',
                    'criterias.criteria_name'
                )
                ->get();

            // 4. Проводим автоматические проверки
            $titleValidation = $titleValidator->validate($text);
            $tocData = $tocChecker->detect($text);
            $structureAnalysis = $structureChecker->check($text);

            // 5. Анализируем наличие разделов в тексте с улучшенной логикой
            $autoDetectedCriteria = $this->accurateCriteriaDetection($text, $allCriterias);

            // 6. Создаем структурированные данные для фронтенда
            $structuredCriteria = $this->buildStructuredCriteria($allCriterias, $autoDetectedCriteria);

            // 7. Получаем анализ от AI только для подтверждения
            $aiAnalysis = $this->getAIConfirmation($gpt, $text, $structuredCriteria);

            // 8. Формируем финальный результат
            $result = [
                'title' => $titleParser->parse($text),
                'structure' => $structureAnalysis,
                'title_validation' => $titleValidation,
                'toc' => $tocData,
                'title_analysis' => $structureAnalyzer->analyzeTitlePage($titleValidation),
                'toc_analysis' => $structureAnalyzer->analyzeTableOfContents($tocData),
                // общий анализ
                'ai' => $aiAnalysis,
                // структурированные критерии для фронтенда
                'structured_criteria' => array_values($structuredCriteria),
                // сырые данные для обратной совместимости
                'parsed_criteria' => array_values($structuredCriteria),
            ];

            // 9. Перенаправляем обратно с результатом
            return to_route('employee.report.check.show', $report)
                ->with('analysis_result', $result);

        } catch (\Throwable $e) {
            Log::error('Analysis Error for report ' . $report->id . ': ' . $e->getMessage());
            return to_route('employee.report.check.show', $report)
                ->with('error', 'Ошибка анализа: ' . $e->getMessage());
        } finally {
            // 10. Обязательно очищаем временные файлы
            if (isset($fetcher)) {
                $fetcher->cleanup($report->student);
            }
        }
    }

    /**
     * Точное определение критериев в тексте с улучшенной логикой
     */
    private function accurateCriteriaDetection($text, $allCriterias)
    {
        $results = [];
        $textLower = mb_strtolower($text);
        
        // Разбиваем текст на строки для анализа структуры
        $lines = preg_split('/\r\n|\r|\n/', $text);
        
        // Собираем информацию о разделах
        $sectionPositions = $this->detectSectionPositions($lines);

        foreach ($allCriterias as $criteria) {
            $subsectionId = $criteria->subsection_id;
            $criteriaId = $criteria->criteria_id;
            $subsectionName = $criteria->subsection_name;
            $criteriaName = $criteria->criteria_name;

            if (!isset($results[$subsectionId])) {
                $results[$subsectionId] = [];
            }

            // Улучшенный поиск раздела
            $subsectionFound = $this->findSubsectionWithVariations($subsectionName, $lines, $sectionPositions);
            
            // Поиск содержания с учетом контекста раздела
            $criteriaFound = $this->findCriteriaInContext($criteriaName, $text, $subsectionFound, $sectionPositions);

            $results[$subsectionId][$criteriaId] = [
                'present' => $subsectionFound && $criteriaFound,
                'subsection_found' => $subsectionFound,
                'criteria_found' => $criteriaFound,
                'comment' => $this->generateDetailedComment($subsectionFound, $criteriaFound, $subsectionName, $criteriaName)
            ];
        }

        return $results;
    }

    /**
     * Определяет позиции разделов в документе
     */
    private function detectSectionPositions($lines)
    {
        $positions = [];
        $currentSection = '';
        
        foreach ($lines as $index => $line) {
            $trimmedLine = trim($line);
            
            // Определяем заголовки разделов (с номерами типа "1.1", "2.3" и т.д.)
            if (preg_match('/^\d+\.\d+\s+.+$/', $trimmedLine) || 
                preg_match('/^\d+\.\s+.+$/', $trimmedLine)) {
                $currentSection = $trimmedLine;
                $positions[$index] = [
                    'type' => 'subsection',
                    'title' => $trimmedLine,
                    'content_start' => $index + 1
                ];
            }
            // Определяем основные разделы (только цифра)
            elseif (preg_match('/^\d+\s+.+$/', $trimmedLine)) {
                $currentSection = $trimmedLine;
                $positions[$index] = [
                    'type' => 'section', 
                    'title' => $trimmedLine,
                    'content_start' => $index + 1
                ];
            }
        }
        
        return $positions;
    }

    /**
     * Поиск раздела с учетом различных вариантов написания
     */
    private function findSubsectionWithVariations($subsectionName, $lines, $sectionPositions)
    {
        $cleanTarget = $this->normalizeSectionName($subsectionName);
        $variations = $this->generateNameVariations($subsectionName);
        
        foreach ($lines as $index => $line) {
            $cleanLine = $this->normalizeSectionName($line);
            
            // Проверяем основное название и варианты
            foreach ($variations as $variation) {
                if (strpos($cleanLine, $variation) !== false) {
                    return true;
                }
            }
            
            // Дополнительная проверка для ключевых разделов
            if ($this->isKeySectionMatch($cleanTarget, $cleanLine)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Нормализация названия раздела для сравнения
     */
    private function normalizeSectionName($name)
    {
        // Убираем нумерацию в начале (типа "1.1", "4.3.1" и т.д.)
        $cleaned = preg_replace('/^\d+\.?\d*\.?\d*\s*/', '', $name);
        // Приводим к нижнему регистру
        $cleaned = mb_strtolower(trim($cleaned));
        // Убираем только специальные символы, но оставляем буквы, цифры, пробелы и дефисы
        $cleaned = preg_replace('/[^\w\sа-яё\-:()]/u', '', $cleaned);
        // Заменяем множественные пробелы на один
        $cleaned = preg_replace('/\s+/', ' ', $cleaned);
        
        return trim($cleaned);
    }

    /**
     * Генерация вариантов написания названия раздела
     */
    private function generateNameVariations($name)
    {
        $clean = $this->normalizeSectionName($name);
        $variations = [$clean];
        
        // Основные разделы
        $sectionVariations = [
            'введение' => ['введение', 'вводная часть', 'актуальность'],
            'описание предметной области' => ['описание предметной области', 'предметная область', 'описание области'],
            'анализ инструментальных средств для разработки' => [
                'анализ инструментальных средств', 
                'инструментальные средства',
                'анализ средств разработки',
                'средства разработки'
            ],
            'техническое задание' => ['техническое задание', 'тз', 'задание на разработку'],
            'проектирование информационной системы' => [
                'проектирование информационной системы',
                'проектирование ис',
                'проектирование системы',
                'архитектура системы'
            ],
            'структурная схема информационной системы' => [
                'структурная схема',
                'структурная схема ис',
                'архитектура системы',
                'структура системы'
            ],
            'функциональная схема информационной системы' => [
                'функциональная схема',
                'функциональная схема ис',
                'функции системы',
                'функционал системы'
            ],
            'проектирование базы данных' => [
                'проектирование базы данных',
                'проектирование бд',
                'модель базы данных',
                'структура базы данных'
            ],
            'проектирование пользовательского интерфейса' => [
                'проектирование пользовательского интерфейса',
                'проектирование интерфейса',
                'дизайн интерфейса',
                'ui/ux проектирование'
            ],
            'разработка информационной системы' => [
                'разработка информационной системы',
                'разработка ис',
                'реализация системы',
                'создание системы'
            ],
            'разработка интерфейса информационной системы' => [
                'разработка интерфейса',
                'реализация интерфейса',
                'создание интерфейса',
                'frontend разработка'
            ],
            'разработка базы данных информационной системы' => [
                'разработка базы данных',
                'реализация бд',
                'создание базы данных',
                'backend разработка'
            ],
            'тестирование информационной системы' => [
                'тестирование информационной системы',
                'тестирование ис',
                'проверка системы',
                'отладка системы'
            ],
            'документирование программного продукта' => [
                'документирование',
                'документация',
                'описание программного продукта',
                'руководства'
            ],
            'руководство пользователя информационной системой' => [
                'руководство пользователя',
                'руководство пользователя ис',
                'инструкция пользователя',
                'руководство по эксплуатации'
            ],
            'заключение' => ['заключение', 'выводы', 'итоги', 'результаты'],
            'список используемых источников' => [
                'список используемых источников',
                'список источников',
                'список литературы',
                'библиографический список',
                'литература'
            ],
            'приложение а - техническое задание' => [
                'приложение а',
                'техническое задание',
                'приложение а техническое задание',
                'тз приложение'
            ],
            'приложение б - листинг' => [
                'приложение б',
                'листинг',
                'приложение б листинг',
                'код программы',
                'исходный код'
            ]
        ];

        // Находим соответствующие варианты для текущего раздела
        foreach ($sectionVariations as $section => $vars) {
            if (strpos($clean, $section) !== false || $this->isSimilar($clean, $section)) {
                $variations = array_merge($variations, $vars);
                break;
            }
        }

        return array_unique($variations);
    }

    /**
     * Проверка схожести названий разделов
     */
    private function isSimilar($name1, $name2)
    {
        $name1 = $this->normalizeSectionName($name1);
        $name2 = $this->normalizeSectionName($name2);
        
        // Простая проверка на схожесть по ключевым словам
        $words1 = explode(' ', $name1);
        $words2 = explode(' ', $name2);
        
        $commonWords = array_intersect($words1, $words2);
        $similarity = count($commonWords) / max(count($words1), count($words2));
        
        return $similarity > 0.3; // 30% схожести
    }

    /**
     * Проверка совпадения для ключевых разделов
     */
    private function isKeySectionMatch($target, $line)
    {
        $keySections = [
            'введение' => ['введение', 'вводная', 'актуальность'],
            'описание предметной области' => ['предметная область', 'предметной области'],
            'анализ инструментальных средств' => ['инструментальные средства', 'средства разработки', 'анализ средств'],
            'техническое задание' => ['техническое задание', 'тз'],
            'проектирование информационной системы' => ['проектирование', 'архитектура'],
            'структурная схема' => ['структурная схема', 'структура системы'],
            'функциональная схема' => ['функциональная схема', 'функции системы'],
            'проектирование базы данных' => ['проектирование бд', 'модель базы'],
            'проектирование пользовательского интерфейса' => ['проектирование интерфейса', 'дизайн интерфейса'],
            'разработка информационной системы' => ['разработка системы', 'реализация системы'],
            'разработка интерфейса' => ['разработка интерфейса', 'frontend'],
            'разработка базы данных' => ['разработка бд', 'реализация базы'],
            'тестирование' => ['тестирование', 'проверка системы'],
            'документирование' => ['документирование', 'документация'],
            'руководство пользователя' => ['руководство пользователя', 'инструкция'],
            'заключение' => ['заключение', 'выводы'],
            'список используемых источников' => ['список источников', 'литература', 'библиографический'],
            'приложение а' => ['приложение а', 'техническое задание'],
            'приложение б' => ['приложение б', 'листинг', 'исходный код']
        ];
        
        foreach ($keySections as $keySection => $keywords) {
            if (strpos($target, $keySection) !== false) {
                foreach ($keywords as $keyword) {
                    if (strpos($line, $keyword) !== false) {
                        return true;
                    }
                }
            }
        }
        
        return false;
    }

    /**
     * Поиск содержания критерия в контексте раздела
     */
    private function findCriteriaInContext($criteriaName, $text, $subsectionFound, $sectionPositions)
    {
        if (!$subsectionFound) {
            return false;
        }

        $keywords = $this->extractMeaningfulKeywords($criteriaName);
        $textLower = mb_strtolower($text);
        
        // Если критерий требует наличия определенного содержания
        foreach ($keywords as $keyword) {
            if (strpos($textLower, $keyword) !== false) {
                return true;
            }
        }
        
        // Для структурных критериев (наличие раздела) достаточно найти заголовок
        $structuralKeywords = ['наличие', 'раздел', 'подраздел', 'содержание'];
        $hasStructural = false;
        foreach ($structuralKeywords as $structural) {
            if (strpos(mb_strtolower($criteriaName), $structural) !== false) {
                $hasStructural = true;
                break;
            }
        }
        
        return $hasStructural;
    }

    /**
     * Извлекает осмысленные ключевые слова
     */
    private function extractMeaningfulKeywords($text)
    {
        $stopWords = ['и', 'в', 'на', 'с', 'по', 'для', 'из', 'от', 'до', 'за', 'о', 'об', 'при', 'про', 'как', 'что', 'это', 'также', 'должен', 'должны', 'должно', 'должна', 'составлять', 'составляют', 'объем', 'описание', 'наличие'];
        
        $words = preg_split('/\s+/', mb_strtolower($text));
        $keywords = array_filter($words, function($word) use ($stopWords) {
            return !in_array($word, $stopWords) && mb_strlen($word) > 3;
        });

        return array_values(array_unique($keywords));
    }

    /**
     * Генерация детального комментария
     */
    private function generateDetailedComment($subsectionFound, $criteriaFound, $subsectionName, $criteriaName)
    {
        if (!$subsectionFound) {
            return "Раздел '$subsectionName' не найден в документе. Проверьте правильность оформления заголовков разделов.";
        }
        
        if (!$criteriaFound) {
            return "Раздел '$subsectionName' присутствует, но содержание критерия '$criteriaName' не соответствует требованиям.";
        }
        
        return "Раздел '$subsectionName' присутствует и соответствует требованиям по критерию '$criteriaName'.";
    }

    /**
     * Построение структурированных критериев
     */
    private function buildStructuredCriteria($allCriterias, $autoDetectedCriteria)
    {
        $structured = [];

        foreach ($allCriterias as $criteria) {
            $subsectionId = $criteria->subsection_id;
            
            if (!isset($structured[$subsectionId])) {
                $structured[$subsectionId] = [
                    'subsection_id' => $subsectionId,
                    'subsection_name' => $criteria->subsection_name,
                    'section_name' => $criteria->section_name,
                    'criteria' => []
                ];
            }
            
            $detection = $autoDetectedCriteria[$subsectionId][$criteria->criteria_id] ?? [
                'present' => false,
                'comment' => 'Не проверено'
            ];

            $structured[$subsectionId]['criteria'][] = [
                'criteria_id' => $criteria->criteria_id,
                'text' => $criteria->criteria_name,
                'present' => $detection['present'],
                'comment' => $detection['comment']
            ];
        }

        return $structured;
    }

    /**
     * Получение подтверждения от AI
     */
    private function getAIConfirmation($gpt, $text, $structuredCriteria)
    {
        try {
            $prompt = "Проверь, правильно ли определены разделы в пояснительной записке. ";
            $prompt .= "Особое внимание удели: есть ли в документе разделы 'Введение', 'Описание предметной области', 'Анализ инструментальных средств','Проектирование информационной системы', 'Разработка информационной системы', 'Заключение', 'Список используемых источников', 'Приложение А - Техническое задание','Приложение Б - Листинг'. ";
            $prompt .= "Вердикт: какие разделы присутствуют, какие отсутствуют.";
            
            return $gpt->analyzeText($prompt, mb_substr($text, 0, 10000));
        } catch (\Exception $e) {
            Log::warning('AI confirmation failed: ' . $e->getMessage());
            return "Анализ AI временно недоступен. Используются результаты автоматической проверки.";
        }
    }
}