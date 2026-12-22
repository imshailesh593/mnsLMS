<?php

namespace Tests\Feature\Exam;

use App\Models\Exam\ExamEvaluation;
use App\Models\Exam\SpeakingRecording;
use App\Models\User;
use App\Services\Exam\AttemptService;
use App\Services\Exam\Rubrics;
use App\Services\Exam\Scorer;
use App\Services\Exam\TestImporter;
use Database\Seeders\ExamSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class M4PteAndFullTest extends TestCase
{
    private User $student;
    private User $trainer;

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
        \App\Models\Exam\ExamTest::query()->update(['lock_sections' => false]);   // these tests submit every section at once; locking is covered in SectionLockTest

        $this->student = User::forceCreate([
            'role' => 'student', 'email' => 'm4-s@example.com', 'name' => 'M4 Student',
            'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now(),
        ]);
        $this->trainer = User::forceCreate([
            'role' => 'instructor', 'email' => 'm4-t@example.com', 'name' => 'M4 Trainer',
            'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now(),
        ]);
    }

    public function test_pte_item_types_and_oet_rubrics_score_correctly(): void
    {
        // pte_reorder: 3 adjacent pairs (B->D, D->A, A->C). Student gets B->D and A->C (2/3 of 3 marks = 2.0)
        $reorder = Scorer::score('pte_reorder', ['B', 'D', 'A', 'C'], ['B', 'D', 'C', 'A'], 3.0);
        // Pairs in ['B','D','C','A']: B->D (match), D->C (no), C->A (no) => 1/3 * 3 = 1.0
        $this->assertSame([1.0, false], $reorder);
        $this->assertSame([3.0, true], Scorer::score('pte_reorder', ['B', 'D', 'A', 'C'], ['B', 'D', 'A', 'C'], 3.0));

        // pte_fill_blanks_drag: 2/3 blanks correct on 3 marks = 2.0
        $this->assertSame([2.0, false], Scorer::score('pte_fill_blanks_drag', ['alpha', 'beta', 'gamma'], ['alpha', 'wrong', 'gamma'], 3.0));

        // pte_write_from_dictation: 4 of 5 words matched on 5 marks = 4.0
        $this->assertSame([4.0, false], Scorer::score('pte_write_from_dictation', 'The library closes at five', 'The library opens at five', 5.0));

        // pte_highlight_incorrect: 2 right, 1 wrong => net 1/2 * 2 = 1.0
        $this->assertSame([1.0, false], Scorer::score('pte_highlight_incorrect', ['w2', 'w5'], ['w2', 'w3', 'w5'], 2.0));

        // OET Speaking & PTE rubrics
        $this->assertSame(300.0, Rubrics::compute('oet_speaking', [
            'intelligibility' => 3, 'fluency' => 4, 'appropriateness' => 4, 'grammar_expr' => 3, 'clinical_comm' => 4,
        ]));
        $this->assertSame(90.0, Rubrics::compute('pte_speaking', ['content' => 5, 'pronunciation' => 5, 'oral_fluency' => 5]));
    }

    public function test_full_multi_skill_ielts_test_computes_skill_bands_and_overall(): void
    {
        $test = app(TestImporter::class)->import([
            'exam' => 'ielts_academic',
            'skill' => 'full',
            'title' => 'IELTS Full Multi-Skill Test',
            'duration_minutes' => 160,
            'is_free' => true,
            'sections' => [
                [
                    'title' => 'Listening', 'skill' => 'listening',
                    'parts' => [['groups' => [['qtype' => 'mcq_single', 'questions' => [
                        ['prompt' => 'L1', 'options' => ['A', 'B'], 'answer' => 'A', 'marks' => 35],
                    ]]]]],
                ],
                [
                    'title' => 'Reading', 'skill' => 'reading',
                    'parts' => [['groups' => [['qtype' => 'tfng', 'questions' => [
                        ['prompt' => 'R1', 'answer' => 'true', 'marks' => 33],
                    ]]]]],
                ],
                [
                    'title' => 'Writing', 'skill' => 'writing',
                    'parts' => [['groups' => [['qtype' => 'essay', 'config' => ['rubric' => 'ielts_writing', 'min_words' => 10], 'questions' => [
                        ['prompt' => 'W1'],
                    ]]]]],
                ],
                [
                    'title' => 'Speaking', 'skill' => 'speaking',
                    'parts' => [['groups' => [['qtype' => 'speaking_prompt', 'config' => ['rubric' => 'ielts_speaking'], 'questions' => [
                        ['prompt' => 'S1'],
                    ]]]]],
                ],
            ],
        ]);
        $test->update(['status' => 'published']);
        $test->refresh();

        $svc = app(AttemptService::class);
        $test->update(['lock_sections' => false]);   // submits every section at once; locking is covered in SectionLockTest
        $test = \App\Models\Exam\ExamTest::find($test->id);
        $a = $svc->start($this->student, $test, 'exam');

        $qids = DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->join('exam_parts as p', 'p.id', '=', 'g.part_id')->join('exam_sections as s', 's.id', '=', 'p.section_id')
            ->where('s.test_id', $test->id)->orderBy('q.number')->pluck('q.id')->all();

        $essay = implode(' ', array_fill(0, 20, 'word'));
        $svc->saveAnswers($a, [
            $qids[0] => ['a' => 'A', 'f' => false, 't' => 10],
            $qids[1] => ['a' => 'true', 'f' => false, 't' => 10],
            $qids[2] => ['a' => $essay, 'f' => false, 't' => 10],
        ]);
        SpeakingRecording::create([
            'attempt_id' => $a->id, 'question_id' => $qids[3], 'user_id' => $this->student->id,
            'storage_path' => 'exam/speaking/dummy.webm', 'status' => 'ready', 'duration_seconds' => 30, 'size_bytes' => 100,
        ]);

        $a = $svc->finalize($a);
        // Listening 35 -> 8.0, Reading 33 -> 7.5; Writing & Speaking still pending so overall band is null
        $this->assertEquals(8.0, $a->result['skill_bands']['listening']);
        $this->assertEquals(7.5, $a->result['skill_bands']['reading']);
        $this->assertNull($a->band);

        // Trainer marks Writing (6.5) and Speaking (7.0)
        $evalW = ExamEvaluation::where('attempt_id', $a->id)->where('question_id', $qids[2])->firstOrFail();
        $evalS = ExamEvaluation::where('attempt_id', $a->id)->where('question_id', $qids[3])->firstOrFail();

        $this->flushSession();
        $this->actingAs($this->trainer)->post(route('marking.claim', $evalW->id));
        $this->actingAs($this->trainer)->post(route('marking.submit', $evalW->id), [
            'scores' => ['task_response' => 6.5, 'coherence_cohesion' => 6.5, 'lexical_resource' => 6.5, 'grammatical_range' => 6.5],
        ]);
        $this->actingAs($this->trainer)->post(route('marking.claim', $evalS->id));
        $this->actingAs($this->trainer)->post(route('marking.submit', $evalS->id), [
            'scores' => ['fluency_coherence' => 7.0, 'lexical_resource' => 7.0, 'grammatical_range' => 7.0, 'pronunciation' => 7.0],
        ]);

        $a->refresh();
        // (8.0 + 7.5 + 6.5 + 7.0) / 4 = 7.25 -> 7.5 (IELTS rounding)
        $this->assertEquals(6.5, $a->result['skill_bands']['writing']);
        $this->assertEquals(7.0, $a->result['skill_bands']['speaking']);
        $this->assertEquals(7.5, (float) $a->band);
    }
}
