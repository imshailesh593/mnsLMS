<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam\ExamAnswer;
use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamEvaluation;
use App\Models\Exam\ExamGroup;
use App\Models\Exam\ExamPart;
use App\Models\Exam\ExamQuestion;
use App\Models\Exam\SpeakingRecording;
use App\Models\User;
use App\Services\Exam\AiPreScorer;
use App\Services\Exam\AttemptService;
use App\Services\Exam\Rubrics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/** Trainer marking console for Writing (and later Speaking) tasks. Instructors and admins only. */
class MarkingController extends Controller
{
    private function authorizeMarker(): void
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'instructor'], true), 403);
    }

    private function mine(ExamEvaluation $e): void
    {
        $this->authorizeMarker();
        abort_unless(auth()->user()->role === 'admin' || ($e->marker_id === auth()->id() && $e->status === 'claimed'), 403);
    }

    public function queue()
    {
        $this->authorizeMarker();
        $me = auth()->id();
        $base = ExamEvaluation::query()
            ->join('exam_attempts as a', 'a.id', '=', 'exam_evaluations.attempt_id')
            ->join('exam_tests as t', 't.id', '=', 'a.test_id')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->select('exam_evaluations.*', 't.title as test_title', 'u.name as student');
        $pending = (clone $base)->where('exam_evaluations.status', 'pending')->orderBy('exam_evaluations.created_at')->limit(100)->get();
        $mine    = (clone $base)->where('exam_evaluations.status', 'claimed')->where('exam_evaluations.marker_id', $me)->orderBy('exam_evaluations.claimed_at')->get();
        $done    = (clone $base)->where('exam_evaluations.status', 'marked')->where('exam_evaluations.marker_id', $me)->orderByDesc('exam_evaluations.marked_at')->limit(20)->get();
        return view('exam.marking.queue', compact('pending', 'mine', 'done'));
    }

    public function claim(ExamEvaluation $evaluation)
    {
        $this->authorizeMarker();
        // atomic: only one marker can win
        $won = ExamEvaluation::where('id', $evaluation->id)->where('status', 'pending')
            ->update(['status' => 'claimed', 'marker_id' => auth()->id(), 'claimed_at' => now()]);
        if (!$won) {
            return redirect()->route('marking.queue')->with('error', 'Someone else already claimed this task.');
        }
        return redirect()->route('marking.show', $evaluation->id);
    }

    public function release(ExamEvaluation $evaluation)
    {
        $this->mine($evaluation);
        if ($evaluation->status === 'claimed') {
            $evaluation->update(['status' => 'pending', 'marker_id' => null, 'claimed_at' => null]);
        }
        return redirect()->route('marking.queue')->with('success', 'Released back to the queue.');
    }

    public function show(ExamEvaluation $evaluation)
    {
        $this->authorizeMarker();
        abort_unless(auth()->user()->role === 'admin' || $evaluation->marker_id === auth()->id(), 403);

        $attempt  = ExamAttempt::with('test')->findOrFail($evaluation->attempt_id);
        $question = ExamQuestion::findOrFail($evaluation->question_id);
        $group    = ExamGroup::findOrFail($question->group_id);
        $part     = ExamPart::findOrFail($group->part_id);
        $answer   = ExamAnswer::where('attempt_id', $attempt->id)->where('question_id', $question->id)->first();
        $text     = $answer && is_string($answer->answer) ? $answer->answer : '';
        $recording = SpeakingRecording::where('attempt_id', $attempt->id)->where('question_id', $question->id)->where('status', 'ready')->first();
        return view('exam.marking.mark', [
            'e' => $evaluation, 'attempt' => $attempt, 'question' => $question, 'group' => $group, 'part' => $part,
            'text' => $text, 'student' => User::find($attempt->user_id), 'criteria' => Rubrics::criteria($evaluation->rubric),
            'recording' => $recording,
            'recordingUrl' => $recording ? route('exam.speaking.audio', [$attempt->id, $question->id]) : null,
            'locked' => $evaluation->status === 'marked',
        ]);
    }

    public function submit(Request $request, ExamEvaluation $evaluation, AttemptService $svc)
    {
        $this->mine($evaluation);
        abort_unless($evaluation->status === 'claimed' || auth()->user()->role === 'admin', 409);

        $request->validate(['scores' => 'required|array', 'feedback' => 'nullable|string|max:5000']);
        try {
            $band = Rubrics::compute($evaluation->rubric, (array) $request->input('scores'));
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $updateData = [
            'status' => 'marked', 'marker_id' => $evaluation->marker_id ?: auth()->id(),
            'scores' => collect(Rubrics::criteria($evaluation->rubric))->map(fn($c, $k) => (float) $request->input("scores.$k"))->all(),
            'band' => $band, 'feedback' => $request->input('feedback'), 'marked_at' => now(),
        ];
        if ($evaluation->remark_status === 'requested') {
            $updateData['remark_status'] = 'completed';
        }
        $evaluation->update($updateData);
        $svc->refreshWritingResult($evaluation->attempt_id);

        $attempt = ExamAttempt::find($evaluation->attempt_id);
        if (($attempt->result['marking'] ?? '') === 'complete') {
            $student = User::find($attempt->user_id);
            try {
                Mail::raw("Your writing test has been marked. View your result and feedback: " . route('exam.result', $attempt->id),
                    fn($m) => $m->to($student->email)->subject('Your writing result is ready'));
            } catch (\Throwable $ex) {
                Log::warning('Result email failed', ['attempt' => $attempt->id, 'error' => $ex->getMessage()]);
            }
        }
        return redirect()->route('marking.queue')->with('success', 'Marked. Thank you.');
    }

    /** Optional Claude API pre-score ("indicative" only; trainer must still review and sign off). */
    public function aiPreScore(ExamEvaluation $evaluation, AiPreScorer $ai)
    {
        $this->authorizeMarker();
        abort_unless(auth()->user()->role === 'admin' || $evaluation->marker_id === auth()->id(), 403);

        $question = ExamQuestion::findOrFail($evaluation->question_id);
        $answer   = ExamAnswer::where('attempt_id', $evaluation->attempt_id)->where('question_id', $question->id)->first();
        $text     = $answer && is_string($answer->answer) ? $answer->answer : '';
        if (trim($text) === '') {
            return back()->with('error', 'AI pre-score requires a text response.');
        }

        try {
            $ai->preScore($evaluation, (string) $question->prompt, $text);
            return back()->with('success', 'Indicative AI pre-score generated. Review and sign off below.');
        } catch (\Throwable $e) {
            Log::warning('AI pre-score failed', ['evaluation' => $evaluation->id, 'error' => $e->getMessage()]);
            return back()->with('error', $e->getMessage());
        }
    }
}
