<?php

namespace App\Http\Controllers;

use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamEvaluation;
use App\Models\Exam\ExamSeries;
use App\Models\Exam\ExamTest;
use App\Models\Exam\ExamType;
use App\Models\Exam\SeriesEntitlement;
use App\Services\Exam\AttemptService;
use App\Services\Exam\Rubrics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Read-only results for the mobile app. Owner-only; answer keys are revealed only after submission (same as the web result page). */
class ExamApiController extends ApiController
{
    /** Published tests + series with this student's access state. Starting / buying happens on the website (one-time handoff). */
    public function catalogue(Request $request, AttemptService $svc)
    {
        $user = $this->apiUserOrFail($request);

        $types = ExamType::where('active', 1)->orderBy('id')->get(['id', 'code', 'name']);
        $tests = ExamTest::published()->orderBy('exam_type_id')->orderBy('skill')->orderBy('id')->get();

        $entitled = SeriesEntitlement::where('user_id', $user->id)
            ->where(fn($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', now()))
            ->get()->keyBy('series_id');
        $seriesTests = DB::table('exam_series_items')->get()->groupBy('series_id')->map(fn($g) => $g->pluck('test_id')->all());

        $live = DB::table('exam_attempts')->where('user_id', $user->id)->where('status', 'in_progress')->pluck('id', 'test_id');
        $stats = DB::table('exam_attempts')->where('user_id', $user->id)->where('status', 'submitted')
            ->selectRaw('test_id, COUNT(*) as n, MAX(band) as best')->groupBy('test_id')->get()->keyBy('test_id');

        $series = ExamSeries::where('status', 'published')->with('examType')->orderBy('id')->get();

        return response()->json(['status' => true,
            'exam_types' => $types,
            'tests' => $tests->map(fn(ExamTest $t) => [
                'id' => $t->id, 'title' => $t->title, 'exam_type_id' => $t->exam_type_id, 'skill' => $t->skill,
                'description' => trim(strip_tags((string) $t->description)),
                'duration_minutes' => (int) $t->duration_minutes, 'is_free' => (bool) $t->is_free,
                'unlocked' => $svc->canAccess($user, $t),
                'in_progress_attempt_id' => $live->get($t->id),
                'attempts' => (int) ($stats->get($t->id)->n ?? 0),
                'best_band' => isset($stats->get($t->id)->best) ? (float) $stats->get($t->id)->best : null,
                'series_ids' => $seriesTests->filter(fn($ids) => in_array($t->id, $ids))->keys()->values(),
            ])->values(),
            'series' => $series->map(fn(ExamSeries $s) => [
                'id' => $s->id, 'title' => $s->title, 'exam_type_id' => $s->exam_type_id, 'exam' => $s->examType->name ?? null,
                'description' => trim(strip_tags((string) $s->description)),
                'tests_count' => count($seriesTests->get($s->id, [])),
                'price' => (float) $s->price, 'unit_price' => $s->unitPrice(), 'price_label' => $this->money($s->unitPrice()),
                'original_price_label' => $s->unitPrice() < (float) $s->price ? $this->money((float) $s->price) : null,
                'validity_days' => (int) $s->validity_days,
                'owned' => $entitled->has($s->id),
                'valid_until' => optional($entitled->get($s->id))->valid_until,
            ])->values(),
        ]);
    }

    private function money(float $v): string
    {
        try {
            return (string) currency($v);
        } catch (\Throwable $e) {
            return number_format($v, 2);
        }
    }

    public function results(Request $request)
    {
        $user = $this->apiUserOrFail($request);

        $rows = DB::table('exam_attempts as a')
            ->join('exam_tests as t', 't.id', '=', 'a.test_id')
            ->join('exam_types as e', 'e.id', '=', 't.exam_type_id')
            ->where('a.user_id', $user->id)
            ->where('a.status', 'submitted')
            ->orderByDesc('a.submitted_at')->orderByDesc('a.id')
            ->limit(100)
            ->get(['a.id', 'a.mode', 'a.submitted_at', 'a.raw_score', 'a.max_score', 'a.band', 'a.result',
                   't.title', 't.skill', 'e.name as exam_name', 'e.code as exam_code']);

        return response()->json(['status' => true, 'attempts' => $rows->map(fn($r) => [
            'id'           => (int) $r->id,
            'title'        => $r->title,
            'exam'         => $r->exam_name,
            'skill'        => $r->skill,
            'mode'         => $r->mode,
            'submitted_at' => $r->submitted_at,
            'raw_score'    => $r->raw_score === null ? null : (float) $r->raw_score,
            'max_score'    => $r->max_score === null ? null : (float) $r->max_score,
            'band'         => $r->band === null ? null : (float) $r->band,
            'marking'      => (json_decode((string) $r->result, true)['marking'] ?? 'none'),
        ])->values()]);
    }

    public function result(Request $request, int $attempt)
    {
        $user = $this->apiUserOrFail($request);
        $a = ExamAttempt::where('id', $attempt)->where('user_id', $user->id)->first();
        if (!$a) {
            return response()->json(['status' => false, 'message' => 'Not found'], 404);
        }
        if ($a->status !== 'submitted') {
            return response()->json(['status' => false, 'message' => 'This attempt is still in progress.'], 409);   // no keys before submission
        }

        $test = ExamTest::with('examType')->findOrFail($a->test_id);
        $res  = $a->result ?? [];

        $evals = ExamEvaluation::where('attempt_id', $a->id)->get();
        $questions = DB::table('exam_questions as q')
            ->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->join('exam_parts as p', 'p.id', '=', 'g.part_id')
            ->join('exam_sections as s', 's.id', '=', 'p.section_id')
            ->where('s.test_id', $a->test_id)
            ->whereIn('q.id', $evals->pluck('question_id'))
            ->get(['q.id', 'q.number', 'q.prompt', 'g.qtype'])->keyBy('id');

        $tasks = $evals->map(function (ExamEvaluation $e) use ($questions) {
            $q = $questions->get($e->question_id);
            $criteria = [];
            foreach (Rubrics::criteria($e->rubric) as $key => [$label, $max]) {
                $criteria[] = ['label' => $label, 'max' => $max, 'score' => isset($e->scores[$key]) ? (float) $e->scores[$key] : null];
            }
            $marked = $e->status === 'marked';
            return [
                'id'            => $e->id,
                'type'          => $q->qtype ?? 'essay',
                'number'        => $q->number ?? null,
                'prompt'        => $q ? trim(strip_tags((string) $q->prompt)) : '',
                'status'        => $e->status,            // pending | claimed | marked
                'band'          => $marked && $e->band !== null ? (float) $e->band : null,
                'criteria'      => $marked ? $criteria : [],
                'feedback'      => $marked ? $e->feedback : null,
                'remark_status' => $e->remark_status,
                'can_remark'    => $marked && $e->remark_status === null,
            ];
        })->values();

        $review = DB::table('exam_answers as an')
            ->join('exam_questions as q', 'q.id', '=', 'an.question_id')
            ->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->where('an.attempt_id', $a->id)
            ->whereNotNull('an.is_correct')
            ->orderBy('q.number')
            ->get(['q.number', 'q.prompt', 'q.answer', 'q.explanation', 'g.qtype', 'an.answer as given', 'an.is_correct', 'an.score']);

        return response()->json(['status' => true, 'attempt' => [
            'id'           => $a->id,
            'title'        => $test->title,
            'exam'         => $test->examType->name ?? null,
            'skill'        => $test->skill,
            'mode'         => $a->mode,
            'submitted_at' => $a->submitted_at,
            'raw_score'    => $a->raw_score === null ? null : (float) $a->raw_score,
            'max_score'    => $a->max_score === null ? null : (float) $a->max_score,
            'band'         => $a->band === null ? null : (float) $a->band,
            'marking'      => $res['marking'] ?? 'none',
            'sections'     => array_map(fn($s) => ['title' => $s['title'], 'raw' => (float) $s['raw'], 'max' => (float) $s['max']], $res['sections'] ?? []),
            'skill_bands'  => (object) ($res['skill_bands'] ?? []),
            'types'        => (object) ($res['types'] ?? []),
            'tasks'        => $tasks,
            'review'       => $review->map(fn($r) => [
                'number'      => (int) $r->number,
                'type'        => $r->qtype,
                'prompt'      => trim(strip_tags((string) $r->prompt)),
                'your_answer' => $this->flat(json_decode((string) $r->given, true)),
                'correct'     => $this->flat(json_decode((string) $r->answer, true)),
                'is_correct'  => (bool) $r->is_correct,
                'score'       => $r->score === null ? null : (float) $r->score,
                'explanation' => $r->explanation,
            ])->values(),
        ]]);
    }

    private function flat($v): string
    {
        if (is_array($v)) {
            return implode(' / ', array_map(fn($x) => is_scalar($x) ? (string) $x : json_encode($x), $v));
        }
        return is_scalar($v) ? (string) $v : '';
    }
}
