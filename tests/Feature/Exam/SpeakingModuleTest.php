<?php

namespace Tests\Feature\Exam;

use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamEvaluation;
use App\Models\Exam\ExamQuestion;
use App\Models\Exam\ExamTest;
use App\Models\Exam\SpeakingRecording;
use App\Models\User;
use App\Services\Exam\AttemptService;
use App\Services\Exam\Rubrics;
use Database\Seeders\ExamSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpeakingModuleTest extends TestCase
{
    private ExamTest $test;
    private User $student;
    private User $instructor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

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
        \App\Models\Exam\ExamTest::query()->update(['lock_sections' => false]);
        $this->test = ExamTest::where('skill', 'speaking')->where('title', 'like', 'Sample:%')->firstOrFail();
        $this->test->update(['status' => 'published']);

        $this->student = User::forceCreate([
            'role' => 'student', 'email' => 'sp-student@example.com', 'name' => 'SP Student',
            'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now(),
        ]);
        $this->instructor = User::forceCreate([
            'role' => 'instructor', 'email' => 'sp-trainer@example.com', 'name' => 'SP Trainer',
            'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now(),
        ]);
    }

    public function test_ielts_speaking_rubric_computes_half_band(): void
    {
        // (7.0 + 6.5 + 7.0 + 6.5) / 4 = 6.75 -> 7.0
        $band = Rubrics::compute('ielts_speaking', [
            'fluency_coherence' => 7.0,
            'lexical_resource'  => 6.5,
            'grammatical_range' => 7.0,
            'pronunciation'     => 6.5,
        ]);
        $this->assertSame(7.0, $band);
    }

    public function test_chunked_speaking_upload_playback_and_marking_flow(): void
    {
        $attempt = app(AttemptService::class)->start($this->student, $this->test, 'exam');

        // 1. /data exposes cue-card timers & chunk_url
        $dataRes = $this->actingAs($this->student)->getJson(route('exam.data', $attempt->id));
        $dataRes->assertOk();
        $sections = $dataRes->json('sections');
        $this->assertCount(3, $sections);
        $this->assertSame(60, $sections[1]['parts'][0]['groups'][0]['prep_seconds']);
        $this->assertSame(120, $sections[1]['parts'][0]['groups'][0]['talk_seconds']);

        $q1Id = $sections[0]['parts'][0]['groups'][0]['questions'][0]['id'];
        $q2Id = $sections[0]['parts'][0]['groups'][0]['questions'][1]['id'];

        // 2. Upload 2 chunks for Q1 (first chunk + final chunk)
        $c0 = UploadedFile::fake()->createWithContent('chunk0.webm', 'WEBM_PART_1_');
        $r0 = $this->actingAs($this->student)->postJson(route('exam.speaking.chunk', [$attempt->id, $q1Id]), [
            'chunk' => $c0, 'chunk_index' => 0, 'is_final' => 0, 'duration_seconds' => 3, 'mime_type' => 'audio/webm',
        ]);
        $r0->assertOk()->assertJson(['ok' => true, 'status' => 'uploading']);

        $c1 = UploadedFile::fake()->createWithContent('chunk1.webm', 'WEBM_PART_2');
        $r1 = $this->actingAs($this->student)->postJson(route('exam.speaking.chunk', [$attempt->id, $q1Id]), [
            'chunk' => $c1, 'chunk_index' => 1, 'is_final' => 1, 'duration_seconds' => 6, 'mime_type' => 'audio/webm',
        ]);
        $r1->assertOk()->assertJson(['ok' => true, 'status' => 'ready']);

        $rec = SpeakingRecording::where('attempt_id', $attempt->id)->where('question_id', $q1Id)->firstOrFail();
        $this->assertSame('ready', $rec->status);
        $this->assertSame(6, $rec->duration_seconds);
        $this->assertSame(2, $rec->chunks_received);
        $this->assertFileExists(Storage::disk('local')->path($rec->storage_path));
        $this->assertSame('WEBM_PART_1_WEBM_PART_2', file_get_contents(Storage::disk('local')->path($rec->storage_path)));

        // 3. Submit attempt: Q1 -> pending evaluation; Q2 (no recording) -> auto-marked 0
        $this->actingAs($this->student)->postJson(route('exam.submit', $attempt->id))->assertOk();

        $evalQ1 = ExamEvaluation::where('attempt_id', $attempt->id)->where('question_id', $q1Id)->firstOrFail();
        $evalQ2 = ExamEvaluation::where('attempt_id', $attempt->id)->where('question_id', $q2Id)->firstOrFail();
        $this->assertSame('pending', $evalQ1->status);
        $this->assertSame('ielts_speaking', $evalQ1->rubric);
        $this->assertSame('marked', $evalQ2->status);
        $this->assertSame('0', (string) (float) $evalQ2->band);

        // 4. Audio playback auth: owner OK, marker OK, other student 403
        $this->flushSession();
        $this->actingAs($this->student)->get(route('exam.speaking.audio', [$attempt->id, $q1Id]))->assertOk();
        // an instructor who has NOT claimed the task cannot play it; the claiming marker can
        $this->flushSession();
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->instructor)->get(route('exam.speaking.audio', [$attempt->id, $q1Id]));
            $this->fail('Expected 403 for unclaimed instructor');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $evalQ1->update(['marker_id' => $this->instructor->id]);
        $this->flushSession();
        $this->actingAs($this->instructor)->get(route('exam.speaking.audio', [$attempt->id, $q1Id]))->assertOk();

        $other = User::forceCreate([
            'role' => 'student', 'email' => 'sp-other@example.com', 'name' => 'Other',
            'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now(),
        ]);
        $this->flushSession();
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($other)->get(route('exam.speaking.audio', [$attempt->id, $q1Id]));
            $this->fail('Expected 403');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            $this->assertSame(403, $e->getStatusCode());
        } finally {
            $this->withExceptionHandling();
        }

        // 5. Marker claims, views audio player, and submits Speaking rubric scores
        $this->flushSession();
        $this->actingAs($this->instructor)->post(route('marking.claim', $evalQ1->id))->assertRedirect();
        $markPage = $this->actingAs($this->instructor)->get(route('marking.show', $evalQ1->id));
        $markPage->assertOk();
        $markPage->assertSee('<audio controls', false);
        $markPage->assertSee('Fluency and Coherence');

        $this->actingAs($this->instructor)->post(route('marking.submit', $evalQ1->id), [
            'scores' => [
                'fluency_coherence' => 7.5,
                'lexical_resource'  => 7.0,
                'grammatical_range' => 7.0,
                'pronunciation'     => 7.5,
            ],
            'feedback' => 'Clear fluency and natural pronunciation.',
        ])->assertRedirect();

        $evalQ1->refresh();
        $this->assertSame('marked', $evalQ1->status);
        $this->assertEquals(7.5, (float) $evalQ1->band);
    }
}
