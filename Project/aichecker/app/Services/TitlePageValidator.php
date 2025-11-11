<?php

namespace App\Services;

class TitlePageValidator
{
    /**
     * Проверяет наличие обязательных ролей и извлекает имена/маркеры подписей с титульного листа.
     * Роли: Председатель ВЦК, Руководитель, Студент.
     */
    public function validate(string $text): array
    {
        $lines = preg_split("/\r?\n/u", $text) ?: [];
        $firstBlock = array_slice($lines, 0, 300);

        $roles = [
            'chair' => ['label' => 'Председатель ВЦК', 'pattern' => '/председатель\s+вцк/iu'],
            'leader' => ['label' => 'Руководитель', 'pattern' => '/руководител[ь|я]/iu'],
            'student' => ['label' => 'Студент', 'pattern' => '/(студент|выполнил|выполнила)/iu'],
        ];

        $result = [
            'roles' => [
                'chair' => ['present' => false, 'name' => null, 'signature_line' => false],
                'leader' => ['present' => false, 'name' => null, 'signature_line' => false],
                'student' => ['present' => false, 'name' => null, 'signature_line' => false],
            ],
            'title_page_detected' => false,
        ];

        $underscorePattern = '/_{5,}/u';
        $nameInParens = '/\(([^\)]+)\)/u';
        $isNameLike = function (string $s): bool {
            if (preg_match('/подпись|дата/iu', $s)) { return false; }
            if (preg_match('/^[А-ЯЁ]\.\s*[А-ЯЁ]\.\s*[А-ЯЁ][а-яё\-]+$/u', $s)) { return true; }
            if (preg_match('/^[А-ЯЁ][а-яё\-]+\s+[А-ЯЁ][а-яё\-]+(?:\s+[А-ЯЁ][а-яё\-]+)?$/u', $s)) { return true; }
            return false;
        };

        foreach ($firstBlock as $i => $raw) {
            $line = trim(preg_replace('/\s+/u', ' ', $raw) ?? '');
            if ($line === '') { continue; }

            foreach ($roles as $key => $meta) {
                if (!preg_match($meta['pattern'], $line)) { continue; }
                $result['roles'][$key]['present'] = true;
                $result['title_page_detected'] = true;

                $windowEnd = min($i + 6, count($firstBlock) - 1);
                for ($j = $i; $j <= $windowEnd; $j++) {
                    $probe = trim(preg_replace('/\s+/u', ' ', $firstBlock[$j] ?? '') ?? '');
                    if ($probe === '') { break; }
                    foreach ($roles as $otherKey => $otherMeta) {
                        if ($otherKey !== $key && preg_match($otherMeta['pattern'], $probe)) { $windowEnd = $j - 1; break 2; }
                    }
                }
                
                $picked = null;
                for ($j = $i; $j <= $windowEnd; $j++) {
                    $probe = $firstBlock[$j] ?? '';
                    if (preg_match($underscorePattern, $probe)) { $result['roles'][$key]['signature_line'] = true; }
                    if (preg_match_all($nameInParens, $probe, $matches)) {
                        foreach ($matches[1] as $cand) {
                            $cand = trim($cand);
                            if ($isNameLike($cand)) { $picked = $cand; }
                        }
                    }
                }
                if ($picked !== null) { $result['roles'][$key]['name'] = $picked; }
            }
        }
        return $result;
    }
}