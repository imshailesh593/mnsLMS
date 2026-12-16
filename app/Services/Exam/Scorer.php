<?php

namespace App\Services\Exam;

/**
 * Pure auto-scoring (no DB, no framework) so it can be unit tested.
 * Returns [score, isCorrect] or null when the type needs human/AI marking.
 */
class Scorer
{
    public const AUTO_TYPES = ['mcq_single', 'mcq_multi', 'tfng', 'ynng', 'matching', 'completion', 'short_answer'];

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
                $c = self::norm($correct);
                $g = self::norm($given);
                $ok = $g !== '' && $c === $g;
                return [$ok ? $marks : 0.0, $ok];

            case 'mcq_multi':
                $c = self::normList($correct);
                $g = self::normList($given);
                if (count($c) === 0) {
                    return [0.0, false];
                }
                $right = count(array_intersect($g, $c));
                $wrong = count(array_diff($g, $c));
                $score = min($marks, max(0, $right - $wrong) * ($marks / count($c)));
                return [round($score, 2), $right === count($c) && $wrong === 0];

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
