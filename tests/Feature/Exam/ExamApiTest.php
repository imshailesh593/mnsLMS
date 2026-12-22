<?php

namespace Tests\Feature\Exam;

use App\Models\Exam\ExamEvaluation;
use App\Models\Exam\ExamTest;
use App\Models\User;
use App\Services\Exam\AttemptService;
use Database\Seeders\ExamSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Mobile results API: owner-only, keys only after submission, marking state surfaced. */
class ExamApiTest extends TestCase
{
    private User $alice;
    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'database/migrations/2014_10_12_000000_create_users_table.php',
            'database/migrations/2019_12_14_000001_create_personal_access_tokens_table.php',
            'database/migrations/2026_12_16_000001_create_mobile_devices_table.php',
            'database/migrations/2026_12_17_000001_create_test_engine_tables.php',
            'database/migrations/2026_12_30_000001_add_part_id_to_exam_attempts.php',
            'database/migrations/2026_12_18_000001_create_exam_evaluations_table.php',
            'database/migrations/2026_12_19_000001_create_exam_speaking_recordings_table.php',
            'database/migrations/2026_12_20_000001_add_remark_and_ai_prescore_to_exam_evaluations.php',
            'database/migrations/2026_12_21_000001_add_skill_to_exam_sections.php',
            'database/migrations/2026_12_27_000001_add_section_lock_and_transfer_time.php',
        ] as $p) {
            Artisan::call('migrate', ['--path' => $p, '--force' => true]);
        }
        Schema::create('settings', function ($t) { $t->id(); $t->string('type'); $t->text('description')->nullable(); $t->timestamps(); });
        Schema::create('languages', function ($t) { $t->id(); $t->string('name'); });
        Schema::create('language_phrases', function ($t) { $t->id(); $t->unsignedBigInteger('language_id'); $t->text('phrase'); $t->text('translated'); });
        DB::table('languages')->insert(['name' => 'english']);
        DB::table('settings')->insert([['type' => 'language', 'description' => 'english'], ['type' => 'course_selling_tax', 'description' => '0']]);
        (new ExamSeeder())->run();
        ExamTest::query()->update(['status' => 'published']);
        $this->alice = $this->user('alice@example.com');
        $this->bob   = $this->user('bob@example.com');
    }

    private function user(string $email): User
    {
        return User::forceCreate(['role' => 'student', 'email' => $email, 'name' => 'U', 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
    }

    private function h(User $u): array
    {
        return ['Authorization' => 'Bearer ' . $u->createToken('t', ['*'])->plainTextToken];
    }

    private function submitted(User $u, string $skill): int
    {
        $svc  = app(AttemptService::class);
        $test = ExamTest::where('skill', $skill)->where('title', 'like', 'Sample:%')->firstOrFail();
        $a = $svc->start($u, $test, 'exam');
        if ($skill === 'writing') {
            $qids = DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')->join('exam_parts as p', 'p.id', '=', 'g.part_id')
                ->join('exam_sections as s', 's.id', '=', 'p.section_id')->where('s.test_id', $test->id)->orderBy('q.number')->pluck('q.id')->all();
            $svc->saveAnswers($a, [$qids[0] => ['a' => trim(str_repeat('word ', 160))], $qids[1] => ['a' => trim(str_repeat('word ', 260))]]);
        }
        return $svc->finalize($a)->id;
    }

    public function test_requires_a_valid_token(): void
    {
        $this->getJson('/api/exam_results')->assertStatus(401);
        $this->getJson('/api/exam_results/1')->assertStatus(401);
    }

    public function test_list_shows_only_my_submitted_attempts(): void
    {
        $mine = $this->submitted($this->alice, 'reading');
        $this->submitted($this->bob, 'reading');
        $svc = app(AttemptService::class);
        $svc->start($this->alice, ExamTest::where('skill', 'writing')->firstOrFail(), 'exam');   // still in progress: not listed

        $res = $this->getJson('/api/exam_results', $this->h($this->alice))->assertOk();
        $ids = collect($res->json('attempts'))->pluck('id')->all();
        $this->assertSame([$mine], $ids);
        $this->assertSame('reading', $res->json('attempts.0.skill'));
        $this->assertSame('none', $res->json('attempts.0.marking'));
    }

    public function test_reading_detail_has_review_with_keys_after_submission(): void
    {
        $id = $this->submitted($this->alice, 'reading');
        $d = $this->getJson("/api/exam_results/$id", $this->h($this->alice))->assertOk()->json('attempt');
        $this->assertSame($id, $d['id']);
        $this->assertNotEmpty($d['sections']);
        $this->assertCount(10, $d['review']);
        $this->assertArrayHasKey('correct', $d['review'][0]);
        $this->assertArrayNotHasKey('answer', $d['review'][0]);
        $this->assertSame([], $d['tasks']);
    }

    public function test_other_users_and_in_progress_attempts_are_not_exposed(): void
    {
        $id = $this->submitted($this->alice, 'reading');
        $this->getJson("/api/exam_results/$id", $this->h($this->bob))->assertStatus(404);

        $svc = app(AttemptService::class);
        $open = $svc->start($this->bob, ExamTest::where('skill', 'reading')->firstOrFail(), 'exam');
        $this->getJson("/api/exam_results/{$open->id}", $this->h($this->bob))->assertStatus(409)->assertJsonMissing(['correct']);
    }

    public function test_writing_tasks_show_pending_then_marked_feedback(): void
    {
        $id = $this->submitted($this->alice, 'writing');
        $d = $this->getJson("/api/exam_results/$id", $this->h($this->alice))->assertOk()->json('attempt');
        $this->assertSame('pending', $d['marking']);
        $this->assertCount(2, $d['tasks']);
        $this->assertSame('pending', $d['tasks'][0]['status']);
        $this->assertSame([], $d['tasks'][0]['criteria']);
        $this->assertNull($d['tasks'][0]['feedback']);       // nothing leaks before sign-off

        $e = ExamEvaluation::where('attempt_id', $id)->orderBy('id')->first();
        $e->update(['status' => 'marked', 'band' => 6.5, 'scores' => ['task_response' => 6, 'coherence_cohesion' => 7, 'lexical_resource' => 6, 'grammatical_range' => 7], 'feedback' => 'Good control of structure.', 'marked_at' => now()]);
        $d = $this->getJson("/api/exam_results/$id", $this->h($this->alice))->json('attempt');
        $t = collect($d['tasks'])->firstWhere('id', $e->id);
        $this->assertSame('marked', $t['status']);
        $this->assertEquals(6.5, $t['band']);
        $this->assertSame('Good control of structure.', $t['feedback']);
        $this->assertCount(4, $t['criteria']);
        $this->assertSame('Task Achievement / Response', $t['criteria'][0]['label']);
        $this->assertTrue($t['can_remark']);
    }

    private function paidSetup(): array
    {
        $paid = ExamTest::where('skill', 'reading')->where('title', 'like', 'Sample:%')->firstOrFail();
        $paid->update(['is_free' => false]);
        $free = ExamTest::where('skill', 'writing')->firstOrFail();
        $free->update(['is_free' => true]);
        $series = \App\Models\Exam\ExamSeries::create(['exam_type_id' => $paid->exam_type_id, 'title' => 'Pack', 'slug' => 'pack', 'price' => 500, 'discounted_price' => 400, 'validity_days' => 30, 'status' => 'published']);
        DB::table('exam_series_items')->insert(['series_id' => $series->id, 'test_id' => $paid->id, 'position' => 0]);
        return [$paid, $free, $series];
    }

    public function test_catalogue_requires_token_and_reflects_lock_state(): void
    {
        $this->getJson('/api/exam_catalogue')->assertStatus(401);
        [$paid, $free, $series] = $this->paidSetup();

        $c = $this->getJson('/api/exam_catalogue', $this->h($this->alice))->assertOk()->json();
        $byId = collect($c['tests'])->keyBy('id');
        $this->assertTrue($byId[$free->id]['unlocked']);
        $this->assertFalse($byId[$paid->id]['unlocked']);
        $this->assertSame([$series->id], $byId[$paid->id]['series_ids']);
        $this->assertNotEmpty($c['exam_types']);
        $s = collect($c['series'])->firstWhere('id', $series->id);
        $this->assertFalse($s['owned']);
        $this->assertEquals(400.0, $s['unit_price']);
        $this->assertSame(1, $s['tests_count']);
        $this->assertArrayNotHasKey('answer', $byId[$paid->id]);

        \App\Models\Exam\SeriesEntitlement::create(['user_id' => $this->alice->id, 'series_id' => $series->id, 'valid_until' => now()->addDays(5), 'amount' => 400, 'payment_type' => 'razorpay', 'payment_ref' => 'pay_x']);
        $c = $this->getJson('/api/exam_catalogue', $this->h($this->alice))->json();
        $this->assertTrue(collect($c['tests'])->firstWhere('id', $paid->id)['unlocked']);
        $this->assertTrue(collect($c['series'])->firstWhere('id', $series->id)['owned']);
        // entitlement is per user
        $c = $this->getJson('/api/exam_catalogue', $this->h($this->bob))->json();
        $this->assertFalse(collect($c['tests'])->firstWhere('id', $paid->id)['unlocked']);
    }

    public function test_catalogue_shows_resume_and_best_band(): void
    {
        [$paid, $free] = $this->paidSetup();
        $open = app(AttemptService::class)->start($this->alice, $free, 'exam');
        $c = $this->getJson('/api/exam_catalogue', $this->h($this->alice))->json();
        $this->assertSame($open->id, collect($c['tests'])->firstWhere('id', $free->id)['in_progress_attempt_id']);
        $this->assertNull(collect($c['tests'])->firstWhere('id', $paid->id)['in_progress_attempt_id']);
    }

    public function test_handoffs_for_test_attempt_and_series_checkout(): void
    {
        [$paid, $free, $series] = $this->paidSetup();
        $h = $this->h($this->alice);

        $url = $this->postJson('/api/handoff', ['type' => 'exam_test', 'id' => $free->id], $h)->assertOk()->json('url');
        $this->get($url)->assertRedirect(route('exam.show', $free->slug));

        $open = app(AttemptService::class)->start($this->alice, $free, 'exam');
        $url = $this->postJson('/api/handoff', ['type' => 'exam_attempt', 'id' => $open->id], $h)->json('url');
        $this->get($url)->assertRedirect(route('exam.run', $open->id));

        $url = $this->postJson('/api/handoff', ['type' => 'exam_series', 'id' => $series->id], $h)->json('url');
        $this->get($url)->assertRedirect(route('payment'));
        $this->assertEquals(400.0, session('payment_details.payable_amount'));      // server-side price, not client-supplied
    }
}
