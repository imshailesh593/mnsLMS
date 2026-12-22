<?php

namespace App\Services\Exam;

use App\Models\Exam\BandTable;
use App\Models\Exam\ExamAnswer;
use App\Models\Exam\ExamEvaluation;
use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamQuestion;
use App\Models\Exam\ExamTest;
use App\Models\Exam\SeriesEntitlement;
use App\Models\Exam\SpeakingRecording;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AttemptService
{
    public const GRACE_SECONDS = 15; // network slack for the final autosave
    public const ESSAY_MAX_CHARS = 20000;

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

    /** Why this user cannot START the test right now (window / attempt limit / course access), or null. Admins are never blocked. */
    public function blockReason(User $user, ExamTest $test): ?string
    {
        if ($user->role === 'admin') {
            return null;
        }
        if ($test->start_at && now()->lessThan($test->start_at)) {
            return 'Opens on ' . \Illuminate\Support\Carbon::parse($test->start_at)->format('d M Y, H:i');
        }
        if ($test->end_at && now()->greaterThan($test->end_at)) {
            return 'This exam has closed';
        }
        if ($test->course_id && function_exists('enroll_status') && enroll_status($test->course_id, $user->id) !== 'valid') {
            $title = DB::table('courses')->where('id', $test->course_id)->value('title');
            return 'For students enrolled in ' . ($title ?: 'the linked course');
        }
        if ($test->max_attempts) {
            $used = ExamAttempt::where('user_id', $user->id)->where('test_id', $test->id)->whereNull('part_id')->where('status', 'submitted')->count();
            $live = ExamAttempt::where('user_id', $user->id)->where('test_id', $test->id)->whereNull('part_id')->where('status', 'in_progress')->exists();
            if (!$live && $used >= $test->max_attempts) {
                return 'All ' . $test->max_attempts . ' attempt' . ($test->max_attempts == 1 ? '' : 's') . ' used';
            }
        }
        return null;
    }

    /** Start or resume. Never creates two live attempts for the same user+test. */
    public function start(User $user, ExamTest $test, string $mode, ?int $partId = null): ExamAttempt
    {
        $mode = ($mode === 'practice' || $partId) ? 'practice' : 'exam';   // single-part attempts are always practice

        return DB::transaction(function () use ($user, $test, $mode, $partId) {
            $live = ExamAttempt::where('user_id', $user->id)->where('test_id', $test->id)
                ->when($partId, fn($q) => $q->where('part_id', $partId), fn($q) => $q->whereNull('part_id'))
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
                'part_id'      => $partId,
                'mode'         => $mode,
                'status'       => 'in_progress',
                'started_at'   => now(),
                'deadline_at'  => $mode === 'exam' ? $this->capToWindow(now()->addMinutes($test->duration_minutes + (int) $test->transfer_minutes), $test) : null,
                // practice mode is never locked and has no transfer phase
                'lock_sections'    => $mode === 'exam' && (bool) $test->lock_sections,
                'current_section'  => 0,
                'transfer_seconds' => $mode === 'exam' ? (int) $test->transfer_minutes * 60 : 0,
            ]);
        });
    }

    private function capToWindow($deadline, ExamTest $test)
    {
        return ($test->end_at && \Illuminate\Support\Carbon::parse($test->end_at)->lessThan($deadline)) ? \Illuminate\Support\Carbon::parse($test->end_at) : $deadline;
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

        $valid = $this->questionIds($a->test_id, $a->part_id);
        if ($a->lock_sections) {   // one-way sections: only the current section accepts answers
            $sec = $this->questionSectionIndex($a->test_id);
            $valid = array_filter($valid, fn($type, $qid) => ($sec[$qid] ?? -1) === (int) $a->current_section, ARRAY_FILTER_USE_BOTH);
        }
        DB::transaction(function () use ($a, $payload, $valid, $blurDelta) {
            foreach ($payload as $qid => $row) {
                $qid = (int) $qid;
                if (!isset($valid[$qid]) || !is_array($row)) {
                    continue;
                }
                $answer = $row['a'] ?? null;
                $limit  = $valid[$qid] === 'essay' ? self::ESSAY_MAX_CHARS : 500;
                if (is_array($answer)) {
                    $answer = array_slice(array_map(fn($x) => mb_substr((string) $x, 0, 500), $answer), 0, 20);
                } elseif ($answer !== null) {
                    $answer = mb_substr((string) $answer, 0, $limit);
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

    /** question id => zero-based section index (same ordering the runner uses). */
    public function questionSectionIndex(int $testId): array
    {
        $order = DB::table('exam_sections')->where('test_id', $testId)->orderBy('position')->orderBy('id')->pluck('id')->values()->flip();
        $out = [];
        foreach (DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')->join('exam_parts as p', 'p.id', '=', 'g.part_id')
            ->where(fn($w) => $w->whereIn('p.section_id', $order->keys()))->select('q.id', 'p.section_id')->get() as $r) {
            $out[$r->id] = $order[$r->section_id];
        }
        return $out;
    }

    public function sectionCount(int $testId): int
    {
        return DB::table('exam_sections')->where('test_id', $testId)->count();
    }

    /** Move a locked attempt to the next section (idempotent: only when $from is the current one). Saves $answers first. */
    public function advance(ExamAttempt $a, int $from, array $answers = []): int
    {
        if ($a->status !== 'in_progress' || !$a->lock_sections) {
            return (int) $a->current_section;
        }
        if ($from !== (int) $a->current_section) {
            return (int) $a->current_section;
        }
        if ($answers) {
            $this->saveAnswers($a, $answers, 0);
            $a->refresh();
            if ($a->status !== 'in_progress') {
                return (int) $a->current_section;
            }
        }
        if ($a->current_section < $this->sectionCount($a->test_id) - 1) {
            ExamAttempt::where('id', $a->id)->where('current_section', $from)->increment('current_section');
            $a->refresh();
        }
        return (int) $a->current_section;
    }

    /** True while the Listening transfer phase (no audio, just checking answers) is running. */
    public function inTransfer(ExamAttempt $a): bool
    {
        return $a->transfer_seconds > 0 && $a->deadline_at && now()->greaterThanOrEqualTo($a->deadline_at->copy()->subSeconds($a->transfer_seconds));
    }

    private function questionIds(int $testId, ?int $partId = null): array
    {
        // id => qtype
        return DB::table('exam_questions as q')
            ->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->join('exam_parts as p', 'p.id', '=', 'g.part_id')
            ->join('exam_sections as s', 's.id', '=', 'p.section_id')
            ->where('s.test_id', $testId)->when($partId, fn($q) => $q->where('p.id', $partId))->pluck('g.qtype', 'q.id')->all();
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
                ->when($a->part_id, fn($q) => $q->where('p.id', $a->part_id))
                ->select('q.id', 'q.answer', 'q.marks', 'g.qtype', 'g.config', 's.id as section_id', 's.title as section_title', 's.skill as section_skill')
                ->get();
            $answers = ExamAnswer::where('attempt_id', $a->id)->get()->keyBy('question_id');

            $raw = 0.0; $max = 0.0; $bySection = []; $byType = []; $pendingEssays = [];
            $negPct = (int) ($test->negative_percent ?? 0);
            foreach ($rows as $r) {
                $marks   = (float) $r->marks;
                $config  = json_decode($r->config ?? 'null', true) ?: [];
                $given   = optional($answers->get($r->id))->answer;
                $res     = Scorer::score($r->qtype, json_decode($r->answer, true), $given, $marks, $config['word_limit'] ?? null);

                $max += $marks;
                $bySection[$r->section_id] ??= ['title' => $r->section_title, 'skill' => $r->section_skill ?? null, 'raw' => 0.0, 'max' => 0.0];
                $bySection[$r->section_id]['max'] += $marks;
                $byType[$r->qtype] ??= ['correct' => 0, 'total' => 0];
                $byType[$r->qtype]['total']++;

                if ($res === null && ($r->qtype === 'essay' || $r->qtype === 'speaking_prompt')) {
                    $pendingEssays[] = [
                        'qid'    => $r->id,
                        'qtype'  => $r->qtype,
                        'config' => $config,
                        'text'   => is_array($given) ? '' : (string) $given,
                    ];
                    continue;
                }
                if ($res !== null && $negPct > 0 && !$res[1] && in_array($r->qtype, ['mcq_single', 'tfng', 'ynng'], true)
                    && trim((string) (is_array($given) ? ($given[0] ?? '') : $given)) !== '') {
                    $res = [-round($marks * $negPct / 100, 2), false];   // wrong (not blank) answer costs a share of the question's marks
                }
                if ($res !== null) {
                    [$score, $ok] = $res;
                    $raw += $score;
                    $bySection[$r->section_id]['raw'] += $score;
                    $byType[$r->qtype]['correct'] += $ok ? 1 : 0;
                    ExamAnswer::updateOrCreate(['attempt_id' => $a->id, 'question_id' => $r->id], ['is_correct' => $ok, 'score' => $score]);
                }
            }

            $band = null;
            $skillBands = [];
            if ($a->part_id) {
                $band = null;   // a single part is practice: no band
            } elseif ($test && in_array($test->skill, ['listening', 'reading'], true)) {
                $table = BandTable::where('exam_code', $test->examType->code)->where('skill', $test->skill)->first();
                $band  = $table ? BandConverter::convert($table->rows, $raw) : null;
            } elseif ($test && $test->skill === 'full') {
                foreach ($bySection as $sec) {
                    $secSkill = $sec['skill'] ?: $this->inferSkillFromTitle($sec['title']);
                    if (in_array($secSkill, ['listening', 'reading'], true)) {
                        $table = BandTable::where('exam_code', $test->examType->code)->where('skill', $secSkill)->first();
                        if ($table) {
                            $skillBands[$secSkill] = BandConverter::convert($table->rows, $sec['raw']);
                        }
                    }
                }
                if (!$pendingEssays && $skillBands && str_starts_with($test->examType->code, 'ielts_')) {
                    $band = BandConverter::ieltsOverall(array_values($skillBands));
                }
            }

            $raw = max(0.0, $raw);   // negative marking never takes the total below zero
            $a->forceFill([
                'status' => 'submitted', 'submitted_at' => now(),
                'raw_score' => round($raw, 2), 'max_score' => round($max, 2), 'band' => $band,
                'result' => ['sections' => array_values($bySection), 'types' => $byType, 'skill_bands' => $skillBands, 'marking' => $pendingEssays ? 'pending' : 'none'],
            ])->save();

            foreach ($pendingEssays as $e) {
                if (($e['qtype'] ?? 'essay') === 'speaking_prompt') {
                    $hasRec = SpeakingRecording::where('attempt_id', $a->id)
                        ->where('question_id', $e['qid'])
                        ->where('status', 'ready')
                        ->exists();
                    ExamEvaluation::updateOrCreate(['attempt_id' => $a->id, 'question_id' => $e['qid']], [
                        'rubric'     => $e['config']['rubric'] ?? 'ielts_speaking',
                        'word_count' => 0,
                        'status'     => $hasRec ? 'pending' : 'marked',
                        'band'       => $hasRec ? null : 0,
                        'marked_at'  => $hasRec ? null : now(),
                        'feedback'   => $hasRec ? null : 'No recording was submitted for this task.',
                    ]);
                    continue;
                }
                $words = Rubrics::wordCount($e['text']);
                $blank = $words === 0;
                ExamEvaluation::updateOrCreate(['attempt_id' => $a->id, 'question_id' => $e['qid']], [
                    'rubric' => $e['config']['rubric'] ?? 'ielts_writing', 'word_count' => $words,
                    'status' => $blank ? 'marked' : 'pending',
                    'band' => $blank ? 0 : null, 'marked_at' => $blank ? now() : null,
                    'feedback' => $blank ? 'No response was submitted for this task.' : null,
                ]);
            }
            if ($pendingEssays) {
                $this->refreshWritingResult($a->id);
            }
            return $a->fresh();
        });
    }

    /**
     * Recompute the attempt's writing result once every task has been marked.
     * IELTS: weighted overall (Task 2 x2). OET: mean scaled score.
     */
    public function refreshWritingResult(int $attemptId): void
    {
        $a = ExamAttempt::find($attemptId);
        if (!$a) {
            return;
        }
        $evals = ExamEvaluation::where('attempt_id', $attemptId)->get();
        if ($evals->isEmpty()) {
            return;
        }
        $weights = DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->whereIn('q.id', $evals->pluck('question_id'))->pluck('g.config', 'q.id')
            ->map(fn($c) => (float) (json_decode($c ?? 'null', true)['weight'] ?? 1));

        $done = $evals->every(fn($e) => $e->status === 'marked');
        $result = $a->result ?? [];
        $result['marking'] = $done ? 'complete' : 'pending';
        $update = ['result' => $result];

        if ($done) {
            $test = ExamTest::with('examType')->find($a->test_id);
            if ($test && $test->skill === 'full') {
                $skillBands = $result['skill_bands'] ?? [];
                $evalSections = DB::table('exam_questions as q')
                    ->join('exam_groups as g', 'g.id', '=', 'q.group_id')
                    ->join('exam_parts as p', 'p.id', '=', 'g.part_id')
                    ->join('exam_sections as s', 's.id', '=', 'p.section_id')
                    ->whereIn('q.id', $evals->pluck('question_id'))
                    ->select('q.id', 's.skill', 's.title')
                    ->get()->keyBy('id');

                $grouped = [];
                foreach ($evals as $ev) {
                    $sec = $evalSections->get($ev->question_id);
                    $sk = ($sec && $sec->skill) ? $sec->skill : $this->inferSkillFromTitle($sec->title ?? '');
                    $grouped[$sk][] = [$ev->band === null ? null : (float) $ev->band, $weights[$ev->question_id] ?? 1];
                }
                foreach ($grouped as $sk => $items) {
                    if ($sk !== '') {
                        $skillBands[$sk] = Rubrics::weightedOverall($items);
                    }
                }
                $result['skill_bands'] = $skillBands;
                $update['result'] = $result;
                if ($skillBands && str_starts_with($test->examType->code ?? '', 'ielts_')) {
                    $update['band'] = BandConverter::ieltsOverall(array_values($skillBands));
                }
            } else {
                $isIelts = $evals->every(fn($e) => str_starts_with($e->rubric, 'ielts_'));
                if ($isIelts) {
                    $overall = Rubrics::weightedOverall($evals->map(fn($e) => [$e->band === null ? null : (float) $e->band, $weights[$e->question_id] ?? 1])->all());
                    $update['band'] = $overall;
                } else {
                    $result['writing_scaled'] = round($evals->avg(fn($e) => (float) $e->band));
                    $update['result'] = $result;
                }
            }
        }
        $a->forceFill($update)->save();
    }

    private function inferSkillFromTitle(string $title): string
    {
        $t = mb_strtolower($title);
        foreach (['listening', 'reading', 'writing', 'speaking'] as $sk) {
            if (str_contains($t, $sk)) {
                return $sk;
            }
        }
        return '';
    }
}
