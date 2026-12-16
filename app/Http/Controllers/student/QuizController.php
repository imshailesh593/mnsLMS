<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\QuizSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class QuizController extends Controller
{
    public function quiz_submit(Request $request)
    {
        $quiz_id = (int) $request->quiz_id;
        $lesson  = Lesson::where('id', $quiz_id)->first();
        abort_unless($lesson, 404);
        $this->assertCanAccessQuiz($lesson);

        $retake = (int) $lesson->retake;
        $submit = QuizSubmission::where('quiz_id', $quiz_id)->where('user_id', auth()->id())->count();
        // attempts allowed = retake (min 1), matching the quiz UI
        if ($submit >= max(1, $retake)) {
            Session::flash('warning', get_phrase('Attempt has been over.'));
            return redirect()->back();
        }

        $inputs = collect($request->except(['_token', 'quiz_id']))->filter(fn($v) => $v !== null && $v !== '');

        // normalise every submitted value to a list of strings, keyed by question id
        $submits = collect();
        foreach ($inputs as $qid => $value) {
            if (!ctype_digit((string) $qid)) {
                continue;
            }
            if (is_string($value) && $value !== 'true' && $value !== 'false') {
                $decoded = json_decode($value, true);
                $value   = is_array($decoded) ? array_column($decoded, 'value') : [$value];
            }
            $submits[(int) $qid] = $value;
        }

        // only questions that belong to THIS quiz can be graded
        $questions = Question::where('quiz_id', $quiz_id)->whereIn('id', $submits->keys())->get();

        $right_answers = $wrong_answers = [];
        foreach ($questions as $question) {
            $correct   = json_decode($question->answer, true);
            $submitted = $submits[$question->id];
            $isCorrect = false;

            if ($question->type == 'mcq') {
                $c = array_map('strval', (array) $correct);
                $s = array_map('strval', (array) $submitted);
                sort($c);
                sort($s);
                $isCorrect = $c === $s;
            } elseif ($question->type == 'fill_blanks') {
                $c = array_values((array) $correct);
                $s = array_values((array) $submitted);
                if (count($s) === 1 && count($c) > 1) {
                    $s = array_map('trim', explode(',', (string) $s[0]));
                }
                $isCorrect = count($c) === count($s);
                if ($isCorrect) {
                    foreach ($c as $i => $ans) {
                        if (strtolower(trim((string) $ans)) !== strtolower(trim((string) $s[$i]))) {
                            $isCorrect = false;
                            break;
                        }
                    }
                }
            } elseif ($question->type == 'true_false') {
                $isCorrect = strtolower(trim(json_encode($correct), '"')) === strtolower(trim((string) (is_array($submitted) ? ($submitted[0] ?? '') : $submitted)));
            }

            $isCorrect ? $right_answers[] = $question->id : $wrong_answers[] = $question->id;
        }

        $data['quiz_id']        = $quiz_id;
        $data['user_id']        = auth()->id();
        $data['correct_answer'] = $right_answers ? json_encode($right_answers) : null;
        $data['wrong_answer']   = $wrong_answers ? json_encode($wrong_answers) : null;
        $data['submits']        = $submits->count() > 0 ? json_encode($submits->toArray()) : null;

        QuizSubmission::insert($data);
        Session::flash('success', get_phrase('Your answers have been submitted.'));
        return redirect()->back();
    }

    /** Student must be enrolled (or be the owner/admin) to touch a quiz. */
    private function assertCanAccessQuiz(Lesson $lesson): void
    {
        $user = auth()->user();
        if ($user->role === 'admin') {
            return;
        }
        $course = \App\Models\Course::find($lesson->course_id);
        abort_unless($course, 404);
        if ($course->user_id == $user->id) {
            return;
        }
        if ($course->is_paid) {
            abort_unless(enroll_status($course->id, $user->id) === 'valid', 403);
        }
    }

    public function load_result(Request $request)
    {
        $lesson = Lesson::where('id', $request->quiz_id)->firstOrFail();
        $this->assertCanAccessQuiz($lesson);
        $page_data['quiz']      = $lesson;
        $page_data['questions'] = Question::where('quiz_id', $request->quiz_id)->get();
        $page_data['result']    = QuizSubmission::where('id', $request->submit_id)
            ->where('quiz_id', $request->quiz_id)
            ->where('user_id', auth()->user()->id)
            ->first();
        return view('course_player.quiz.result', $page_data);
    }

    public function load_questions(Request $request)
    {
        $lesson = Lesson::where('id', $request->quiz_id)->firstOrFail();
        $this->assertCanAccessQuiz($lesson);
        $page_data['quiz']      = $lesson;
        $page_data['questions'] = Question::where('quiz_id', $request->quiz_id)->get();
        $page_data['submits']   = QuizSubmission::where('quiz_id', $request->quiz_id)
            ->where('user_id', auth()->user()->id)
            ->get();
        return view('course_player.quiz.questions', $page_data);
    }
}
