<?php

namespace Tests\Feature\Exam;

use App\Models\Exam\ExamAttempt;
use App\Models\User;
use App\Services\Exam\TestImporter;
use Database\Seeders\ExamSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Student test portal: dashboard, mock / section lists, filters, series, results, calculator. */
class PortalTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'database/migrations/2014_10_12_000000_create_users_table.php',
            'database/migrations/2026_12_17_000001_create_test_engine_tables.php',
            'database/migrations/2026_12_19_000001_create_exam_speaking_recordings_table.php',
            'database/migrations/2026_12_21_000001_add_skill_to_exam_sections.php',
            'database/migrations/2026_12_27_000001_add_section_lock_and_transfer_time.php',
            'database/migrations/2026_12_29_000001_add_difficulty_to_exam_tests.php',
        ] as $p) {
            Artisan::call('migrate', ['--path' => $p, '--force' => true]);
        }
        Schema::create('settings', function ($t) { $t->id(); $t->string('type'); $t->text('description')->nullable(); $t->timestamps(); });
        Schema::create('languages', function ($t) { $t->id(); $t->string('name'); });
        Schema::create('language_phrases', function ($t) { $t->id(); $t->unsignedBigInteger('language_id'); $t->text('phrase'); $t->text('translated'); });
        DB::table('languages')->insert(['name' => 'english']);
        DB::table('settings')->insert(['type' => 'language', 'description' => 'english']);
        (new ExamSeeder())->run();
        $this->user = User::forceCreate(['role' => 'student', 'email' => 'p@example.com', 'name' => 'Pat Student', 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
    }

    private function make(string $skill, string $title, array $attrs = [])
    {
        $sec = ['title' => 'S', 'parts' => [['title' => 'P', 'passage' => '<p>x</p>', 'groups' => [['qtype' => 'short_answer', 'questions' => [['prompt' => 'Q', 'answer' => ['a']]]]]]]];
        $t = app(TestImporter::class)->import(['exam' => 'ielts_academic', 'skill' => $skill, 'title' => $title, 'duration_minutes' => 20, 'sections' => [$sec]]);
        DB::table('exam_tests')->where('id', $t->id)->update(array_merge(['status' => 'published', 'is_free' => 1], $attrs));
        return $t->id;
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['dashboard', 'mock-tests', 'section-tests', 'test-series', 'my-results', 'band-calculator'] as $p) {
            $this->get("/exams/$p")->assertRedirect('/login');
        }
    }

    public function test_students_hitting_catalogue_land_on_dashboard(): void
    {
        $this->actingAs($this->user)->get('/exams')->assertRedirect('/exams/dashboard');
    }

    public function test_dashboard_renders_with_counts(): void
    {
        $this->make('full', 'Mock A');
        $this->make('listening', 'Listen A');
        $r = $this->actingAs($this->user)->get('/exams/dashboard');
        $r->assertOk()->assertSee('Welcome Back, Pat')->assertSee('Completed Mock Tests')->assertSee('Completed Section Tests');
    }

    public function test_mock_list_shows_only_full_tests_and_filters_by_difficulty_and_status(): void
    {
        $a = $this->make('full', 'Mock Easy One', ['difficulty' => 'easy']);
        $this->make('full', 'Mock Hard Two', ['difficulty' => 'hard']);
        $this->make('listening', 'Listening Only Test');

        $r = $this->actingAs($this->user)->get('/exams/mock-tests');
        $r->assertOk()->assertSee('Mock Easy One')->assertSee('Mock Hard Two')->assertDontSee('Listening Only Test')->assertSee('Total : 2');

        $this->actingAs($this->user)->get('/exams/mock-tests?difficulty=hard')->assertSee('Mock Hard Two')->assertSee('Hard')->assertDontSee('Mock Easy One');

        ExamAttempt::forceCreate(['user_id' => $this->user->id, 'test_id' => $a, 'status' => 'in_progress', 'mode' => 'exam', 'started_at' => now(), 'deadline_at' => now()->addHour()]);
        $this->actingAs($this->user)->get('/exams/mock-tests?status=paused')->assertSee('Mock Easy One')->assertDontSee('Mock Hard Two');
        $this->actingAs($this->user)->get('/exams/mock-tests')->assertSee('Paused : 1');
    }

    public function test_section_tests_are_split_by_skill_tab(): void
    {
        $this->make('listening', 'Listening Alpha');
        $this->make('reading', 'Reading Beta');
        $this->actingAs($this->user)->get('/exams/section-tests?skill=reading')->assertOk()->assertSee('Reading Beta')->assertDontSee('Listening Alpha');
        $this->actingAs($this->user)->get('/exams/section-tests')->assertSee('Listening Alpha')->assertDontSee('Reading Beta');
    }

    public function test_paid_tests_show_locked_and_upgrade(): void
    {
        $this->make('full', 'Paid Mock', ['is_free' => 0]);
        $this->actingAs($this->user)->get('/exams/mock-tests')->assertSee('Paid Mock')->assertSee('Upgrade')->assertSee('Locked');
    }

    public function test_other_pages_render(): void
    {
        $this->actingAs($this->user)->get('/exams/test-series')->assertOk()->assertSee('Test Series');
        $this->actingAs($this->user)->get('/exams/my-results')->assertOk()->assertSee('My Results');
        $this->actingAs($this->user)->get('/exams/band-calculator')->assertOk()->assertSee('Band Score Calculator');
    }

    public function test_results_never_show_another_students_attempts(): void
    {
        $other = User::forceCreate(['role' => 'student', 'email' => 'o@example.com', 'name' => 'Other', 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
        $t = $this->make('full', 'Their Private Mock');
        ExamAttempt::forceCreate(['user_id' => $other->id, 'test_id' => $t, 'status' => 'submitted', 'mode' => 'exam', 'started_at' => now(), 'submitted_at' => now(), 'raw_score' => 5, 'max_score' => 10, 'band' => 6.5]);
        $this->actingAs($this->user)->get('/exams/my-results')->assertDontSee('Their Private Mock');
        $this->actingAs($this->user)->get('/exams/mock-tests')->assertSee('1 students');
    }

    public function test_admin_can_set_difficulty_and_it_shows_in_the_list(): void
    {
        $t = $this->make('full', 'Rated Mock');
        $admin = User::forceCreate(['role' => 'admin', 'email' => 'a@example.com', 'name' => 'Adm', 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);

        $this->actingAs($admin)->post("/admin/exams/tests/$t/difficulty", ['difficulty' => 'hard'])->assertSessionHas('success');
        $this->assertSame('hard', DB::table('exam_tests')->where('id', $t)->value('difficulty'));

        $this->actingAs($admin)->post("/admin/exams/tests/$t/difficulty", ['difficulty' => 'bogus'])->assertSessionHasErrors('difficulty');
        $this->actingAs($admin)->post("/admin/exams/tests/$t/difficulty", ['difficulty' => ''])->assertSessionHas('success');
        $this->assertNull(DB::table('exam_tests')->where('id', $t)->value('difficulty'));
    }

    public function test_students_cannot_set_difficulty(): void
    {
        $t = $this->make('full', 'Guarded Mock');
        $this->actingAs($this->user)->post("/admin/exams/tests/$t/difficulty", ['difficulty' => 'hard'])->assertRedirect('/login');
        $this->assertNull(DB::table('exam_tests')->where('id', $t)->value('difficulty'));
    }

    public function test_legacy_chat_routes_answer_404_instead_of_crashing(): void
    {
        $this->withoutExceptionHandling();
        foreach ([['post', '/chat/save'], ['get', '/chat/inbox/5']] as [$m, $url]) {
            try {
                $this->actingAs($this->user)->$m($url);
                $this->fail("$url should have been 404");
            } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) {
                $this->assertTrue(true);
            }
        }
    }
}
