<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\QuizSubmission;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Web pages opened from the mobile app after a one-time handoff. */
class MobileWebController extends Controller
{
    public function handoff(Request $request, string $nonce)
    {
        $key   = 'handoff:' . hash('sha256', $nonce);
        $entry = Cache::pull($key); // single use
        if (!$entry) {
            abort(410, 'This link has expired. Please go back to the app and try again.');
        }

        $user = User::where('id', $entry['user_id'])->where('status', 1)->where('role', 'student')->first();
        abort_unless($user, 403);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('mobile_session', true);

        switch ($entry['type']) {
            case 'course':
                return $this->startCheckout((int) $entry['id'], $user);
            case 'lesson':
                return redirect()->route('mobile.lesson', $entry['id']);
            case 'quiz':
                return redirect()->route('mobile.quiz', $entry['id']);
            case 'file':
                return redirect()->route('mobile.file', $entry['id']);
            case 'exams':
                return redirect()->route('exam.index');
            case 'exam_test':
                $test = \App\Models\Exam\ExamTest::published()->find($entry['id']);
                abort_unless($test, 404);
                return redirect()->route('exam.show', $test->slug);
            case 'exam_series':
                return app(\App\Http\Controllers\Exam\StudentExamController::class)->buySeries($request, (int) $entry['id']);   // sets server-priced checkout, then /payment
            case 'exam_attempt':
                return redirect()->route('exam.run', $entry['id']);   // ownership re-checked by the route
            case 'exam_result':
                return redirect()->route('exam.result', $entry['id']);   // ownership re-checked by the route
        }
        abort(404);
    }

    private function startCheckout(int $course_id, User $user)
    {
        $course = Course::find($course_id);
        abort_unless($course, 404);

        if ($course->user_id == $user->id || enroll_status($course->id, $user->id) === 'valid') {
            return redirect()->route('my.courses');
        }
        if (!$course->is_paid) {
            return redirect()->route('purchase.course', $course->id); // free enroll path
        }
        if (CartItem::where('user_id', $user->id)->where('course_id', $course->id)->doesntExist()) {
            CartItem::insert(['user_id' => $user->id, 'course_id' => $course->id]);
        }
        return redirect()->route('cart');
    }

    private function authorizeCourse(Course $course): void
    {
        $user = auth()->user();
        $ok = $course->user_id == $user->id
            || !$course->is_paid
            || enroll_status($course->id, $user->id) === 'valid';
        abort_unless($ok, 403, 'You are not enrolled in this course.');
    }

    public function lesson(int $id)
    {
        $lesson = Lesson::findOrFail($id);
        $course = Course::findOrFail($lesson->course_id);
        $this->authorizeCourse($course);

        return response()
            ->view('mobile.lesson', ['lesson' => $lesson, 'html' => HtmlSanitizer::clean($lesson->attachment)])
            ->header('Content-Security-Policy', "default-src 'none'; img-src https: data:; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'");
    }

    public function quiz(int $id)
    {
        $lesson = Lesson::findOrFail($id);
        $course = Course::findOrFail($lesson->course_id);
        $this->authorizeCourse($course);

        $submits = QuizSubmission::where('quiz_id', $id)->where('user_id', auth()->id())->orderByDesc('id')->get();
        return view('mobile.quiz', [
            'quiz'      => $lesson,
            'questions' => Question::where('quiz_id', $id)->orderBy('sort')->orderBy('id')->get(),
            'submits'   => $submits,
            'canSubmit' => $submits->count() < max(1, (int) $lesson->retake),
        ]);
    }

    public function file(int $id)
    {
        $lesson = Lesson::findOrFail($id);
        $course = Course::findOrFail($lesson->course_id);
        $this->authorizeCourse($course);

        $name = basename((string) $lesson->attachment);
        $path = public_path('uploads/lesson_file/attachment/' . $name);
        abort_unless($name !== '' && is_file($path), 404);
        return response()->download($path);
    }

    /** Signed, short-lived, range-capable stream of a system-hosted video (used by in-app players & offline download). */
    public function media(Request $request, int $lesson, int $user)
    {
        // signature already verified by the 'signed' middleware; re-check entitlement at request time
        $l = Lesson::findOrFail($lesson);
        $course = Course::findOrFail($l->course_id);
        $u = User::where('id', $user)->where('status', 1)->first();
        abort_unless($u, 403);
        $ok = $course->user_id == $u->id || $u->role === 'admin' || !$course->is_paid || $l->is_free
            || enroll_status($course->id, $u->id) === 'valid';
        abort_unless($ok, 403);

        $name = basename((string) $l->lesson_src);
        foreach (['assets/upload/lesson_file/videos/', 'uploads/lesson_file/videos/'] as $dir) {
            $path = public_path($dir . $name);
            if ($name !== '' && is_file($path)) {
                return response()->file($path, ['Cache-Control' => 'private, max-age=0', 'Content-Disposition' => 'inline']);
            }
        }
        abort(404);
    }
}
