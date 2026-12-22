<?php

namespace Tests\Feature\Exam;

use App\Models\Exam\ExamAttempt;
use App\Models\User;
use App\Services\Exam\AttemptService;
use App\Services\Exam\TestImporter;
use Database\Seeders\ExamSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** One-way section locking + Listening transfer time. */
class SectionLockTest extends TestCase
{
    private User $user;
    private AttemptService $svc;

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
        ] as $p) {
            Artisan::call('migrate', ['--path' => $p, '--force' => true]);
        }
        Schema::create('settings', function ($t) { $t->id(); $t->string('type'); $t->text('description')->nullable(); $t->timestamps(); });
        Schema::create('languages', function ($t) { $t->id(); $t->string('name'); });
        Schema::create('language_phrases', function ($t) { $t->id(); $t->unsignedBigInteger('language_id'); $t->text('phrase'); $t->text('translated'); });
        DB::table('languages')->insert(['name' => 'english']);
        DB::table('settings')->insert(['type' => 'language', 'description' => 'english']);
        (new ExamSeeder())->run();
        $this->user = User::forceCreate(['role' => 'student', 'email' => 'l@example.com', 'name' => 'L', 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
        $this->svc = app(AttemptService::class);
    }

    private function two(string $exam, string $skill, array $extra = [])
    {
        $sec = fn($n) => ['title' => "Part $n", 'parts' => [['title' => "P$n", 'passage' => "<p>secret passage $n</p>", 'groups' => [[
            'qtype' => 'short_answer', 'questions' => [['prompt' => "Q$n", 'answer' => ["a$n"]]],
        ]]]]];
        $t = app(TestImporter::class)->import(array_merge(['exam' => $exam, 'skill' => $skill, 'title' => "T $exam $skill " . uniqid(), 'duration_minutes' => 10, 'sections' => [$sec(1), $sec(2)]], $extra));
        $t->update(['status' => 'published']);
        return \App\Models\Exam\ExamTest::find($t->id);
    }

    private function qids($t): array
    {
        return DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')->join('exam_parts as p', 'p.id', '=', 'g.part_id')
            ->join('exam_sections as s', 's.id', '=', 'p.section_id')->where('s.test_id', $t->id)->orderBy('s.position')->pluck('q.id')->all();
    }

    public function test_defaults_ielts_and_oet_locked_ielts_listening_has_transfer(): void
    {
        $l = $this->two('ielts_academic', 'listening');
        $this->assertTrue((bool) $l->lock_sections);
        $this->assertSame(10, (int) $l->transfer_minutes);
        $r = $this->two('ielts_academic', 'reading');
        $this->assertTrue((bool) $r->lock_sections);
        $this->assertSame(0, (int) $r->transfer_minutes);
        $o = $this->two('oet', 'listening');
        $this->assertTrue((bool) $o->lock_sections);
        $this->assertSame(0, (int) $o->transfer_minutes);
        $off = $this->two('ielts_academic', 'reading', ['lock_sections' => false, 'transfer_minutes' => 2]);
        $this->assertFalse((bool) $off->lock_sections);
        $this->assertSame(2, (int) $off->transfer_minutes);
    }

    public function test_deadline_includes_transfer_and_practice_is_never_locked(): void
    {
        $t = $this->two('ielts_academic', 'listening');
        $a = $this->svc->start($this->user, $t, 'exam');
        $this->assertTrue((bool) $a->lock_sections);
        $this->assertSame(600, (int) $a->transfer_seconds);
        $this->assertEqualsWithDelta(20 * 60, now()->diffInSeconds($a->deadline_at, false), 3);
        $a->update(['status' => 'submitted']);
        $p = $this->svc->start($this->user, $t, 'practice');
        $this->assertFalse((bool) $p->lock_sections);
        $this->assertSame(0, (int) $p->transfer_seconds);
        $this->assertNull($p->deadline_at);
    }

    public function test_only_current_section_accepts_answers_and_advance_is_one_way(): void
    {
        $t = $this->two('oet', 'reading');
        [$q1, $q2] = $this->qids($t);
        $a = $this->svc->start($this->user, $t, 'exam');

        $this->svc->saveAnswers($a, [$q1 => ['a' => 'a1'], $q2 => ['a' => 'cheat']]);
        $this->assertSame(['a1'], DB::table('exam_answers')->pluck('answer')->map(fn($x) => json_decode($x, true))->all());

        $this->assertSame(0, $this->svc->advance($a, 5));             // wrong "from": no-op
        $this->assertSame(1, $this->svc->advance($a, 0, [$q1 => ['a' => 'a1-final']]));   // saves, then moves
        $this->assertSame(1, $this->svc->advance($a->fresh(), 0));    // replay of the same request: no double move
        $this->assertSame(1, $this->svc->advance($a->fresh(), 1));    // already last section: stays

        $a->refresh();
        $this->svc->saveAnswers($a, [$q1 => ['a' => 'tampered'], $q2 => ['a' => 'a2']]);
        $saved = DB::table('exam_answers')->pluck('answer', 'question_id')->map(fn($x) => json_decode($x, true))->all();
        $this->assertSame('a1-final', $saved[$q1]);   // locked section untouched
        $this->assertSame('a2', $saved[$q2]);
    }

    public function test_data_hides_locked_sections_and_advance_route_works(): void
    {
        $t = $this->two('ielts_academic', 'reading');
        $a = $this->svc->start($this->user, $t, 'exam');

        $j = $this->actingAs($this->user)->getJson(route('exam.data', $a->id))->assertOk()->json();
        $this->assertTrue($j['lock']);
        $this->assertSame(0, $j['current']);
        $this->assertNotEmpty($j['sections'][0]['parts']);
        $this->assertSame([], $j['sections'][1]['parts']);
        $this->assertStringNotContainsString('secret passage 2', json_encode($j));

        $this->actingAs($this->user)->postJson(route('exam.advance', $a->id), ['from' => 0])->assertOk()->assertJson(['current' => 1]);
        $j = $this->actingAs($this->user)->getJson(route('exam.data', $a->id))->json();
        $this->assertSame([], $j['sections'][0]['parts']);
        $this->assertStringNotContainsString('secret passage 1', json_encode($j));
        $this->assertStringContainsString('secret passage 2', json_encode($j));

    }

    public function test_other_users_cannot_advance_someones_attempt(): void
    {
        $t = $this->two('ielts_academic', 'reading');
        $a = $this->svc->start($this->user, $t, 'exam');
        $other = User::forceCreate(['role' => 'student', 'email' => 'o@example.com', 'name' => 'O', 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
        $this->actingAs($other)->postJson(route('exam.advance', $a->id), ['from' => 0])->assertNotFound();
        $this->assertSame(0, (int) $a->fresh()->current_section);
    }

    public function test_transfer_phase_detection(): void
    {
        $t = $this->two('ielts_academic', 'listening');
        $a = $this->svc->start($this->user, $t, 'exam');
        $this->assertFalse($this->svc->inTransfer($a));
        $a->update(['deadline_at' => now()->addMinutes(9)]);        // 9 min left <= 10 min transfer
        $this->assertTrue($this->svc->inTransfer($a->fresh()));
        $b = $this->two('oet', 'listening');
        $ab = $this->svc->start($this->user, $b, 'exam');
        $ab->update(['deadline_at' => now()->addSeconds(5)]);
        $this->assertFalse($this->svc->inTransfer($ab->fresh()));   // OET: no transfer time
    }
}
