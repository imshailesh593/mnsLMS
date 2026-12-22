<?php

namespace Tests\Feature\Exam;

use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamQuestion;
use App\Models\Exam\ExamTest;
use App\Models\User;
use App\Services\Exam\AttemptService;
use App\Services\Exam\McqExamService;
use App\Services\Exam\McqParser;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Admin-built MCQ exams: parser, builder service, scoring rules, access rules, results. */
class McqExamTest extends TestCase
{
    private User $student;
    private User $admin;
    private McqExamService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'database/migrations/2014_10_12_000000_create_users_table.php',
            'database/migrations/2026_12_17_000001_create_test_engine_tables.php',
            'database/migrations/2026_12_18_000001_create_exam_evaluations_table.php',
            'database/migrations/2026_12_19_000001_create_exam_speaking_recordings_table.php',
            'database/migrations/2026_12_20_000001_add_remark_and_ai_prescore_to_exam_evaluations.php',
            'database/migrations/2026_12_21_000001_add_skill_to_exam_sections.php',
            'database/migrations/2026_12_27_000001_add_section_lock_and_transfer_time.php',
            'database/migrations/2026_12_29_000001_add_difficulty_to_exam_tests.php',
            'database/migrations/2026_12_30_000001_add_part_id_to_exam_attempts.php',
            'database/migrations/2026_12_31_000001_add_mcq_exam_settings.php',
        ] as $p) {
            Artisan::call('migrate', ['--path' => $p, '--force' => true]);
        }
        $this->student = User::forceCreate(['role' => 'student', 'email' => 's@example.com', 'name' => 'Stu', 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
        $this->admin = User::forceCreate(['role' => 'admin', 'email' => 'a@example.com', 'name' => 'Adm', 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
        $this->svc = app(McqExamService::class);
    }

    private function exam(array $s = []): ExamTest
    {
        return $this->svc->create($s + ['title' => 'Quiz', 'duration_minutes' => 20, 'is_free' => true, 'show_answers' => 'after_submit'], $this->admin->id);
    }

    private function q(ExamTest $t, string $text, array $opts, array $correct, float $marks = 1)
    {
        return $this->svc->addQuestion($t, ['prompt' => $text, 'options' => $opts, 'correct' => $correct, 'marks' => $marks]);
    }

    private function publish(ExamTest $t): ExamTest
    {
        $t->forceFill(['status' => 'published'])->save();
        return $t->fresh();
    }

    /* ---- parser ---- */

    public function test_parser_reads_text_blocks_and_reports_errors(): void
    {
        $r = McqParser::parseText("Q: Capital of France?\nA) Berlin\nB) Paris\nAnswer: B\nMarks: 2\nExplanation: Paris.\n\nQ: Bad one\nA) x\nB) y\nAnswer: Z\n\nQ: Multi\nA) 1\nB) 2\nC) 3\nAnswer: A,C");
        $this->assertCount(2, $r['questions']);
        $this->assertSame(['Paris'], $r['questions'][0]['answer']);
        $this->assertEquals(2, $r['questions'][0]['marks']);
        $this->assertSame(['1', '3'], $r['questions'][1]['answer']);
        $this->assertCount(1, $r['errors']);
        $this->assertStringContainsString('Question 2', $r['errors'][0]);
    }

    public function test_parser_reads_csv(): void
    {
        $csv = "question,option_a,option_b,option_c,option_d,answer,marks,explanation\n\"2+2?\",3,4,5,6,B,1,Math\n";
        $r = McqParser::parseCsv($csv);
        $this->assertSame([], $r['errors']);
        $this->assertSame(['4'], $r['questions'][0]['answer']);
        $this->assertCount(4, $r['questions'][0]['options']);
    }

    /* ---- builder ---- */

    public function test_builder_numbers_groups_moves_and_deletes(): void
    {
        $t = $this->exam();
        $a = $this->q($t, 'One', ['x', 'y'], [0]);
        $b = $this->q($t, 'Two', ['x', 'y', 'z'], [0, 2]);
        $c = $this->q($t, 'Three', ['x', 'y'], [1]);
        $list = $this->svc->questions($t);
        $this->assertSame([1, 2, 3], $list->pluck('number')->all());
        $this->assertSame(['mcq_single', 'mcq_multi', 'mcq_single'], $list->pluck('qtype')->all());
        $this->assertSame(['x', 'z'], $list[1]->answer);

        $this->svc->move($t, $c, 'up');
        $this->assertSame(['One', 'Three', 'Two'], $this->svc->questions($t)->pluck('prompt')->map(fn($p) => strip_tags($p))->all());

        $this->svc->deleteQuestion($t, $a);
        $this->assertSame([1, 2], $this->svc->questions($t)->pluck('number')->all());
        $this->assertSame(0, DB::table('exam_groups')->whereNotExists(fn($q) => $q->select(DB::raw(1))->from('exam_questions')->whereColumn('exam_questions.group_id', 'exam_groups.id'))->count(), 'no orphan groups');
        $this->assertTrue(McqExamService::isMcqExam($t));
    }

    public function test_bulk_add_and_update(): void
    {
        $t = $this->exam();
        $n = $this->svc->addMany($t, McqParser::parseText("Q: A?\nA) 1\nB) 2\nAnswer: A\n\nQ: B?\nA) 1\nB) 2\nAnswer: B")['questions']);
        $this->assertSame(2, $n);
        $q = ExamQuestion::find($this->svc->questions($t)[0]->id);
        $this->svc->updateQuestion($t, $q, ['prompt' => 'Changed <b>', 'options' => ['p', 'q'], 'correct' => [1], 'marks' => 3]);
        $row = $this->svc->questions($t)[0];
        $this->assertSame(['q'], $row->answer);
        $this->assertStringContainsString('Changed &lt;b&gt;', $row->prompt);   // text is escaped, never raw HTML
        $this->assertEquals(5, $this->svc->totalMarks($t) + 1);
    }

    /* ---- scoring ---- */

    private function takeExam(ExamTest $t, array $answersByNumber)
    {
        $a = app(AttemptService::class)->start($this->student, $t, 'exam');
        foreach ($this->svc->questions($t) as $q) {
            if (array_key_exists($q->number, $answersByNumber)) {
                DB::table('exam_answers')->insert(['attempt_id' => $a->id, 'question_id' => $q->id, 'answer' => json_encode($answersByNumber[$q->number]), 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        return app(AttemptService::class)->finalize($a);
    }

    public function test_negative_marking_costs_wrong_answers_not_blanks_and_floors_at_zero(): void
    {
        $t = $this->publish($this->exam(['negative_percent' => 25, 'pass_percent' => 50]));
        $this->q($t, 'A', ['x', 'y'], [0], 4);
        $this->q($t, 'B', ['x', 'y'], [0], 4);
        $this->q($t, 'C', ['x', 'y'], [0], 4);
        $r = $this->takeExam($t, [1 => 'x', 2 => 'y']);   // +4, -1, blank
        $this->assertEquals(3.0, (float) $r->raw_score);
        $this->assertEquals(12.0, (float) $r->max_score);
    }

    public function test_negative_total_never_goes_below_zero(): void
    {
        $t = $this->publish($this->exam(['negative_percent' => 100]));
        $this->q($t, 'A', ['x', 'y'], [0], 1);
        $r = $this->takeExam($t, [1 => 'y']);
        $this->assertEquals(0.0, (float) $r->raw_score);
    }

    public function test_multi_select_needs_exact_set(): void
    {
        $t = $this->publish($this->exam());
        $this->q($t, 'M', ['a', 'b', 'c'], [0, 2], 2);
        $r = $this->takeExam($t, [1 => ['a', 'c']]);
        $this->assertEquals(2.0, (float) $r->raw_score);
    }

    /* ---- access rules ---- */

    public function test_window_attempt_limit_and_admin_bypass(): void
    {
        $svc = app(AttemptService::class);
        $future = $this->publish($this->exam(['start_at' => now()->addDay()]));
        $this->assertStringContainsString('Opens on', $svc->blockReason($this->student, $future));
        $this->assertNull($svc->blockReason($this->admin, $future));

        $closed = $this->publish($this->exam(['end_at' => now()->subHour()]));
        $this->assertSame('This exam has closed', $svc->blockReason($this->student, $closed));

        $once = $this->publish($this->exam(['max_attempts' => 1]));
        $this->q($once, 'A', ['x', 'y'], [0]);
        $this->assertNull($svc->blockReason($this->student, $once));
        $this->takeExam($once, [1 => 'x']);
        $this->assertStringContainsString('attempt', $svc->blockReason($this->student, $once));
    }

    public function test_deadline_is_capped_at_window_end(): void
    {
        $t = $this->publish($this->exam(['duration_minutes' => 120, 'end_at' => now()->addMinutes(10)]));
        $this->q($t, 'A', ['x', 'y'], [0]);
        $a = app(AttemptService::class)->start($this->student, $t, 'exam');
        $this->assertTrue($a->deadline_at->lessThanOrEqualTo(now()->addMinutes(10)->addSecond()));
    }

    public function test_course_gate_requires_valid_enrolment(): void
    {
        Schema::create('courses', function ($t) { $t->id(); $t->string('title'); });
        Schema::create('enrollments', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('course_id'); $t->bigInteger('expiry_date')->nullable(); $t->timestamps(); });
        DB::table('courses')->insert(['id' => 5, 'title' => 'IELTS Batch']);
        $t = $this->publish($this->exam(['course_id' => 5]));
        $svc = app(AttemptService::class);
        $this->assertStringContainsString('IELTS Batch', $svc->blockReason($this->student, $t));
        DB::table('enrollments')->insert(['user_id' => $this->student->id, 'course_id' => 5, 'expiry_date' => null]);
        $this->assertNull($svc->blockReason($this->student, $t));
    }

    public function test_start_route_refuses_blocked_student(): void
    {
        $t = $this->publish($this->exam(['end_at' => now()->subHour()]));
        $this->q($t, 'A', ['x', 'y'], [0]);
        $this->actingAs($this->student)->post(route('exam.start', $t->slug), ['mode' => 'exam'])->assertForbidden();
    }

    /* ---- shuffle & data ---- */

    public function test_shuffle_is_stable_per_attempt_and_renumbers_without_leaking_answers(): void
    {
        $t = $this->publish($this->exam(['shuffle_questions' => true, 'shuffle_options' => true]));
        for ($i = 1; $i <= 8; $i++) { $this->q($t, "Q$i", ['a', 'b', 'c', 'd'], [0]); }
        $a = app(AttemptService::class)->start($this->student, $t, 'exam');
        $one = $this->actingAs($this->student)->getJson(route('exam.data', $a->id))->assertOk();
        $two = $this->actingAs($this->student)->getJson(route('exam.data', $a->id))->assertOk();
        $this->assertSame($one->json(), $two->json());
        $qs = collect($one->json('sections.0.parts.0.groups'))->flatMap(fn($g) => $g['questions']);
        $this->assertSame(range(1, 8), $qs->pluck('number')->all());
        $this->assertSame(['a', 'b', 'c', 'd'], collect($qs[0]['options'])->sort()->values()->all());
        $this->assertStringNotContainsString('"answer"', $one->getContent());
    }

    /* ---- result page & admin guard ---- */

    public function test_result_shows_pass_and_hides_answers_when_configured(): void
    {
        $t = $this->publish($this->exam(['pass_percent' => 50, 'show_answers' => 'never']));
        $this->q($t, 'Hidden-answer question', ['alpha', 'beta'], [1], 1);
        $a = $this->takeExam($t, [1 => 'beta']);
        $r = $this->actingAs($this->student)->get(route('exam.result', $a->id));
        $r->assertOk()->assertSee('PASSED')->assertDontSee('Correct answer:');
    }

    public function test_admin_routes_are_admin_only(): void
    {
        $t = $this->exam();
        $this->actingAs($this->student)->post(route('admin.mcq.publish', $t->id))->assertRedirect();   // admin middleware bounces
        $this->assertSame('draft', $t->fresh()->status);
    }

    public function test_mcq_routes_ignore_non_mcq_tests(): void
    {
        $other = ExamTest::forceCreate(['exam_type_id' => DB::table('exam_types')->insertGetId(['code' => 'ielts_x', 'name' => 'IELTS X', 'active' => 1, 'created_at' => now(), 'updated_at' => now()]),
            'title' => 'IELTS', 'slug' => 'ielts-x', 'skill' => 'reading', 'duration_minutes' => 60, 'status' => 'draft']);
        $this->withoutExceptionHandling()->actingAs($this->admin);
        foreach ([fn() => $this->post(route('admin.mcq.publish', $other->id)), fn() => $this->delete(route('admin.mcq.destroy', $other->id))] as $call) {
            try { $call(); $this->fail('expected 404'); } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) { $this->assertTrue(true); }
        }
        $this->assertSame('draft', $other->fresh()->status);
    }

    public function test_admin_can_add_question_publish_and_export_results(): void
    {
        $t = $this->exam(['pass_percent' => 50]);
        $this->actingAs($this->admin)->post(route('admin.mcq.q.add', $t->id), ['prompt' => 'Sky colour?', 'options' => ['Red', 'Blue'], 'correct' => [1], 'marks' => 1])->assertRedirect();
        $this->assertCount(1, $this->svc->questions($t));
        $this->actingAs($this->admin)->post(route('admin.mcq.publish', $t->id))->assertRedirect();
        $this->assertSame('published', $t->fresh()->status);

        $this->takeExam($t->fresh(), [1 => 'Blue']);
        $csv = $this->actingAs($this->admin)->get(route('admin.mcq.results.csv', $t->id));
        $csv->assertOk();
        $body = $csv->streamedContent();
        $this->assertStringContainsString('Rank,Name,Email', $body);
        $this->assertStringContainsString('Pass', $body);
    }

    public function test_question_needs_a_correct_option(): void
    {
        $t = $this->exam();
        $this->actingAs($this->admin)->post(route('admin.mcq.q.add', $t->id), ['prompt' => 'Q', 'options' => ['a', 'b'], 'correct' => [3]])->assertRedirect();
        $this->assertCount(0, $this->svc->questions($t));
    }
}
