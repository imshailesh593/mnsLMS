<?php

namespace App\Services\Exam;

use App\Models\Exam\BandTable;
use App\Models\Exam\ExamAnswer;
use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamQuestion;
use App\Models\Exam\ExamTest;
use App\Models\Exam\SeriesEntitlement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AttemptService
{
    public const GRACE_SECONDS = 15; // network slack for the final autosave

    public function canAccess(User $user, ExamTest $test): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        if ($test->status !== 'published') {
            return false;
        }
        if ($test->is_free) {
            return true;
        }
        return SeriesEntitlement::where('user_id', $user->id)
            ->where(fn($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', now()))
            ->whereIn('series_id', DB::table('exam_series_items')->where('test_id', $test->id)->pluck('series_id'))
            ->exists();
    }

    /** Start or resume. Never creates two live attempts for the same user+test. */
    public function start(User $user, ExamTest $test, string $mode): ExamAttempt
    {
        $mode = $mode === 'practice' ? 'practice' : 'exam';

        return DB::transaction(function () use ($user, $test, $mode) {
            $live = ExamAttempt::where('user_id', $user->id)->where('test_id', $test->id)
                ->where('status', 'in_progress')->lockForUpdate()->first();

            if ($live) {
                if ($live->deadline_at && now()->greaterThan($live->deadline_at->copy()->addSeconds(self::GRACE_SECONDS))) {
                    $this->finalize($live);   // expired while away: grade what was saved
                } else {
                    return $live;
                }
            }

            return ExamAttempt::create([
                'user_id'      => $user->id,
                'test_id'      => $test->id,
                'test_version' => $test->version,
                'mode'         => $mode,
                'status'       => 'in_progress',
                'started_at'   => now(),
                'deadline_at'  => $mode === 'exam' ? now()->addMinutes($test->duration_minutes) : null,
            ]);
        });
    }

    public function remainingSeconds(ExamAttempt $a): ?int
    {
        return $a->deadline_at ? max(0, (int) floor(now()->diffInSeconds($a->deadline_at, false))) : null;
    }

    /**
     * Autosave. Returns false if the attempt is closed or the deadline (+grace) has passed
     * (in which case it is graded immediately).
     */
    public function saveAnswers(ExamAttempt $a, array $payload, int $blurDelta = 0): bool
    {
        if ($a->status !== 'in_progress') {
            return false;
        }
        if ($a->deadline_at && now()->greaterThan($a->deadline_at->copy()->addSeconds(self::GRACE_SECONDS))) {
            $this->finalize($a);
            return false;
        }

        $valid = $this->questionIds($a->test_id);
        DB::transaction(function () use ($a, $payload, $valid, $blurDelta) {
            foreach ($payload as $qid => $row) {
                $qid = (int) $qid;
                if (!isset($valid[$qid]) || !is_array($row)) {
                    continue;
                }
                $answer = $row['a'] ?? null;
                if (is_array($answer)) {
                    $answer = array_slice(array_map(fn($x) => mb_substr((string) $x, 0, 500), $answer), 0, 20);
                } elseif ($answer !== null) {
                    $answer = mb_substr((string) $answer, 0, 500);
                }
                ExamAnswer::updateOrCreate(
                    ['attempt_id' => $a->id, 'question_id' => $qid],
                    ['answer' => $answer, 'flagged' => (bool) ($row['f'] ?? false), 'time_spent' => max(0, min(86400, (int) ($row['t'] ?? 0)))]
                );
            }
            if ($blurDelta > 0) {
                ExamAttempt::where('id', $a->id)->increment('blur_count', min($blurDelta, 50));
            }
        });
        return true;
    }

    private function questionIds(int $testId): array
    {
        return DB::table('exam_questions as q')
            ->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->join('exam_parts as p', 'p.id', '=', 'g.part_id')
            ->join('exam_sections as s', 's.id', '=', 'p.section_id')
            ->where('s.test_id', $testId)->pluck('q.id', 'q.id')->all();
    }

    /** Idempotent grading + band. */
    public function finalize(ExamAttempt $a): ExamAttempt
    {
        return DB::transaction(function () use ($a) {
            $a = ExamAttempt::where('id', $a->id)->lockForUpdate()->first();
            if ($a->status === 'submitted') {
                return $a;
            }

            $test = ExamTest::with('examType')->find($a->test_id);
            $rows = DB::table('exam_questions as q')
                ->join('exam_groups as g', 'g.id', '=', 'q.group_id')
                ->join('exam_parts as p', 'p.id', '=', 'g.part_id')
                ->join('exam_sections as s', 's.id', '=', 'p.section_id')
                ->where('s.test_id', $a->test_id)
                ->select('q.id', 'q.answer', 'q.marks', 'g.qtype', 'g.config', 's.id as section_id', 's.title as section_title')
                ->get();
            $answers = ExamAnswer::where('attempt_id', $a->id)->get()->keyBy('question_id');

            $raw = 0.0; $max = 0.0; $bySection = []; $byType = [];
            foreach ($rows as $r) {
                $marks   = (float) $r->marks;
                $config  = json_decode($r->config ?? 'null', true) ?: [];
                $given   = optional($answers->get($r->id))->answer;
                $res     = Scorer::score($r->qtype, json_decode($r->answer, true), $given, $marks, $config['word_limit'] ?? null);

                $max += $marks;
                $bySection[$r->section_id] ??= ['title' => $r->section_title, 'raw' => 0.0, 'max' => 0.0];
                $bySection[$r->section_id]['max'] += $marks;
                $byType[$r->qtype] ??= ['correct' => 0, 'total' => 0];
                $byType[$r->qtype]['total']++;

                if ($res !== null) {
                    [$score, $ok] = $res;
                    $raw += $score;
                    $bySection[$r->section_id]['raw'] += $score;
                    $byType[$r->qtype]['correct'] += $ok ? 1 : 0;
                    ExamAnswer::updateOrCreate(['attempt_id' => $a->id, 'question_id' => $r->id], ['is_correct' => $ok, 'score' => $score]);
                }
            }

            $band = null;
            if ($test && in_array($test->skill, ['listening', 'reading'], true)) {
                $table = BandTable::where('exam_code', $test->examType->code)->where('skill', $test->skill)->first();
                $band  = $table ? BandConverter::convert($table->rows, $raw) : null;
            }

            $a->forceFill([
                'status' => 'submitted', 'submitted_at' => now(),
                'raw_score' => round($raw, 2), 'max_score' => round($max, 2), 'band' => $band,
                'result' => ['sections' => array_values($bySection), 'types' => $byType],
            ])->save();
            return $a;
        });
    }
}
