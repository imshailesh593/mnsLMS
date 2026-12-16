<?php

namespace App\Services\Exam;

use InvalidArgumentException;

/** Marking rubrics for human-marked tasks. Pure/unit-testable. */
class Rubrics
{
    public const DEFS = [
        'ielts_writing' => [
            'label' => 'IELTS Writing',
            'criteria' => [
                'task_response'      => ['Task Achievement / Response', 9],
                'coherence_cohesion' => ['Coherence and Cohesion', 9],
                'lexical_resource'   => ['Lexical Resource', 9],
                'grammatical_range'  => ['Grammatical Range and Accuracy', 9],
            ],
            'step' => 0.5,
        ],
        'ielts_speaking' => [
            'label' => 'IELTS Speaking',
            'criteria' => [
                'fluency_coherence' => ['Fluency and Coherence', 9],
                'lexical_resource'  => ['Lexical Resource', 9],
                'grammatical_range' => ['Grammatical Range and Accuracy', 9],
                'pronunciation'     => ['Pronunciation', 9],
            ],
            'step' => 0.5,
        ],
        'oet_writing' => [
            'label' => 'OET Writing (indicative scaled score)',
            'criteria' => [
                'purpose'      => ['Purpose', 3],
                'content'      => ['Content', 7],
                'conciseness'  => ['Conciseness & Clarity', 7],
                'genre'        => ['Genre & Style', 7],
                'organisation' => ['Organisation & Layout', 7],
                'language'     => ['Language', 7],
            ],
            'step' => 1,
        ],
        'oet_speaking' => [
            'label' => 'OET Speaking (indicative scaled score)',
            'criteria' => [
                'intelligibility' => ['Intelligibility', 6],
                'fluency'         => ['Fluency', 6],
                'appropriateness' => ['Appropriateness of Language', 6],
                'grammar_expr'    => ['Resources of Grammar & Expression', 6],
                'clinical_comm'   => ['Clinical Communication', 6],
            ],
            'step' => 1,
        ],
        'pte_writing' => [
            'label' => 'PTE Writing (indicative 10-90)',
            'criteria' => [
                'content'    => ['Content', 3],
                'form'       => ['Form', 2],
                'grammar'    => ['Grammar', 2],
                'vocabulary' => ['Vocabulary', 2],
                'spelling'   => ['Spelling', 2],
            ],
            'step' => 1,
        ],
        'pte_speaking' => [
            'label' => 'PTE Speaking (indicative 10-90)',
            'criteria' => [
                'content'       => ['Content', 5],
                'pronunciation' => ['Pronunciation', 5],
                'oral_fluency'  => ['Oral Fluency', 5],
            ],
            'step' => 1,
        ],
    ];

    public static function exists(string $rubric): bool
    {
        return isset(self::DEFS[$rubric]);
    }

    public static function criteria(string $rubric): array
    {
        return self::DEFS[$rubric]['criteria'] ?? [];
    }

    /** Round to nearest half band; .25 -> .5, .75 -> next whole (IELTS convention). */
    public static function roundHalf(float $v): float
    {
        return floor($v * 2 + 0.5 + 1e-9) / 2;
    }

    /**
     * Validate criterion scores and compute the task score.
     * IELTS: mean of 4 criteria rounded to half band. OET: sum scaled to 0-500 in steps of 10 (indicative).
     */
    public static function compute(string $rubric, array $scores): float
    {
        if (!self::exists($rubric)) {
            throw new InvalidArgumentException('Unknown rubric');
        }
        $def = self::DEFS[$rubric];
        $total = 0.0; $max = 0.0;
        foreach ($def['criteria'] as $key => [$label, $top]) {
            if (!array_key_exists($key, $scores) || !is_numeric($scores[$key])) {
                throw new InvalidArgumentException("Missing score: {$label}");
            }
            $v = (float) $scores[$key];
            if ($v < 0 || $v > $top || fmod(round($v / $def['step'], 6), 1.0) !== 0.0) {
                throw new InvalidArgumentException("Invalid score for {$label} (0-{$top}, step {$def['step']})");
            }
            $total += $v; $max += $top;
        }
        if (str_starts_with($rubric, 'ielts_')) {
            return self::roundHalf($total / count($def['criteria']));
        }
        if (str_starts_with($rubric, 'pte_')) {
            return (float) max(10, min(90, round(10 + ($total / $max) * 80)));
        }
        return (float) (round(($total / $max) * 500 / 10) * 10);
    }

    /** IELTS writing overall: Task 2 counts double. Input: list of [band, weight]. */
    public static function weightedOverall(array $items): ?float
    {
        $sum = 0.0; $w = 0.0;
        foreach ($items as [$band, $weight]) {
            if ($band === null) {
                return null;
            }
            $sum += $band * $weight; $w += $weight;
        }
        return $w > 0 ? self::roundHalf($sum / $w) : null;
    }

    public static function wordCount(string $text): int
    {
        $t = trim(preg_replace('/\s+/u', ' ', $text));
        return $t === '' ? 0 : count(explode(' ', $t));
    }
}
