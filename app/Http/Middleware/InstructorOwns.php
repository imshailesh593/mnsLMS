<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ownership guard for instructor routes: `instructor.owns:<kind>,<source>`.
 *  - kind   = what the id refers to (course, section, lesson, quiz, question, batch, ...)
 *  - source = route parameter / request field holding the id; prefix `json:` for a JSON list of ids (sort endpoints)
 * Admins pass. A missing id is left to the controller's own validation; an unknown record is 404;
 * a record the instructor does not own (course owner / listed co-instructor, or the row's own user) is 403.
 */
class InstructorOwns
{
    public function handle(Request $request, Closure $next, string $kind, string $source = 'id'): Response
    {
        $user = $request->user();
        if (!$user || $user->role === 'admin') {
            return $next($request);
        }

        $raw = str_starts_with($source, 'json:') ? $request->input(substr($source, 5)) : ($request->route(preg_replace('/^json:/', '', $source)) ?? $request->input($source));
        if ($raw === null || $raw === '' || $raw === []) {
            return $next($request);
        }
        if (str_starts_with($source, 'json:')) {
            $ids = is_array($raw) ? $raw : (array) json_decode((string) $raw, true);
        } else {
            $ids = is_array($raw) ? $raw : [$raw];
        }
        foreach ($ids as $id) {
            if (!is_numeric($id)) {
                abort(404);
            }
            $verdict = $this->owns($kind, (int) $id, (int) $user->id);
            abort_if($verdict === null, 404);
            abort_unless($verdict, 403, 'You do not have access to this record.');
        }
        return $next($request);
    }

    /** true = owner, false = not owner, null = record does not exist */
    private function owns(string $kind, int $id, int $me): ?bool
    {
        $row = fn(string $table, string $col) => DB::table($table)->where('id', $id)->value($col);
        $exists = fn(string $table) => DB::table($table)->where('id', $id)->exists();

        switch ($kind) {
            case 'course':
                return $this->ownsCourse($id, $me);
            case 'section':
                return ($c = $row('sections', 'course_id')) === null && !$exists('sections') ? null : $this->ownsCourse((int) $c, $me);
            case 'lesson':
                return ($c = $row('lessons', 'course_id')) === null && !$exists('lessons') ? null : $this->ownsCourse((int) $c, $me);
            case 'batch':
                return ($c = $row('batches', 'course_id')) === null && !$exists('batches') ? null : $this->ownsCourse((int) $c, $me);
            case 'liveclass':
                return ($c = $row('live_classes', 'course_id')) === null && !$exists('live_classes') ? null : $this->ownsCourse((int) $c, $me);
            case 'quiz':
                return !$exists('quizzes') ? null : $this->ownsCourse((int) DB::table('sections')->where('id', $row('quizzes', 'section_id'))->value('course_id'), $me);
            case 'question':
                if (!$exists('questions')) return null;
                $sec = DB::table('quizzes')->where('id', $row('questions', 'quiz_id'))->value('section_id');
                return $this->ownsCourse((int) DB::table('sections')->where('id', $sec)->value('course_id'), $me);
            case 'appointment':
                return !$exists('appointments') ? null : (int) $row('appointments', 'teachers') === $me;
            case 'meeting':
                return !$exists('meetings') ? null : (int) $row('meetings', 'teachers_id') === $me;
            case 'tsched':
                return !$exists('teachers_schedule') ? null : (int) $row('teachers_schedule', 'teachers_id') === $me;
            case 'tutorsched':
                return !$exists('tutor_schedules') ? null : (int) $row('tutor_schedules', 'tutor_id') === $me;
            case 'tcanteach':
                return !$exists('tutor_can_teach') ? null : (int) $row('tutor_can_teach', 'instructor_id') === $me;
            case 'ticket':
                return !$exists('support_tickets') ? null : (int) $row('support_tickets', 'user_id') === $me;
            case 'bootcamp':
                return !$exists('bootcamps') ? null : (int) $row('bootcamps', 'user_id') === $me;
            case 'module':
                return !$exists('bootcamp_modules') ? null : $this->ownsBootcamp((int) $row('bootcamp_modules', 'bootcamp_id'), $me);
            case 'bclass':
                return !$exists('bootcamp_live_classes') ? null : $this->ownsModule((int) $row('bootcamp_live_classes', 'module_id'), $me);
            case 'bresource':
                return !$exists('bootcamp_resources') ? null : $this->ownsModule((int) $row('bootcamp_resources', 'module_id'), $me);
        }
        abort(500, 'Unknown ownership kind');
    }

    private function ownsCourse(int $courseId, int $me): ?bool
    {
        $c = DB::table('courses')->where('id', $courseId)->first(['user_id', 'instructor_ids']);
        if (!$c) {
            return null;
        }
        $co = json_decode((string) $c->instructor_ids, true) ?: [];
        return (int) $c->user_id === $me || in_array($me, array_map('intval', (array) $co), true);
    }

    private function ownsBootcamp(int $bootcampId, int $me): bool
    {
        return (int) DB::table('bootcamps')->where('id', $bootcampId)->value('user_id') === $me;
    }

    private function ownsModule(int $moduleId, int $me): bool
    {
        return $this->ownsBootcamp((int) DB::table('bootcamp_modules')->where('id', $moduleId)->value('bootcamp_id'), $me);
    }
}
