<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Отчет по проверкам работ</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            font-size: 12px; 
            line-height: 1.4;
            margin: 20px;
        }
        .header { 
            text-align: center; 
            margin-bottom: 25px; 
            border-bottom: 2px solid #333; 
            padding-bottom: 15px; 
        }
        .student-info { 
            margin-bottom: 25px; 
            background: #f8f9fa; 
            padding: 15px; 
            border-radius: 5px;
        }
        .report { 
            margin-bottom: 20px; 
            border: 1px solid #ddd; 
            padding: 15px; 
            border-radius: 5px;
        }
        .status { 
            display: inline-block; 
            padding: 4px 12px; 
            border-radius: 15px; 
            font-size: 11px; 
            font-weight: bold;
        }
        .status-new { background: #dbeafe; color: #1e40af; }
        .status-approved { background: #d1fae5; color: #065f46; }
        .status-refinement { background: #fef3c7; color: #92400e; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        .mistakes { 
            color: #dc2626; 
            margin: 10px 0; 
        }
        .statistics {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 5px;
            border-top: 2px solid #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>ОТЧЕТ ПО ПРОВЕРКАМ РАБОТ</h1>
        <p><strong>Дата формирования:</strong> {{ $date }}</p>
    </div>

    <div class="student-info">
        <h3>Информация о студенте</h3>
        <p><strong>ФИО:</strong> {{ $student->surname }} {{ $student->name }} {{ $student->patronymic }}</p>
        <p><strong>Группа:</strong> {{ $student->group }}</p>
        <p><strong>Логин:</strong> {{ $student->login }}</p>
        <p><strong>Учебный план:</strong> {{ $student->plan }}</p>
    </div>

    @if($reports->count() > 0)
        <h2>Результаты проверок (всего работ: {{ $reports->count() }})</h2>
        
        @foreach($reports as $index => $report)
            <div class="report">
                <h3>Работа #{{ $index + 1 }}: {{ $report->title ?? 'Без названия' }}</h3>
                
                <div style="margin-bottom: 15px;">
                    <p>
                        <strong>Статус:</strong> 
                        <span class="status status-{{ $report->status ?? 'new' }}">
                            @switch($report->status ?? 'new')
                                @case('new') На проверке @break
                                @case('approved') Одобрено @break
                                @case('refinement') Доработка @break
                                @case('rejected') Отклонено @break
                                @default {{ $report->status ?? 'new' }}
                            @endswitch
                        </span>
                    </p>
                    <p><strong>Дата создания:</strong> {{ $report->created_at?->format('d.m.Y H:i') ?? 'Не указана' }}</p>
                    <p><strong>Дата обновления:</strong> {{ $report->updated_at?->format('d.m.Y H:i') ?? 'Не указана' }}</p>
                </div>

                @if($report->orderDetails->count() > 0)
                    @php $latestReview = $report->orderDetails->first(); @endphp
                    <div style="margin: 15px 0; padding: 10px; background: #f0f9ff; border-radius: 5px;">
                        <h4 style="margin: 0 0 10px 0;">Последняя проверка</h4>
                        <p><strong>Дата проверки:</strong> {{ $latestReview->created_at?->format('d.m.Y H:i') ?? 'Не указана' }}</p>
                        @if($latestReview->remarks)
                            <p><strong>Комментарий преподавателя:</strong></p>
                            <div style="background: white; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                                {{ $latestReview->remarks }}
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Ошибки -->
                @if($report->mistakes->count() > 0)
                    <div class="mistakes">
                        <h4>Ошибки ({{ $report->mistakes->count() }})</h4>
                        <table>
                            <thead>
                                <tr>
                                    <th>Описание ошибки</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($report->mistakes as $mistake)
                                <tr>
                                    <td>{{ $mistake->title ?? 'Ошибка' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div style="background: #d1fae5; color: #065f46; padding: 10px; border-radius: 5px; text-align: center;">
                        <strong>✅ Ошибки не обнаружены</strong>
                    </div>
                @endif
            </div>
        @endforeach

        <!-- Статистика -->
        <div class="statistics">
            <h3>Общая статистика</h3>
            @php
                $totalReports = $reports->count();
                $totalMistakes = $reports->sum(function($report) { return $report->mistakes->count(); });
                $approvedReports = $reports->where('status', 'approved')->count();
            @endphp
            
            <p><strong>Всего работ:</strong> {{ $totalReports }}</p>
            <p><strong>Одобрено работ:</strong> {{ $approvedReports }}</p>
            <p><strong>Всего ошибок:</strong> {{ $totalMistakes }}</p>
            <p><strong>Среднее количество ошибок на работу:</strong> {{ $totalReports > 0 ? round($totalMistakes / $totalReports, 2) : 0 }}</p>
        </div>
    @else
        <div style="text-align: center; padding: 40px; color: #666;">
            <h3>Проверки работ пока не проводились</h3>
            <p>Отчет будет доступен после проверки ваших работ преподавателем.</p>
        </div>
    @endif
</body>
</html>