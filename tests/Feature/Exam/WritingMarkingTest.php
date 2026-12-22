<?php

namespace Tests\Feature\Exam;

use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamEvaluation;
use App\Models\Exam\ExamQuestion;
use App\Models\Exam\ExamTest;
use App\Models\User;
use App\Services\Exam\AttemptService;
use Database\Seeders\ExamSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WritingMarkingTest extends TestCase
{
    private ExamTest $test;
    private User $student;
    private array $qids;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'database/migrations/2014_10_12_000000_create_users_table.php',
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
        DB::table('settings')->insert(['type' => 'language', 'description' => 'english']);
        (new ExamSeeder())->run();
        \App\Models\Exam\ExamTest::query()->update(['lock_sections' => false]);   // these tests submit every section at once; locking is covered in SectionLockTest
        $this->test = ExamTest::where('skill', 'writing')->firstOrFail();
        $this->test->update(['status' => 'published']);
        $this->student = $this->user('student', 's@example.com');
        $this->qids = DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')->join('exam_parts as p', 'p.id', '=', 'g.part_id')
            ->join('exam_sections as s', 's.id', '=', 'p.section_id')->where('s.test_id', $this->test->id)->orderBy('q.number')->pluck('q.id')->all();
    }

    private function user(string $role, string $email): User
    {
        return User::forceCreate(['role' => $role, 'email' => $email, 'name' => ucfirst($role), 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
    }

    /** Switch the logged-in user cleanly (fresh session) so AuthenticateSession doesn't see a stale password hash. */
    private function as(User $u): static
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        return $this->actingAs($u);
    }

    private function words(int $n): string
    {
        return trim(str_repeat('word ', $n));
    }

    private function submitEssays(?int $t1 = 160, ?int $t2 = 260): ExamAttempt
    {
        $svc = app(AttemptService::class);
        $a = $svc->start($this->student, $this->test, 'exam');
        $payload = [];
        if ($t1) $payload[$this->qids[0]] = ['a' => $this->words($t1)];
        if ($t2) $payload[$this->qids[1]] = ['a' => $this->words($t2)];
        $svc->saveAnswers($a, $payload);
        return $svc->finalize($a);
    }

    private function statusOf(callable $request): int
    {
        $this->withoutExceptionHandling();
        try {
            return $request()->getStatusCode();
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            return $e->getStatusCode();
        }
    }

    private const GOOD = ['task_response' => 6, 'coherence_cohesion' => 6, 'lexical_resource' => 6, 'grammatical_range' => 6];

    public function test_long_essays_are_stored_in_full_and_create_pending_evaluations(): void
    {
        $a = $this->submitEssays(1200, 260);
        $this->assertSame(2, ExamEvaluation::where('attempt_id', $a->id)->where('status', 'pending')->count());
        $this->assertSame(1200, ExamEvaluation::where('question_id', $this->qids[0])->first()->word_count);
        $this->assertSame('pending', $a->result['marking']);
        $this->assertNull($a->band);
        $this->assertEquals(0.0, (float) $a->max_score);   // essays carry no auto marks
    }

    public function test_blank_task_is_auto_band_zero_and_does_not_enter_the_queue(): void
    {
        $a = $this->submitEssays(null, 260);
        $blank = ExamEvaluation::where('question_id', $this->qids[0])->first();
        $this->assertSame('marked', $blank->status);
        $this->assertEquals(0.0, (float) $blank->band);
        $this->assertSame(1, ExamEvaluation::where('status', 'pending')->count());
    }

    public function test_students_cannot_open_the_marking_console(): void
    {
        $a = $this->submitEssays();
        $e = ExamEvaluation::first();
        $this->assertSame(403, $this->statusOf(fn() => $this->as($this->student)->get(route('marking.queue'))));
        $this->assertSame(403, $this->statusOf(fn() => $this->as($this->student)->post(route('marking.claim', $e->id))));
        $this->assertSame('pending', $e->fresh()->status);
    }

    public function test_only_one_marker_can_claim_and_only_the_claimer_can_mark(): void
    {
        $this->submitEssays();
        $e = ExamEvaluation::orderBy('id')->first();
        $m1 = $this->user('instructor', 'm1@example.com');
        $m2 = $this->user('instructor', 'm2@example.com');

        $this->as($m1)->post(route('marking.claim', $e->id))->assertRedirect(route('marking.show', $e->id));
        $this->as($m2)->post(route('marking.claim', $e->id))->assertRedirect(route('marking.queue'));  // lost the race
        $this->assertSame($m1->id, $e->fresh()->marker_id);
        $this->assertSame(403, $this->statusOf(fn() => $this->as($m2)->post(route('marking.submit', $e->id), ['scores' => self::GOOD])));
    }

    public function test_full_marking_flow_computes_weighted_band_and_validates_scores(): void
    {
        $a = $this->submitEssays();
        $m = $this->user('instructor', 'm@example.com');
        [$t1, $t2] = ExamEvaluation::orderBy('id')->get()->all();

        foreach ([$t1, $t2] as $e) { $this->as($m)->post(route('marking.claim', $e->id)); }

        // invalid score rejected, nothing saved
        $this->as($m)->post(route('marking.submit', $t1->id), ['scores' => array_merge(self::GOOD, ['task_response' => 9.5])])->assertSessionHas('error');
        $this->assertSame('claimed', $t1->fresh()->status);

        $this->as($m)->post(route('marking.submit', $t1->id), ['scores' => self::GOOD, 'feedback' => 'Good overview.'])->assertRedirect(route('marking.queue'));
        $this->assertSame('pending', $a->fresh()->result['marking']);          // task 2 still outstanding
        $this->assertNull($a->fresh()->band);

        $t2scores = ['task_response' => 7, 'coherence_cohesion' => 7, 'lexical_resource' => 7, 'grammatical_range' => 7];
        $this->as($m)->post(route('marking.submit', $t2->id), ['scores' => $t2scores, 'feedback' => 'Well argued.']);

        $a = $a->fresh();
        $this->assertSame('complete', $a->result['marking']);
        $this->assertEquals(6.5, (float) $a->band);                            // (6.0*1 + 7.0*2)/3 = 6.67 -> 6.5

        // student sees feedback; another student cannot
        $this->as($this->student)->get(route('exam.result', $a->id))->assertOk()->assertSee('Well argued.');
        $other = $this->user('student', 'x@example.com');
        $this->assertSame(404, $this->statusOf(fn() => $this->as($other)->get(route('exam.result', $a->id))));
    }

    public function test_essay_text_is_escaped_for_the_marker(): void
    {
        $svc = app(AttemptService::class);
        $a = $svc->start($this->student, $this->test, 'exam');
        $svc->saveAnswers($a, [$this->qids[0] => ['a' => '<script>alert(1)</script> ' . $this->words(160)], $this->qids[1] => ['a' => $this->words(260)]]);
        $svc->finalize($a);
        $m = $this->user('instructor', 'm@example.com');
        $e = ExamEvaluation::orderBy('id')->first();
        $this->as($m)->post(route('marking.claim', $e->id));
        $html = $this->as($m)->get(route('marking.show', $e->id))->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }
}
