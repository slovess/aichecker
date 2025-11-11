<?php

namespace App\Services;

use Illuminate\Support\Str;

class TocChecker
{
    public function detect(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text);
        $tocLines = [];
        $inToc = false;
        $tocStarted = false;
        $tocEnded = false;

        // Расширенный список ключевых слов для оглавления
        $tocKeywords = [
            'СОДЕРЖАНИЕ',
            'оглавление', 
            'contents',
            'table of contents',
            'содержание.',
            'оглавление.',
            'содержание:',
            'оглавление:'
        ];

        // Паттерны для окончания оглавления
        $endPatterns = [
            '/^введение/ui',
            '/^введени[ея]/ui',
            '/^\d+\s+[а-я]/ui', // "1 Описание"
            '/^[а-я]+\s*$/ui',  // Просто слово без цифр
        ];

        foreach ($lines as $line) {
            $cleanLine = trim($line);
            $cleanLineLower = mb_strtolower($cleanLine);

            if ($tocEnded) {
                break;
            }

            // Ищем начало оглавления
            if (!$tocStarted) {
                foreach ($tocKeywords as $keyword) {
                    if (Str::contains($cleanLineLower, $keyword)) {
                        $inToc = true;
                        $tocStarted = true;
                        $tocLines[] = [
                            'type' => 'header',
                            'content' => $cleanLine,
                            'raw' => $line
                        ];
                        continue 2;
                    }
                }
            }

            // Если нашли начало оглавления
            if ($inToc) {
                // Пропускаем пустые строки
                if (empty($cleanLine)) {
                    continue;
                }

                // Проверяем, не закончилось ли оглавление
                foreach ($endPatterns as $pattern) {
                    if (preg_match($pattern, $cleanLineLower) && count($tocLines) > 1) {
                        $tocEnded = true;
                        break 2;
                    }
                }

                // Проверяем, является ли строка записью оглавления
                if ($this->isLikelyTocEntry($cleanLine, $cleanLineLower)) {
                    $tocLines[] = [
                        'type' => 'entry',
                        'content' => $cleanLine,
                        'raw' => $line
                    ];
                } elseif (count($tocLines) > 3) {
                    // Если после нескольких записей идет не-запись, возможно конец
                    $tocEnded = true;
                }
            }
        }

        $items = $this->extractTocItems($tocLines);

        return [
            'present' => count($items) > 0 || $tocStarted,
            'items' => $items,
            'raw_lines' => array_column($tocLines, 'raw'),
            'debug' => [
                'toc_started' => $tocStarted,
                'toc_ended' => $tocEnded,
                'lines_found' => count($tocLines),
                'items_found' => count($items)
            ]
        ];
    }

    private function isLikelyTocEntry(string $line, string $lineLower): bool
    {
        // Исключаем очевидные не-записи
        if (empty($line) || mb_strlen($line) > 200) {
            return false;
        }

        // Исключаем строки только из спецсимволов
        if (preg_match('/^[^\wа-яё]+$/ui', $line)) {
            return false;
        }

        // Признаки записи оглавления:
        $indicators = [
            // Наличие номеров страниц в разных форматах
            '/\b\d{1,3}\b$/u', // номер в конце
            '/\s+\d{1,3}\s*$/u', // номер с пробелами
            '/\.{2,}\s*\d+/u', // многоточие с номером
            '/\s+\.+\s+\d+/u', // точки с пробелами
            
            // Форматы с точками или тире
            '/^\d+[\.\)]\s+/u', // "1. " или "1) "
            '/^\d+\.\d+\s+/u', // "1.1 "
            
            // Ссылочные форматы (как в вашем документе)
            '/\[.*\]\(.*\)/u', // маркдаун ссылки
            '/_Toc\d+/u', // Word anchor
        ];

        foreach ($indicators as $pattern) {
            if (preg_match($pattern, $line)) {
                return true;
            }
        }

        // Проверяем по ключевым словам разделов
        $sectionKeywords = [
            'введение', 'введени[ея]',
            'заключение', 'заключени[ея]', 
            'список', 'литератур', 'источник',
            'приложение', 'приложени[ея]',
            'глава', 'раздел', 'часть'
        ];

        foreach ($sectionKeywords as $keyword) {
            if (preg_match("/{$keyword}/ui", $lineLower)) {
                return true;
            }
        }

        return false;
    }

    private function extractTocItems(array $tocLines): array
    {
        $items = [];
        
        foreach ($tocLines as $lineData) {
            if ($lineData['type'] === 'entry') {
                $cleanItem = $this->cleanTocItem($lineData['content']);
                if (!empty($cleanItem)) {
                    $items[] = $cleanItem;
                }
            }
        }

        return $items;
    }

    private function cleanTocItem(string $item): string
    {
        // Убираем анкоры Word [_Toc382426668]
        $item = preg_replace('/\[.*?\]\(.*?\)/', '', $item);
        $item = preg_replace('/_Toc\d+/', '', $item);
        $item = preg_replace('/\.anchor/', '', $item);
        
        // Убираем номера страниц в конце
        $item = preg_replace('/\s*\d{1,4}\s*$/', '', $item);
        
        // Убираем многоточия и точки
        $item = preg_replace('/\s*[\.…]+\s*/', ' ', $item);
        
        // Убираем лишние пробелы
        $item = preg_replace('/\s+/', ' ', $item);
        
        return trim($item);
    }

    public function analyze(array $tocData): array
    {
        $messages = [];

        if (!$tocData['present']) {
            $messages[] = "❌ Оглавление не обнаружено в документе";
            return ['messages' => $messages];
        }

        $items = $tocData['items'];
        
        if (count($items) === 0) {
            $messages[] = "⚠️ Заголовок оглавления обнаружен, но записи не распознаны";
            return ['messages' => $messages];
        }

        $messages[] = "✅ Оглавление присутствует, содержит " . count($items) . " записей";

        // Проверяем основные разделы
        $requiredSections = [
            'введение' => 'Введение',
            'заключение' => 'Заключение',
            'список используемых источников' => 'Список используемых источников',
            'список литературы' => 'Список литературы',
            'приложение' => 'Приложения'
        ];

        $foundSections = [];
        foreach ($items as $item) {
            $lowerItem = mb_strtolower($item);
            foreach ($requiredSections as $key => $section) {
                if (Str::contains($lowerItem, $key)) {
                    $foundSections[$key] = true;
                }
            }
        }

        foreach ($requiredSections as $key => $section) {
            if (empty($foundSections[$key])) {
                $messages[] = "❌ Отсутствует раздел: {$section}";
            } else {
                $messages[] = "✅ Присутствует раздел: {$section}";
            }
        }

        return ['messages' => $messages];
    }
}