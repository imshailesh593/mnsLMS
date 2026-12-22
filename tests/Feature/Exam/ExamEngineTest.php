<?php

namespace Tests\Feature\Exam;

use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamQuestion;
use App\Models\Exam\ExamSeries;
use App\Models\Exam\ExamTest;
use App\Models\Exam\SeriesEntitlement;
use App\Models\User;
use App\Services\Exam\AttemptService;
use Database\Seeders\ExamSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExamEngineTest extends TestCase
{
    private ExamTest $test;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'database/migrations/2014_10_12_000000_create_users_table.php',
            'database/migrations/2026_12_17_000001_create_test_engine_tables.php',
            'database/migrations/2026_12_30_000001_add_part_id_to_exam_attempts.php',
            'database/migrations/2026_12_19_000001_create_exam_speaking_recordings_table.php',
            'database/migrations/2026_12_21_000001_add_skill_to_exam_sections.php',
            'database/migrations/2026_12_27_000001_add_section_lock_and_transfer_time.php',
        ] as $path) {
            Artisan::call('migrate', ['--path' => $path, '--force' => true]);
        }
        // minimal stand-ins for the legacy tables the error pages / helpers touch
        \Illuminate\Support\Facades\Schema::create('settings', function ($t) { $t->id(); $t->string('type'); $t->text('description')->nullable(); $t->timestamps(); });
        \Illuminate\Support\Facades\Schema::create('languages', function ($t) { $t->id(); $t->string('name'); });
        \Illuminate\Support\Facades\Schema::create('language_phrases', function ($t) { $t->id(); $t->unsignedBigInteger('language_id'); $t->text('phrase'); $t->text('translated'); });
        DB::table('languages')->insert(['name' => 'english']);
        DB::table('settings')->insert(['type' => 'language', 'description' => 'english']);
        (new ExamSeeder())->run();
        $this->test = ExamTest::where('skill', 'reading')->where('title', 'like', 'Sample:%')->firstOrFail();
        $this->test->update(['status' => 'published']);
        $this->user = User::forceCreate(['role' => 'student', 'email' => 's@example.com', 'name' => 'S', 'status' => 1,
            'password' => bcrypt('x'), 'email_verified_at' => now()]);
    }

    /** Run a request and return the HTTP status, including aborts (error pages need the full legacy schema). */
    private function statusOf(callable $request): int
    {
        $this->withoutExceptionHandling();
        try {
            return $request()->getStatusCode();
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            return $e->getStatusCode();
        }
    }

    private function correctPayload(): array
    {
        $p = [];
        $ids = DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')->join('exam_parts as p', 'p.id', '=', 'g.part_id')
            ->join('exam_sections as s', 's.id', '=', 'p.section_id')->where('s.test_id', $this->test->id)->pluck('q.id');
        foreach (ExamQuestion::whereIn('id', $ids)->get() as $q) {
            $a = $q->answer;
            $p[$q->id] = ['a' => count($a) > 1 ? $a : $a[0], 'f' => false, 't' => 5];
        }
        return $p;
    }

    public function test_import_creates_numbered_questions_and_draft_bands_exist(): void
    {
        $this->assertSame(10, ExamQuestion::where('marks', '>', 0)->count());   // 10 reading questions, 11 marks (multi-select is worth 2)
        $this->assertSame(6, ExamQuestion::where('marks', 0)->count());          // 2 writing + 4 speaking tasks (human-marked)
        $this->assertSame(6, DB::table('exam_band_tables')->count());
    }

    public function test_full_attempt_is_graded_and_banded(): void
    {
        $svc = app(AttemptService::class);
        $a = $svc->start($this->user, $this->test, 'exam');
        $this->assertTrue($svc->saveAnswers($a, $this->correctPayload()));
        $a = $svc->finalize($a);

        $this->assertSame('submitted', $a->status);
        $this->assertEquals(11.0, (float) $a->raw_score);
        $this->assertEquals(11.0, (float) $a->max_score);
        $this->assertEquals(4.0, (float) $a->band);               // 10-12 raw => band 4
        $this->assertSame($a->id, $svc->finalize($a)->id);        // idempotent
    }

    public function test_wrong_and_blank_answers_score_zero_and_partial(): void
    {
        $svc = app(AttemptService::class);
        $a = $svc->start($this->user, $this->test, 'practice');
        $multi = ExamQuestion::whereJsonLength('answer', 2)->where('marks', '>', 0)->first();
        $svc->saveAnswers($a, [$multi->id => ['a' => [$multi->answer[0]]]]);   // 1 of 2 correct
        $a = $svc->finalize($a);
        $this->assertEquals(1.0, (float) $a->raw_score);
    }

    public function test_start_twice_returns_same_live_attempt(): void
    {
        $svc = app(AttemptService::class);
        $a1 = $svc->start($this->user, $this->test, 'exam');
        $a2 = $svc->start($this->user, $this->test, 'exam');
        $this->assertSame($a1->id, $a2->id);
        $this->assertSame(1, ExamAttempt::count());
    }

    public function test_saves_after_deadline_are_rejected_and_attempt_is_graded(): void
    {
        $svc = app(AttemptService::class);
        $a = $svc->start($this->user, $this->test, 'exam');
        $a->update(['deadline_at' => now()->subSeconds(AttemptService::GRACE_SECONDS + 5)]);
        $this->assertFalse($svc->saveAnswers($a->fresh(), $this->correctPayload()));
        $this->assertSame('submitted', $a->fresh()->status);
        $this->assertEquals(0.0, (float) $a->fresh()->raw_score);   // late answers were NOT accepted
    }

    public function test_foreign_question_ids_are_ignored(): void
    {
        $svc = app(AttemptService::class);
        $a = $svc->start($this->user, $this->test, 'practice');
        $svc->saveAnswers($a, [999999 => ['a' => 'x']]);
        $this->assertSame(0, DB::table('exam_answers')->count());
    }

    public function test_data_endpoint_never_leaks_answer_keys(): void
    {
        $a = app(AttemptService::class)->start($this->user, $this->test, 'exam');
        $res = $this->actingAs($this->user)->getJson(route('exam.data', $a->id));
        $res->assertOk();
        $body = $res->getContent();
        $this->assertStringNotContainsString('"answer"', $body);
        $this->assertStringNotContainsString('explanation', $body);
        $this->assertStringNotContainsString('Paragraph B: farmland', $body);
    }

    public function test_other_users_cannot_touch_an_attempt(): void
    {
        $a = app(AttemptService::class)->start($this->user, $this->test, 'exam');
        $other = User::forceCreate(['role' => 'student', 'email' => 'o@example.com', 'name' => 'O', 'status' => 1,
            'password' => bcrypt('x'), 'email_verified_at' => now()]);
        $this->assertSame(404, $this->statusOf(fn() => $this->actingAs($other)->getJson(route('exam.data', $a->id))));
        $this->assertSame(404, $this->statusOf(fn() => $this->actingAs($other)->postJson(route('exam.save', $a->id), ['answers' => []])));
        $this->assertSame(404, $this->statusOf(fn() => $this->actingAs($other)->postJson(route('exam.submit', $a->id))));
        $this->assertSame(404, $this->statusOf(fn() => $this->actingAs($other)->get(route('exam.result', $a->id))));
    }

    public function test_paid_test_requires_entitlement(): void
    {
        $this->test->update(['is_free' => false]);
        $this->assertSame(403, $this->statusOf(fn() => $this->actingAs($this->user)->post(route('exam.start', $this->test->slug))));

        $series = ExamSeries::create(['exam_type_id' => $this->test->exam_type_id, 'title' => 'S', 'slug' => 's-1', 'price' => 100, 'validity_days' => 30, 'status' => 'published']);
        DB::table('exam_series_items')->insert(['series_id' => $series->id, 'test_id' => $this->test->id, 'position' => 0]);
        SeriesEntitlement::create(['user_id' => $this->user->id, 'series_id' => $series->id, 'valid_until' => now()->addDay(), 'amount' => 100]);
        $this->assertSame(302, $this->statusOf(fn() => $this->actingAs($this->user)->post(route('exam.start', $this->test->slug))));

        // expired entitlement => locked again
        SeriesEntitlement::query()->update(['valid_until' => now()->subDay()]);
        ExamAttempt::query()->delete();
        $this->assertSame(403, $this->statusOf(fn() => $this->actingAs($this->user)->post(route('exam.start', $this->test->slug))));
    }
}
