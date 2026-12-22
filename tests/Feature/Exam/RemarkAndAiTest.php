<?php

namespace Tests\Feature\Exam;

use App\Models\Exam\ExamEvaluation;
use App\Models\Exam\ExamTest;
use App\Models\User;
use App\Services\Exam\AiPreScorer;
use App\Services\Exam\AttemptService;
use Database\Seeders\ExamSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RemarkAndAiTest extends TestCase
{
    private ExamTest $test;
    private User $student;
    private User $instructor;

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
        ] as $path) {
            Artisan::call('migrate', ['--path' => $path, '--force' => true]);
        }
        Schema::create('settings', function ($t) { $t->id(); $t->string('type'); $t->text('description')->nullable(); $t->timestamps(); });
        Schema::create('languages', function ($t) { $t->id(); $t->string('name'); });
        Schema::create('language_phrases', function ($t) { $t->id(); $t->unsignedBigInteger('language_id'); $t->text('phrase'); $t->text('translated'); });
        DB::table('languages')->insert(['name' => 'english']);
        DB::table('settings')->insert(['type' => 'language', 'description' => 'english']);

        (new ExamSeeder())->run();
        $this->test = ExamTest::where('skill', 'writing')->firstOrFail();
        $this->test->update(['status' => 'published']);

        $this->student = User::forceCreate([
            'role' => 'student', 'email' => 'rm-s@example.com', 'name' => 'Student',
            'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now(),
        ]);
        $this->instructor = User::forceCreate([
            'role' => 'instructor', 'email' => 'rm-t@example.com', 'name' => 'Trainer',
            'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now(),
        ]);
    }

    public function test_student_can_request_remark_and_trainer_completes_it(): void
    {
        $svc = app(AttemptService::class);
        $a = $svc->start($this->student, $this->test, 'exam');
        $qids = DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->join('exam_parts as p', 'p.id', '=', 'g.part_id')->join('exam_sections as s', 's.id', '=', 'p.section_id')
            ->where('s.test_id', $this->test->id)->orderBy('q.number')->pluck('q.id')->all();

        $essay = implode(' ', array_fill(0, 160, 'word'));
        $svc->saveAnswers($a, [$qids[0] => ['a' => $essay, 'f' => false, 't' => 60], $qids[1] => ['a' => $essay, 'f' => false, 't' => 60]]);
        $a = $svc->finalize($a);

        $evals = ExamEvaluation::where('attempt_id', $a->id)->orderBy('id')->get();
        foreach ($evals as $e) {
            $this->flushSession();
            $this->actingAs($this->instructor)->post(route('marking.claim', $e->id));
            $this->actingAs($this->instructor)->post(route('marking.submit', $e->id), [
                'scores' => ['task_response' => 6, 'coherence_cohesion' => 6, 'lexical_resource' => 6, 'grammatical_range' => 6],
                'feedback' => 'Initial mark.',
            ]);
        }
        $this->assertSame('complete', $a->fresh()->result['marking']);

        // Student requests re-mark on first task
        $this->flushSession();
        $this->actingAs($this->student)->post(route('exam.remark', [$a->id, $evals[0]->id]), [
            'reason' => 'Please review my coherence and paragraphing in Task 1.',
        ])->assertRedirect(route('exam.result', $a->id));

        $e0 = $evals[0]->fresh();
        $this->assertSame('pending', $e0->status);
        $this->assertSame('requested', $e0->remark_status);
        $this->assertNull($e0->marker_id);
        $this->assertSame('pending', $a->fresh()->result['marking']);

        // Trainer re-claims and submits updated marks
        $this->flushSession();
        $this->actingAs($this->instructor)->post(route('marking.claim', $e0->id))->assertRedirect();
        $this->actingAs($this->instructor)->post(route('marking.submit', $e0->id), [
            'scores' => ['task_response' => 7, 'coherence_cohesion' => 7, 'lexical_resource' => 7, 'grammatical_range' => 7],
            'feedback' => 'Re-marked: clearer structure than initially credited.',
        ])->assertRedirect(route('marking.queue'));

        $e0->refresh();
        $this->assertSame('marked', $e0->status);
        $this->assertSame('completed', $e0->remark_status);
        $this->assertEquals(7.0, (float) $e0->band);
        $this->assertSame('complete', $a->fresh()->result['marking']);
    }

    public function test_ai_prescore_stores_indicative_band_without_marking_official(): void
    {
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-2.5-flash']);
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [[
                    'text' => json_encode([
                        'scores' => ['task_response' => 6.5, 'coherence_cohesion' => 7.0, 'lexical_resource' => 6.5, 'grammatical_range' => 6.0],
                        'feedback' => 'Good overview; watch article accuracy.',
                    ]),
                ]]]]],
            ], 200),
        ]);

        $svc = app(AttemptService::class);
        $a = $svc->start($this->student, $this->test, 'exam');
        $qid = DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->join('exam_parts as p', 'p.id', '=', 'g.part_id')->join('exam_sections as s', 's.id', '=', 'p.section_id')
            ->where('s.test_id', $this->test->id)->value('q.id');
        $svc->saveAnswers($a, [$qid => ['a' => implode(' ', array_fill(0, 160, 'sample')), 'f' => false, 't' => 30]]);
        $svc->finalize($a);

        $eval = ExamEvaluation::where('attempt_id', $a->id)->where('question_id', $qid)->firstOrFail();
        $updated = app(AiPreScorer::class)->preScore($eval, 'Describe the chart.', 'Sample essay...');

        $this->assertSame('pending', $updated->status);
        $this->assertNull($updated->band);
        $this->assertEquals(6.5, (float) $updated->ai_band);
        $this->assertSame('Good overview; watch article accuracy.', $updated->ai_feedback);
    }
}
