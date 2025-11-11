<?php
// app/Services/StructureChecker.php
namespace App\Services;

class StructureChecker
{
    public function check(string $text): array {
        $expected = (array) config('structure.expected', []);
        $titles = (array) config('structure.titles', []);
        $lines = preg_split((string) config('structure.split_pattern', "/\r?\n+/u"), $text) ?: [];
        $normalized = array_map(fn($line) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($line))), $lines);
        $cursor = 0; $found = []; $missing = [];
        foreach ($expected as $index => $pattern) {
            $matched = false;
            for ($i = $cursor; $i < count($normalized); $i++) {
                if (preg_match($pattern, $normalized[$i])) {
                    $found[] = ['index' => $index, 'line' => $lines[$i]];
                    $cursor = $i + 1; $matched = true; break;
                }
            }
            if (!$matched) { $missing[] = $index; }
        }
        return [
            'structure_complies' => count($missing) === 0,
            'missing_titles' => array_map(fn($idx) => $titles[$idx] ?? ('#' . $idx), $missing),
        ];
    }
}