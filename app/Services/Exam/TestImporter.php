<?php

namespace App\Services\Exam;

use App\Models\Exam\ExamGroup;
use App\Models\Exam\ExamPart;
use App\Models\Exam\ExamQuestion;
use App\Models\Exam\ExamSection;
use App\Models\Exam\ExamTest;
use App\Models\Exam\ExamType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use App\Services\Exam\Rubrics;

/** Imports a test definition (JSON) as a DRAFT. See docs/examples/ielts_reading_sample.json. */
class TestImporter
{
    public const QTYPES = [
        'mcq_single', 'mcq_multi', 'tfng', 'ynng', 'matching', 'completion', 'short_answer', 'essay', 'speaking_prompt',
        'pte_reorder', 'pte_highlight_incorrect', 'pte_fill_blanks_drag', 'pte_write_from_dictation',
        'pte_select_missing', 'pte_highlight_summary',
    ];
    private const SKILLS = ['listening', 'reading', 'writing', 'speaking', 'full'];

    public function import(array $d, ?int $userId = null): ExamTest
    {
        $type = ExamType::where('code', $d['exam'] ?? '')->first();
        if (!$type) {
            throw new InvalidArgumentException('Unknown exam code: ' . ($d['exam'] ?? '(missing)'));
        }
        $skill = $d['skill'] ?? '';
        if (!in_array($skill, self::SKILLS, true)) {
            throw new InvalidArgumentException('skill must be one of: ' . implode(', ', self::SKILLS));
        }
        $title = trim((string) ($d['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 200) {
            throw new InvalidArgumentException('title is required (max 200 chars)');
        }
        if (empty($d['sections']) || !is_array($d['sections']) || count($d['sections']) > 10) {
            throw new InvalidArgumentException('sections is required (1-10)');
        }

        return DB::transaction(function () use ($d, $type, $skill, $title, $userId) {
            $test = ExamTest::create([
                'exam_type_id'     => $type->id,
                'title'            => $title,
                'slug'             => Str::slug($title) . '-' . Str::lower(Str::random(6)),
                'skill'            => $skill,
                'description'      => $d['description'] ?? null,
                'duration_minutes' => max(1, min(300, (int) ($d['duration_minutes'] ?? 60))),
                'is_free'          => (bool) ($d['is_free'] ?? false),
                // IELTS + OET lock sections by default; IELTS Listening gets a 10-minute transfer time
                'lock_sections'    => (bool) ($d['lock_sections'] ?? (str_starts_with($type->code, 'ielts_') || $type->code === 'oet')),
                'transfer_minutes' => max(0, min(30, (int) ($d['transfer_minutes'] ?? ($skill === 'listening' && str_starts_with($type->code, 'ielts_') ? 10 : 0)))),
                'status'           => 'draft',
                'created_by'       => $userId,
            ]);

            $number = 0;
            foreach ($d['sections'] as $si => $s) {
                $section = ExamSection::create([
                    'test_id' => $test->id, 'title' => $s['title'] ?? 'Section ' . ($si + 1),
                    'skill' => $s['skill'] ?? null,
                    'position' => $si, 'instructions' => $s['instructions'] ?? null,
                ]);
                foreach (($s['parts'] ?? []) as $pi => $p) {
                    $part = ExamPart::create([
                        'section_id' => $section->id, 'title' => $p['title'] ?? null, 'position' => $pi,
                        'passage' => $p['passage'] ?? null, 'audio_path' => $this->safeAudio($p['audio_path'] ?? null),
                    ]);
                    foreach (($p['groups'] ?? []) as $gi => $g) {
                        $qtype = $g['qtype'] ?? '';
                        if (!in_array($qtype, self::QTYPES, true)) {
                            throw new InvalidArgumentException("Unsupported qtype '{$qtype}' (section " . ($si + 1) . ')');
                        }
                        if ($qtype === 'essay' || $qtype === 'speaking_prompt') {
                            $defaultRubric = $qtype === 'speaking_prompt' ? 'ielts_speaking' : 'ielts_writing';
                            $rubric = $g['config']['rubric'] ?? $defaultRubric;
                            if (!Rubrics::exists($rubric)) {
                                throw new InvalidArgumentException("Unknown rubric '{$rubric}'");
                            }
                            $defaults = $qtype === 'speaking_prompt'
                                ? ['rubric' => $rubric, 'prep_seconds' => 0, 'talk_seconds' => 60, 'weight' => 1]
                                : ['rubric' => $rubric, 'min_words' => 150, 'weight' => 1];
                            $g['config'] = array_merge($defaults, $g['config'] ?? []);
                        }
                        $group = ExamGroup::create([
                            'part_id' => $part->id, 'position' => $gi, 'instruction' => $g['instruction'] ?? null,
                            'qtype' => $qtype, 'config' => $g['config'] ?? null,
                        ]);
                        if (empty($g['questions']) || !is_array($g['questions'])) {
                            throw new InvalidArgumentException('Every group needs questions');
                        }
                        foreach ($g['questions'] as $q) {
                            if ($qtype === 'essay' || $qtype === 'speaking_prompt') {
                                $q['answer'] = [];            // human-marked: no answer key
                            } elseif (!array_key_exists('answer', $q) || $q['answer'] === '' || $q['answer'] === [] || $q['answer'] === null) {
                                throw new InvalidArgumentException('Question ' . ($number + 1) . ' has no answer key');
                            }
                            $options = $q['options'] ?? ($g['config']['options'] ?? null);
                            if (in_array($qtype, ['mcq_single', 'mcq_multi', 'matching', 'pte_reorder', 'pte_highlight_incorrect', 'pte_fill_blanks_drag', 'pte_select_missing', 'pte_highlight_summary'], true) && (!is_array($options) || count($options) < 2)) {
                                throw new InvalidArgumentException('Question ' . ($number + 1) . ' needs at least 2 options');
                            }
                            ExamQuestion::create([
                                'group_id' => $group->id, 'number' => ++$number, 'prompt' => $q['prompt'] ?? null,
                                'options' => $q['options'] ?? null, 'answer' => (array) $q['answer'],
                                'marks' => ($qtype === 'essay' || $qtype === 'speaking_prompt') ? 0 : (float) ($q['marks'] ?? 1), 'explanation' => $q['explanation'] ?? null,
                            ]);
                        }
                    }
                }
            }
            if ($number === 0) {
                throw new InvalidArgumentException('Test has no questions');
            }
            return $test;
        });
    }

    private function safeAudio($path): ?string
    {
        if (!$path) {
            return null;
        }
        // only files uploaded through the admin audio endpoint
        if (!preg_match('#^exam_audio/[A-Za-z0-9_\-]+\.(mp3|wav|m4a|ogg)$#', (string) $path)) {
            throw new InvalidArgumentException('Invalid audio_path (use the Upload audio button first)');
        }
        return $path;
    }
}
