<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Отчет по проверке - {{ $student->fullName }}</title>
    <style>
        /* Стили в духе вашей системы */
        body {
            font-family: 'DejaVu Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 13px;
            line-height: 1.5;
            color: #334155;
            margin: 0;
            padding: 25px;
            background: #ffffff;
        }
        
        /* Шапка отчета */
        .header {
            text-align: center;
            margin-bottom: 35px;
            padding-bottom: 25px;
            border-bottom: 3px solid #4f46e5;
        }
        
        .header h1 {
            margin: 0 0 8px 0;
            font-size: 24px;
            color: #1e293b;
            font-weight: 700;
        }
        
        .header .subtitle {
            color: #64748b;
            font-size: 14px;
            font-weight: 500;
        }
        
        /* Блоки как в вашем интерфейсе */
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0;
            margin-bottom: 25px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            background: #f8fafc;
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            font-weight: 600;
            color: #1e293b;
            font-size: 15px;
            border-radius: 12px 12px 0 0;
        }
        
        .card-body {
            padding: 20px;
        }
        
        /* Сетка информации */
        .info-grid {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 12px;
            align-items: start;
        }
        
        .info-label {
            font-weight: 600;
            color: #475569;
            font-size: 13px;
        }
        
        .info-value {
            color: #1e293b;
            font-size: 13px;
        }
        
        /* Статусы как в вашей системе */
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-approved {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        
        .status-refinement {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        
        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        /* Комментарии преподавателя */
        .comments-section {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            border-left: 4px solid #4f46e5;
        }
        
        .comments-content {
            white-space: pre-wrap;
            line-height: 1.6;
            color: #475569;
            font-size: 13px;
        }
        
        /* Ошибки структуры */
        .mistakes-container {
            space-y: 16px;
        }
        
        .section-block {
            background: #ffffff;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
            margin-bottom: 16px;
            overflow: hidden;
        }
        
        .section-header {
            background: #f1f5f9;
            padding: 14px 18px;
            font-weight: 600;
            color: #334155;
            font-size: 14px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .subsection-block {
            padding: 16px;
            border-bottom: 1px solid #f8fafc;
        }
        
        .subsection-block:last-child {
            border-bottom: none;
        }
        
        .subsection-title {
            font-weight: 600;
            color: #475569;
            margin-bottom: 12px;
            font-size: 13px;
            padding-left: 12px;
            border-left: 3px solid #4f46e5;
        }
        
        .mistake-item {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 10px;
            border-left: 4px solid #ea580c;
        }
        
        .mistake-criteria {
            font-weight: 600;
            color: #7c2d12;
            margin-bottom: 6px;
            font-size: 13px;
        }
        
        .mistake-title {
            color: #9a3412;
            font-size: 12px;
            line-height: 1.4;
        }
        
        /* Состояние без ошибок */
        .success-state {
            text-align: center;
            padding: 40px 30px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
        }
        
        .success-icon {
            font-size: 32px;
            margin-bottom: 12px;
            color: #16a34a;
        }
        
        .success-text {
            color: #15803d;
            font-weight: 600;
            font-size: 14px;
        }
        
        /* Футер */
        .footer {
            margin-top: 45px;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 18px;
        }
        
        /* Утилиты */
        .text-center {
            text-align: center;
        }
        
        .mt-4 {
            margin-top: 20px;
        }
        
        .mb-3 {
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <!-- Шапка отчета -->
    <div class="header">
        <h1>ОТЧЕТ ПО ПРОВЕРКЕ КУРСОВОЙ РАБОТЫ</h1>
        <div class="subtitle">Система проверки учебных работ • Сгенерировано: {{ $generatedAt }}</div>
    </div>

    <!-- Основная информация -->
    <div class="card">
        <div class="card-header"> ОСНОВНАЯ ИНФОРМАЦИЯ</div>
        <div class="card-body">
            <div class="info-grid">
                <div class="info-label">Студент:</div>
                <div class="info-value">{{ $student->fullName }}</div>
                
                <div class="info-label">Группа:</div>
                <div class="info-value">{{ $student->group }}</div>
                
                <div class="info-label">Тема работы:</div>
                <div class="info-value">{{ $report->title }}</div>
                
                @if($latestReview)
                <div class="info-label">Статус проверки:</div>
                <div class="info-value">
                    <span class="status-badge status-{{ $latestReview->status }}">
                        {{ $statusText }}
                    </span>
                </div>
                
                <div class="info-label">Проверяющий:</div>
                <div class="info-value">{{ $latestReview->employee->fullName ?? 'Не указан' }}</div>
                
                <div class="info-label">Дата проверки:</div>
                <div class="info-value">{{ $latestReview->created_at->format('d.m.Y H:i') }}</div>
                @endif
            </div>
        </div>
    </div>

    <!-- Комментарии преподавателя -->
    @if($latestReview && $latestReview->remarks)
    <div class="card">
        <div class="card-header"> КОММЕНТАРИЙ ПРЕПОДАВАТЕЛЯ</div>
        <div class="card-body">
            <div class="comments-section">
                <div class="comments-content">{{ $latestReview->remarks }}</div>
            </div>
        </div>
    </div>
    @endif

    <!-- Результаты проверки структуры -->
    <div class="card">
        <div class="card-header"> РЕЗУЛЬТАТЫ ПРОВЕРКИ СТРУКТУРЫ</div>
        <div class="card-body">
            @if(count($mistakes) > 0)
                <div class="mistakes-container">
                    @foreach($mistakes as $sectionName => $subsections)
                    <div class="section-block">
                        <div class="section-header">{{ $sectionName }}</div>
                        
                        @foreach($subsections as $subsectionName => $subsectionMistakes)
                        <div class="subsection-block">
                            <div class="subsection-title">{{ $subsectionName }}</div>
                            
                            @foreach($subsectionMistakes as $mistake)
                            <div class="mistake-item">
                                <div class="mistake-criteria">{{ $mistake['criteria'] }}</div>
                                <div class="mistake-title">{{ $mistake['title'] }}</div>
                            </div>
                            @endforeach
                        </div>
                        @endforeach
                    </div>
                    @endforeach
                </div>
            @else
                <div class="success-state">
                    <div class="success-icon">✅</div>
                    <div class="success-text">
                        Все разделы документа соответствуют требованиям.<br>
                        Ошибки структуры не обнаружены.
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Статистика -->
    @if($latestReview)
    <div class="card">
        <div class="card-header"> СТАТИСТИКА ПРОВЕРКИ</div>
        <div class="card-body">
            <div class="info-grid">
                <div class="info-label">Всего ошибок:</div>
                <div class="info-value">{{ array_sum(array_map('count', $mistakes)) }}</div>
                
                <div class="info-label">Разделов проверено:</div>
                <div class="info-value">{{ count($mistakes) }}</div>
                
                <div class="info-label">Статус документа:</div>
                <div class="info-value">
                    <span class="status-badge status-{{ $latestReview->status }}">
                        {{ $statusText }}
                    </span>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Футер -->
    <div class="footer">
        Отчет сгенерирован автоматически в системе проверки учебных работ<br>
        {{ config('app.name', 'Учебный портал') }} • {{ date('Y') }} год
    </div>
</body>
</html>