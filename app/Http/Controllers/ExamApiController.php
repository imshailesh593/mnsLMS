<?php

namespace App\Http\Controllers;

use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamEvaluation;
use App\Models\Exam\ExamTest;
use App\Services\Exam\Rubrics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Read-only results for the mobile app. Owner-only; answer keys are revealed only after submission (same as the web result page). */
class ExamApiController extends ApiController
{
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
