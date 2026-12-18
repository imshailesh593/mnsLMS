<?php

namespace Tests\Feature;

use App\Http\Middleware\InstructorOwns;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

/** Instructors can only act on records they own (course owner / listed co-instructor, or the row's own user). */
class InstructorOwnershipTest extends TestCase
{
    private User $a;
    private User $b;
    private User $co;
    private int $course;

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate', ['--path' => 'database/migrations/2014_10_12_000000_create_users_table.php', '--force' => true]);
        Schema::create('courses', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->text('instructor_ids')->nullable(); });
        Schema::create('sections', function ($t) { $t->id(); $t->unsignedBigInteger('course_id'); });
        Schema::create('lessons', function ($t) { $t->id(); $t->unsignedBigInteger('course_id'); });
        Schema::create('batches', function ($t) { $t->id(); $t->unsignedBigInteger('course_id'); });
        Schema::create('quizzes', function ($t) { $t->id(); $t->unsignedBigInteger('section_id'); });
        Schema::create('questions', function ($t) { $t->id(); $t->unsignedBigInteger('quiz_id'); });
        Schema::create('appointments', function ($t) { $t->id(); $t->unsignedBigInteger('teachers'); });
        Schema::create('meetings', function ($t) { $t->id(); $t->unsignedBigInteger('teachers_id'); });
        Schema::create('bootcamps', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); });
        Schema::create('bootcamp_modules', function ($t) { $t->id(); $t->unsignedBigInteger('bootcamp_id'); });
        Schema::create('bootcamp_live_classes', function ($t) { $t->id(); $t->unsignedBigInteger('module_id'); });
        $mk = fn($e) => User::forceCreate(['role' => 'instructor', 'email' => $e, 'name' => $e, 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
        $this->a = $mk('a@example.com');
        $this->b = $mk('b@example.com');
        $this->co = $mk('co@example.com');
        $this->course = DB::table('courses')->insertGetId(['user_id' => $this->a->id, 'instructor_ids' => json_encode([(string) $this->co->id])]);
    }

    /** 'ok' when the middleware lets the request through, otherwise the HTTP status it aborts with. */
    private function guard(User $u, string $kind, string $source, array $data)
    {
        $req = Request::create('/x', 'POST', $data);
        $req->setUserResolver(fn() => $u);
        try {
            (new InstructorOwns())->handle($req, fn() => response('ok'), $kind, $source);
            return 'ok';
        } catch (HttpExceptionInterface $e) {
            return $e->getStatusCode();
        }
    }

    public function test_course_tree_records_are_owner_or_co_instructor_only(): void
    {
        $sec  = DB::table('sections')->insertGetId(['course_id' => $this->course]);
        $les  = DB::table('lessons')->insertGetId(['course_id' => $this->course]);
        $bat  = DB::table('batches')->insertGetId(['course_id' => $this->course]);
        $quiz = DB::table('quizzes')->insertGetId(['section_id' => $sec]);
        $qst  = DB::table('questions')->insertGetId(['quiz_id' => $quiz]);

        foreach ([['course', 'id', $this->course], ['section', 'id', $sec], ['lesson', 'id', $les], ['batch', 'id', $bat], ['quiz', 'id', $quiz], ['question', 'id', $qst],
                  ['course', 'course_id', $this->course], ['section', 'section', $sec], ['quiz', 'quiz_id', $quiz]] as [$kind, $src, $id]) {
            $d = [$src => $id];
            $this->assertSame('ok', $this->guard($this->a, $kind, $src, $d), "owner $kind/$src");
            $this->assertSame('ok', $this->guard($this->co, $kind, $src, $d), "co-instructor $kind/$src");
            $this->assertSame(403, $this->guard($this->b, $kind, $src, $d), "stranger $kind/$src");
            $this->assertSame(404, $this->guard($this->a, $kind, $src, [$src => 99999]), "missing $kind/$src");
        }
    }

    public function test_sort_lists_need_every_id_to_be_owned_and_absent_ids_are_left_to_the_controller(): void
    {
        $mine = DB::table('lessons')->insertGetId(['course_id' => DB::table('courses')->insertGetId(['user_id' => $this->b->id])]);
        $theirs = DB::table('lessons')->insertGetId(['course_id' => $this->course]);
        $this->assertSame('ok', $this->guard($this->b, 'lesson', 'json:itemJSON', ['itemJSON' => json_encode([$mine])]));
        $this->assertSame(403, $this->guard($this->b, 'lesson', 'json:itemJSON', ['itemJSON' => json_encode([$mine, $theirs])]));
        $this->assertSame(404, $this->guard($this->b, 'lesson', 'json:itemJSON', ['itemJSON' => json_encode(['x'])]));
        $this->assertSame('ok', $this->guard($this->b, 'lesson', 'id', []));   // no id: validation is the controller's job
    }

    public function test_appointments_meetings_and_bootcamps_belong_to_their_instructor(): void
    {
        $ap = DB::table('appointments')->insertGetId(['teachers' => $this->a->id]);
        $me = DB::table('meetings')->insertGetId(['teachers_id' => $this->a->id]);
        $bc = DB::table('bootcamps')->insertGetId(['user_id' => $this->a->id]);
        $mo = DB::table('bootcamp_modules')->insertGetId(['bootcamp_id' => $bc]);
        $cl = DB::table('bootcamp_live_classes')->insertGetId(['module_id' => $mo]);
        foreach ([['appointment', $ap], ['meeting', $me], ['bootcamp', $bc], ['module', $mo], ['bclass', $cl]] as [$kind, $id]) {
            $this->assertSame('ok', $this->guard($this->a, $kind, 'id', ['id' => $id]), "own $kind");
            $this->assertSame(403, $this->guard($this->b, $kind, 'id', ['id' => $id]), "foreign $kind");
        }
    }

    public function test_instructor_routes_are_wired_to_the_guard(): void
    {
        $want = [
            'instructor/course/delete/{id}' => 'course,id', 'instructor/section/delete/{id}' => 'section,id', 'instructor/lesson/update' => 'lesson,id',
            'instructor/lesson/sort' => 'lesson,json:itemJSON', 'instructor/batches/update' => 'batch,id', 'instructor/appointments/delete/{id}' => 'appointment,id',
            'instructor/meetings/update' => 'meeting,id', 'instructor/bootcamp/delete/{id}' => 'bootcamp,id', 'instructor/live-class/delete/{id}' => 'liveclass,id',
            'instructor/course/question/update/{id}' => 'question,id', 'instructor/course/quiz/store' => 'section,section',
        ];
        $found = [];
        foreach (Route::getRoutes() as $r) {
            if (isset($want[$r->uri()])) {
                $found[$r->uri()] = in_array('instructor.owns:' . $want[$r->uri()], $r->gatherMiddleware(), true);
            }
        }
        $this->assertCount(count($want), $found, 'every listed route exists');
        $this->assertSame([], array_keys(array_filter($found, fn($ok) => !$ok)), 'routes missing the ownership guard');
    }
}
