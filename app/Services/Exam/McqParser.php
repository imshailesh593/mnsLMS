<?php

namespace App\Services\Exam;

/**
 * Turns pasted text / CSV into MCQ question arrays.
 *
 * Text format (blank line between questions):
 *   Q: What is 2 + 2?
 *   A) 3
 *   B) 4
 *   C) 5
 *   Answer: B            (several letters, e.g. "A,C", make it a multiple-answer question)
 *   Marks: 2             (optional)
 *   Explanation: ...     (optional)
 *
 * @return array{questions: array<int,array>, errors: array<int,string>}
 */
class McqParser
{
    public const MAX_OPTIONS = 6;

    public static function parseText(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        $blocks = $text === '' ? [] : preg_split('/\n\s*\n/', $text);
        $questions = []; $errors = [];
        foreach ($blocks as $i => $block) {
            $n = $i + 1;
            $prompt = ''; $opts = []; $answer = ''; $marks = 1.0; $expl = ''; $last = null;
            foreach (explode("\n", trim($block)) as $line) {
                $line = rtrim($line);
                if (preg_match('/^\s*(?:Q\s*\d*\s*[:.)]|\d+\s*[.)])\s*(.*)$/i', $line, $m) && $prompt === '' && !$opts) {
                    $prompt = trim($m[1]); $last = 'q';
                } elseif (preg_match('/^\s*\(?([A-F])\s*[).:]\s*(.+)$/i', $line, $m)) {
                    $opts[strtoupper($m[1])] = trim($m[2]); $last = 'o';
                } elseif (preg_match('/^\s*(?:answers?|ans|correct)\s*[:=]\s*(.+)$/i', $line, $m)) {
                    $answer = trim($m[1]); $last = 'a';
                } elseif (preg_match('/^\s*marks?\s*[:=]\s*([0-9.]+)/i', $line, $m)) {
                    $marks = (float) $m[1]; $last = 'm';
                } elseif (preg_match('/^\s*(?:explanation|why)\s*[:=]\s*(.*)$/i', $line, $m)) {
                    $expl = trim($m[1]); $last = 'e';
                } elseif (trim($line) !== '') {
                    if ($last === 'e') { $expl .= ' ' . trim($line); }
                    elseif ($last === 'o' && $opts) { $k = array_key_last($opts); $opts[$k] .= ' ' . trim($line); }
                    elseif ($prompt === '' || $last === 'q') { $prompt = trim($prompt . ' ' . trim($line)); $last = 'q'; }
                }
            }
            $q = self::build($n, $prompt, $opts, $answer, $marks, $expl, $errors);
            if ($q) { $questions[] = $q; }
        }
        return ['questions' => $questions, 'errors' => $errors];
    }

    /** CSV columns (header row required): question, option_a .. option_f, answer, marks, explanation */
    public static function parseCsv(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $lines = array_values(array_filter(preg_split('/\r\n|\r|\n/', $csv), fn($l) => trim($l) !== ''));
        $questions = []; $errors = [];
        if (!$lines) { return ['questions' => [], 'errors' => ['The file is empty.']]; }
        $head = array_map(fn($h) => strtolower(trim(str_replace([' ', '-'], '_', $h))), str_getcsv(array_shift($lines)));
        if (!in_array('question', $head, true)) { return ['questions' => [], 'errors' => ['The first row must be a header containing "question".']]; }
        foreach ($lines as $i => $line) {
            $row = array_combine($head, array_pad(array_slice(str_getcsv($line), 0, count($head)), count($head), ''));
            $opts = [];
            foreach (range('a', 'f') as $l) {
                $v = trim((string) ($row['option_' . $l] ?? ($row[$l] ?? '')));
                if ($v !== '') { $opts[strtoupper($l)] = $v; }
            }
            $q = self::build($i + 1, trim((string) $row['question']), $opts, trim((string) ($row['answer'] ?? '')),
                (float) (($row['marks'] ?? '') !== '' ? $row['marks'] : 1), trim((string) ($row['explanation'] ?? '')), $errors);
            if ($q) { $questions[] = $q; }
        }
        return ['questions' => $questions, 'errors' => $errors];
    }

    private static function build(int $n, string $prompt, array $opts, string $answer, float $marks, string $expl, array &$errors): ?array
    {
        $fail = function (string $m) use ($n, &$errors) { $errors[] = "Question $n: $m"; return null; };
        if ($prompt === '') { return $fail('the question text is missing.'); }
        if (count($opts) < 2) { return $fail('needs at least 2 options (A, B, ...).'); }
        if (count($opts) > self::MAX_OPTIONS) { return $fail('has more than ' . self::MAX_OPTIONS . ' options.'); }
        if ($answer === '') { return $fail('has no "Answer:" line.'); }
        $letters = array_values(array_unique(array_filter(array_map(fn($x) => strtoupper(trim($x)), preg_split('/[\s,;&]+/', $answer)))));
        foreach ($letters as $l) {
            if (!isset($opts[$l])) { return $fail("answer \"$l\" is not one of the options."); }
        }
        if (!$letters) { return $fail('has no valid answer.'); }
        if ($marks <= 0 || $marks > 100) { return $fail('marks must be between 0 and 100.'); }
        return ['prompt' => $prompt, 'options' => array_values($opts), 'answer' => array_map(fn($l) => $opts[$l], $letters), 'marks' => $marks, 'explanation' => $expl];
    }
}
