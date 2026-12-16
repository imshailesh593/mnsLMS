<?php

namespace App\Services\Exam;

/**
 * Pure auto-scoring (no DB, no framework) so it can be unit tested.
 * Returns [score, isCorrect] or null when the type needs human/AI marking.
 */
class Scorer
{
    public const AUTO_TYPES = [
        'mcq_single', 'mcq_multi', 'tfng', 'ynng', 'matching', 'completion', 'short_answer',
        'pte_reorder', 'pte_highlight_incorrect', 'pte_fill_blanks_drag', 'pte_write_from_dictation',
        'pte_select_missing', 'pte_highlight_summary',
    ];

    public static function isAuto(string $type): bool
    {
        return in_array($type, self::AUTO_TYPES, true);
    }

    public static function norm($v): string
    {
        if (is_array($v)) {
            $v = $v[0] ?? '';
        }
        $v = mb_strtolower(trim((string) $v));
        $v = preg_replace('/\s+/u', ' ', $v);
        $v = str_replace(['’', '‘'], "'", $v);
        return rtrim($v, " .");
    }

    private static function normList($v): array
    {
        $out = [];
        foreach ((array) $v as $item) {
            $n = self::norm($item);
            if ($n !== '') {
                $out[$n] = $n;
            }
        }
        return array_values($out);
    }

    /** @return array{0: float, 1: bool}|null */
    public static function score(string $type, $correct, $given, float $marks = 1.0, ?int $wordLimit = null): ?array
    {
        switch ($type) {
            case 'mcq_single':
            case 'tfng':
            case 'ynng':
            case 'matching':
            case 'pte_select_missing':
            case 'pte_highlight_summary':
                $c = self::norm($correct);
                $g = self::norm($given);
                $ok = $g !== '' && $c === $g;
                return [$ok ? $marks : 0.0, $ok];

            case 'mcq_multi':
            case 'pte_highlight_incorrect':
                $c = self::normList($correct);
                $g = self::normList($given);
                if (count($c) === 0) {
                    return [0.0, false];
                }
                $right = count(array_intersect($g, $c));
                $wrong = count(array_diff($g, $c));
                $score = min($marks, max(0, $right - $wrong) * ($marks / count($c)));
                return [round($score, 2), $right === count($c) && $wrong === 0];

            case 'pte_reorder':
                $c = array_values(array_map([self::class, 'norm'], (array) $correct));
                $g = array_values(array_map([self::class, 'norm'], (array) $given));
                $pairs = max(0, count($c) - 1);
                if ($pairs === 0 || count($g) < 2) {
                    return [0.0, false];
                }
                $correctPairs = [];
                for ($i = 0; $i < count($c) - 1; $i++) {
                    $correctPairs[$c[$i] . '->' . $c[$i + 1]] = true;
                }
                $matched = 0;
                for ($i = 0; $i < count($g) - 1; $i++) {
                    if (isset($correctPairs[$g[$i] . '->' . $g[$i + 1]])) {
                        $matched++;
                    }
                }
                $score = round(($matched / $pairs) * $marks, 2);
                return [$score, $matched === $pairs && count($g) === count($c)];

            case 'pte_fill_blanks_drag':
                $c = array_values(array_map([self::class, 'norm'], (array) $correct));
                $g = array_values(array_map([self::class, 'norm'], (array) $given));
                if (count($c) === 0) {
                    return [0.0, false];
                }
                $matched = 0;
                foreach ($c as $idx => $expected) {
                    if (isset($g[$idx]) && $g[$idx] === $expected && $expected !== '') {
                        $matched++;
                    }
                }
                $score = round(($matched / count($c)) * $marks, 2);
                return [$score, $matched === count($c)];

            case 'pte_write_from_dictation':
                $cWords = array_values(array_filter(preg_split('/\s+/u', self::norm($correct))));
                $gWords = array_values(array_filter(preg_split('/\s+/u', self::norm($given))));
                if (count($cWords) === 0 || count($gWords) === 0) {
                    return [0.0, false];
                }
                $gBag = array_count_values($gWords);
                $matched = 0;
                foreach ($cWords as $w) {
                    if (($gBag[$w] ?? 0) > 0) {
                        $matched++;
                        $gBag[$w]--;
                    }
                }
                $score = round(($matched / count($cWords)) * $marks, 2);
                return [$score, $matched === count($cWords) && count($gWords) === count($cWords)];

            case 'completion':
            case 'short_answer':
                $variants = self::normList($correct);
                $g = self::norm($given);
                if ($g === '') {
                    return [0.0, false];
                }
                if ($wordLimit !== null && $wordLimit > 0 && count(preg_split('/\s+/u', $g)) > $wordLimit) {
                    return [0.0, false];
                }
                $ok = in_array($g, $variants, true);
                return [$ok ? $marks : 0.0, $ok];
        }
        return null;
    }
}
