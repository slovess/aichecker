<?php

namespace App\Services;

class StructureAnalyzer
{
    public function analyzeTitlePage(array $titleValidation): array
    {
        $result = [
            'isValid' => true,
            'messages' => [],
        ];

        // Проверяем наличие титульного листа
        if (!$titleValidation['title_page_detected']) {
            $result['isValid'] = false;
            $result['messages'][] = 'Титульный лист не обнаружен';
            return $result;
        }

        // Проверяем наличие всех обязательных ролей
        foreach ($titleValidation['roles'] as $role => $data) {
            $roleNames = [
                'chair' => 'Председатель ВЦК',
                'leader' => 'Руководитель',
                'student' => 'Студент',
            ];

            if (!$data['present']) {
                $result['isValid'] = false;
                $result['messages'][] = "Отсутствует роль: {$roleNames[$role]}";
            }

            if ($data['present'] && !$data['name']) {
                $result['messages'][] = "Не указано ФИО для роли: {$roleNames[$role]}";
            }

            if ($data['present'] && !$data['signature_line']) {
                $result['messages'][] = "Отсутствует линия подписи для роли: {$roleNames[$role]}";
            }
        }

        return $result;
    }

    public function analyzeTableOfContents(array $tocData): array
    {
        $result = [
            'isValid' => true,
            'messages' => [],
        ];

        if (!$tocData['present']) {
            $result['isValid'] = false;
            $result['messages'][] = 'Оглавление не найдено';
            return $result;
        }

        // Проверка структуры оглавления
        $expectedSections = [
            'введение',
            'анализ предметной области',
            'техническое задание',
            'проектирование',
            'программная реализация',
            'тестирование',
            'заключение',
            'список',
        ];

        $foundSections = array_map('mb_strtolower', $tocData['items']);
        
        foreach ($expectedSections as $section) {
            $found = false;
            foreach ($foundSections as $item) {
                if (mb_stripos($item, $section) !== false) {
                    $found = true;
                    break;
                }
            }
            
            if (!$found) {
                $result['isValid'] = false;
                switch ($section) {
                    case 'введение':
                        $result['messages'][] = 'Отсутствует раздел "Введение"';
                        break;
                    case 'анализ предметной области':
                        $result['messages'][] = 'Отсутствует раздел "Анализ предметной области"';
                        break;
                    case 'техническое задание':
                        $result['messages'][] = 'Отсутствует раздел "Техническое задание"';
                        break;
                    case 'проектирование':
                        $result['messages'][] = 'Отсутствует раздел "Проектирование информационной системы"';
                        break;
                    case 'программная реализация':
                        $result['messages'][] = 'Отсутствует раздел "Программная реализация"';
                        break;
                    case 'тестирование':
                        $result['messages'][] = 'Отсутствует раздел "Тестирование"';
                        break;
                    case 'заключение':
                        $result['messages'][] = 'Отсутствует раздел "Заключение"';
                        break;
                    case 'список':
                        $result['messages'][] = 'Отсутствует раздел "Список использованных источников"';
                        break;
                }
            }
        }

        if (count($tocData['items']) < 3) {
            $result['isValid'] = false;
            $result['messages'][] = 'Оглавление содержит слишком мало разделов';
        }

        return $result;
    }
}