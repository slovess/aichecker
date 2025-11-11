<?php

namespace App\Services;

class TitlePageParser
{
    /**
     * Извлекает имя студента, идентификатор работы и тему из титульного листа.
     */
    public function parse(string $text): array
    {
        $lines = preg_split("/\r?\n/u", $text) ?: [];
        $head = array_slice($lines, 0, 300);

        $student = null;
        $topic = null;
        $workId = null;

        // Поиск идентификатора работы (например, КП.09.02.07.23.201.12. ПЗ)
        $workIdRegex = '/КП\.\d{2}\.\d{2}\.\d{2}\.\d{2}\.\d{3}\.\d{2}\.\s*ПЗ/u';

        // Normalize helper
        $norm = static function (string $s): string {
            $s = trim($s);
            $s = preg_replace('/\s+/u', ' ', $s) ?? '';
            return $s;
        };

        // Candidate name finder: look around keyword lines for a full name (Фамилия Имя Отчество)
        // Support both full FIO and initials like "А. А. Горностаев"
        $nameRegexFull = '/\b([А-ЯЁ][а-яё\-]+)\s+([А-ЯЁ][а-яё\-]+)(?:\s+([А-ЯЁ][а-яё\-]+))?\b/u';
        $nameRegexInitials = '/\b([А-ЯЁ]\.)\s*([А-ЯЁ]\.)\s*([А-ЯЁ][а-яё\-]+)\b/u';
        $nameKeywords = '/(выполнил|выполнила|студент|студентка|обучающ|исполнитель)/iu';

        foreach ($head as $i => $raw) {
            $line = $norm($raw);
            if (preg_match($nameKeywords, $line)) {
                // 1) try same line
                if (preg_match($nameRegexFull, $line, $m) || preg_match($nameRegexInitials, $line, $m)) {
                    $student = $this->buildFio($m);
                    break;
                }
                // 2) try next few lines (often name is on next line or right aligned)
                for ($j = 1; $j <= 3; $j++) {
                    if (!isset($head[$i + $j])) { break; }
                    $nline = $norm($head[$i + $j]);
                    if (preg_match($nameRegexFull, $nline, $m2) || preg_match($nameRegexInitials, $nline, $m2)) {
                        $student = $this->buildFio($m2);
                        break 2;
                    }
                }
            }
        }

        // Topic: look for lines containing "Тема" and extract after colon or in quotes
        $topicKeywords = '/\bтема\b/iu';
        foreach ($head as $i => $raw) {
            $line = $norm($raw);
            if (preg_match($topicKeywords, $line)) {
                // After colon
                if (preg_match('/тема\s*[:\-–—]\s*(.+)$/iu', $line, $m)) {
                    $topic = trim($m[1], " \t\"'«»\n\r");
                    break;
                }
                // In quotes on same or next line
                if (preg_match('/[«\"\']([^«\"\']{5,})[»\"\']/u', $line, $m)) {
                    $topic = trim($m[1]);
                    break;
                }
                for ($j = 1; $j <= 2; $j++) {
                    if (!isset($head[$i + $j])) { break; }
                    $nline = $norm($head[$i + $j]);
                    if (preg_match('/[«\"\']([^«\"\']{5,})[»\"\']/u', $nline, $m2)) {
                        $topic = trim($m2[1]);
                        break 2;
                    }
                    if ($topic === null && mb_strlen($nline) > 5 && mb_strlen($nline) < 200) {
                        // sometimes topic is the next line fully
                        $topic = $nline;
                        break 2;
                    }
                }
            }
        }

        // Fallback topic heuristic: find a prominent uppercase line between header and signatures
        if ($topic === null) {
            $uppercaseCandidates = [];
            foreach ($head as $raw) {
                $line = $norm($raw);
                if ($line === '') { continue; }
                $letters = preg_replace('/[^A-Za-zА-Яа-яЁё]/u', '', $line) ?? '';
                if ($letters === '') { continue; }
                $ratioUpper = $letters !== '' ? (preg_match_all('/[A-ZА-ЯЁ]/u', $letters) ?: 0) / mb_strlen($letters) : 0;
                if ($ratioUpper > 0.7 && mb_strlen($line) >= 10 && mb_strlen($line) <= 120) {
                    // avoid institution header keywords
                    if (!preg_match('/(министерств|образован|государствен|учрежден|техникум|колледж|университет|кафедра)/iu', $line)) {
                        $uppercaseCandidates[] = $line;
                    }
                }
            }
            if (count($uppercaseCandidates)) {
                // pick the longest as likely topic
                usort($uppercaseCandidates, function ($a, $b) { return mb_strlen($b) <=> mb_strlen($a); });
                $topic = $uppercaseCandidates[0];
            }
        }

        // Поиск идентификатора работы
        if (!$workId) {
            foreach ($head as $line) {
                $line = $norm($line);
                if (preg_match($workIdRegex, $line, $matches)) {
                    $workId = trim($matches[0]);
                    // Если это та же строка, что и тема - очищаем тему
                    if ($topic && stripos($topic, $workId) !== false) {
                        $topic = null;
                    }
                    break;
                }
            }
        }

        return [
            'student_name' => $student,
            'work_id' => $workId,
            'topic' => $topic, // Используем 'topic' для темы
            'title' => null, // А 'title' оставляем пустым, чтобы не было путаницы
        ];
    }

    private function buildFio(array $m): string
    {
        $parts = array_filter([$m[1] ?? null, $m[2] ?? null, $m[3] ?? null]);
        // Normalize initials spacing, e.g., "А. А." -> "А.А."
        $parts = array_map(function ($p) {
            return preg_replace('/\s*\.\s*/u', '.', $p) ?? $p;
        }, $parts);
        return implode(' ', $parts);
    }
}


