<?php

namespace Tests\Feature;

use App\Services\ClassPlus\ClassPlusImporter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** ClassPlus import: counts, tree, flags, files, tests, students, idempotency, no mail. Small fixture, SQLite. */
class ClassPlusImportTest extends TestCase
{
    private string $base;
    private string $dest;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'database/migrations/2014_10_12_000000_create_users_table.php',
            'database/migrations/2026_12_17_000001_create_test_engine_tables.php',
            'database/migrations/2026_12_27_000001_add_section_lock_and_transfer_time.php',
        ] as $p) {
            Artisan::call('migrate', ['--path' => $p, '--force' => true]);
        }
        Schema::table('users', fn ($t) => $t->string('phone')->nullable());
        Schema::create('courses', function ($t) {
            $t->id(); $t->string('title')->nullable(); $t->string('slug')->nullable(); $t->text('short_description')->nullable();
            $t->unsignedBigInteger('user_id')->nullable(); $t->string('course_type')->nullable(); $t->string('status')->nullable();
            $t->string('level')->nullable(); $t->string('language')->nullable(); $t->integer('is_paid')->nullable();
            $t->double('price')->nullable(); $t->integer('discount_flag')->nullable(); $t->double('discounted_price')->nullable();
            $t->mediumText('description')->nullable(); $t->integer('expiry_period')->nullable(); $t->timestamps();
        });
        Schema::create('sections', function ($t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->unsignedBigInteger('course_id')->nullable();
            $t->string('title')->nullable(); $t->string('sort')->nullable(); $t->timestamps();
        });
        Schema::create('lessons', function ($t) {
            $t->id(); $t->string('title')->nullable(); $t->unsignedBigInteger('user_id')->nullable(); $t->unsignedBigInteger('course_id')->nullable();
            $t->unsignedBigInteger('section_id')->nullable(); $t->string('lesson_type')->nullable(); $t->string('duration')->nullable();
            $t->string('lesson_src')->nullable(); $t->text('attachment')->nullable(); $t->string('attachment_type')->nullable();
            $t->string('video_type')->nullable(); $t->integer('is_free')->nullable(); $t->integer('sort')->nullable();
            $t->mediumText('description')->nullable(); $t->integer('status')->nullable(); $t->timestamps();
        });
        Schema::create('enrollments', function ($t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->unsignedBigInteger('course_id')->nullable();
            $t->unsignedBigInteger('batch_id')->nullable(); $t->string('enrollment_type')->nullable();
            $t->string('entry_date')->nullable(); $t->integer('expiry_date')->nullable(); $t->timestamps();
        });
        Schema::create('payment_histories', function ($t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->integer('course_id')->nullable(); $t->string('payment_type')->nullable();
            $t->float('amount')->nullable(); $t->float('admin_revenue')->nullable(); $t->float('instructor_revenue')->nullable(); $t->float('tax')->nullable();
            $t->string('invoice')->nullable(); $t->integer('instructor_payment_status')->nullable(); $t->string('transaction_id')->nullable();
            $t->integer('date_added')->nullable(); $t->integer('last_modified')->nullable(); $t->timestamps();
        });
        Schema::create('batches', function ($t) {
            $t->id(); $t->string('batch')->nullable(); $t->string('slug')->nullable(); $t->string('level')->nullable(); $t->string('language')->nullable();
            $t->unsignedBigInteger('course_id')->nullable(); $t->integer('number_od_students')->nullable(); $t->date('start')->nullable(); $t->timestamp('created_at')->nullable();
        });
        Artisan::call('migrate', ['--path' => 'database/migrations/2026_12_28_000001_add_classplus_import_columns.php', '--force' => true]);

        DB::table('users')->insert([
            ['id' => 1, 'role' => 'admin', 'email' => 'admin@mns.test', 'name' => 'Admin', 'status' => 1, 'password' => 'x', 'phone' => null],
            ['id' => 2, 'role' => 'student', 'email' => 'old@mns.test', 'name' => 'Existing Student', 'status' => 1, 'password' => 'x', 'phone' => '+91 90000 00003'],
        ]);

        $this->base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cp_base_' . uniqid();
        $this->dest = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cp_dest_' . uniqid();
        mkdir($this->base, 0777, true);
        file_put_contents($this->base . DIRECTORY_SEPARATOR . 'c100_one.pdf', '%PDF-1.4 one');
        $this->hasUnicodeFile = @file_put_contents($this->base . DIRECTORY_SEPARATOR . 'c100_दस्तऐवज.pdf', '%PDF-1.4 two') !== false;
    }

    private bool $hasUnicodeFile = false;

    protected function tearDown(): void
    {
        foreach ([$this->base, $this->dest] as $d) {
            foreach (glob($d . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($d);
        }
        parent::tearDown();
    }

    private function data(): array
    {
        $tests = ['100' => 'c', '101' => 'c'];
        return [
            'courses' => [
                ['course_id' => '100', 'name' => 'IELTS Academic', 'description' => '<p>Learn IELTS</p>', 'price' => '8500', 'discount' => '0', 'final_price' => '8500',
                    'is_published' => '1', 'is_active' => '1', 'is_resold_course' => '0', 'is_lifetime' => '0', 'expiry_type' => '2', 'expiry_value' => '6'],
                ['course_id' => '101', 'name' => 'मराठी अभ्यासक्रम', 'description' => '', 'price' => '0', 'discount' => '0', 'final_price' => '0',
                    'is_published' => '0', 'is_active' => '1', 'is_resold_course' => '0', 'is_lifetime' => '1', 'expiry_type' => '0', 'expiry_value' => '0'],
                ['course_id' => '200', 'name' => 'NEET Physics (resold)', 'description' => '', 'price' => '999', 'discount' => '0', 'final_price' => '999',
                    'is_published' => '1', 'is_active' => '1', 'is_resold_course' => '1', 'is_lifetime' => '0', 'expiry_type' => '3', 'expiry_value' => '1'],
            ],
            'folders' => [
                ['folder_id' => '11', 'course_id' => '100', 'parent_folder_id' => '0', 'name' => 'Reading', 'path' => 'Reading', 'depth' => '1', 'sort_order' => '1', 'is_resold' => '0'],
                ['folder_id' => '12', 'course_id' => '100', 'parent_folder_id' => '11', 'name' => 'Passages', 'path' => 'Reading / Passages', 'depth' => '2', 'sort_order' => '1', 'is_resold' => '0'],
                ['folder_id' => '13', 'course_id' => '100', 'parent_folder_id' => '0', 'name' => 'Writing', 'path' => 'Writing', 'depth' => '1', 'sort_order' => '2', 'is_resold' => '0'],
                ['folder_id' => '14', 'course_id' => '100', 'parent_folder_id' => '0', 'name' => 'Empty folder', 'path' => 'Empty folder', 'depth' => '1', 'sort_order' => '3', 'is_resold' => '0'],
                ['folder_id' => '91', 'course_id' => '200', 'parent_folder_id' => '0', 'name' => 'Mechanics', 'path' => 'Mechanics', 'depth' => '1', 'sort_order' => '1', 'is_resold' => '1'],
            ],
            'videos' => [
                ['video_id' => 'cv_1', 'parent_type' => 'course', 'batch_id' => '', 'course_id' => '100', 'folder_id' => '12', 'sort_order' => '20', 'name' => 'Lecture 1', 'description' => 'd',
                    'is_resold' => '0', 'is_own' => '1', 'duration' => '00:10:00', 'hosting' => 'classplus_hosted', 'video_type' => 'jw-hosted', 'youtube_link' => ''],
                ['video_id' => 'cv_2', 'parent_type' => 'course', 'batch_id' => '', 'course_id' => '200', 'folder_id' => '91', 'sort_order' => '1', 'name' => 'Resold lecture',
                    'is_resold' => '1', 'is_own' => '0', 'duration' => '01:00:00', 'hosting' => 'classplus_hosted', 'video_type' => 'jw-hosted', 'youtube_link' => ''],
                ['video_id' => 'bv_900_a', 'parent_type' => 'batch', 'batch_id' => '900', 'course_id' => '', 'folder_id' => '', 'folder_path' => 'Day 1', 'sort_order' => '1', 'name' => 'Batch class',
                    'is_resold' => '0', 'is_own' => '1', 'duration' => '00:45:00', 'hosting' => 'youtube', 'video_type' => 'youtube', 'youtube_link' => 'https://youtu.be/AAAAAAAAAAA'],
            ],
            'documents' => [
                ['document_id' => 'cd_1', 'parent_type' => 'course', 'batch_id' => '', 'course_id' => '100', 'folder_id' => '11', 'sort_order' => '5', 'name' => 'Reading notes',
                    'is_resold' => '0', 'is_own' => '1', 'format' => 'pdf', 'file_path' => 'c100_one.pdf', 'status' => 'downloaded'],
                ['document_id' => 'cd_2', 'parent_type' => 'course', 'batch_id' => '', 'course_id' => '100', 'folder_id' => '11', 'sort_order' => '6', 'name' => 'दस्तऐवज',
                    'is_resold' => '0', 'is_own' => '1', 'format' => 'pdf', 'file_path' => 'c100_दस्तऐवज.pdf', 'status' => 'downloaded'],
                ['document_id' => 'cd_3', 'parent_type' => 'course', 'batch_id' => '', 'course_id' => '100', 'folder_id' => '13', 'sort_order' => '1', 'name' => 'Unclear file',
                    'is_resold' => '0', 'is_own' => '1', 'format' => 'pdf', 'file_path' => '', 'status' => 'file_name_unclear'],
                ['document_id' => 'cd_4', 'parent_type' => 'course', 'batch_id' => '', 'course_id' => '100', 'folder_id' => '13', 'sort_order' => '2', 'name' => 'Gone file',
                    'is_resold' => '0', 'is_own' => '1', 'format' => 'pdf', 'file_path' => 'does_not_exist.pdf', 'status' => 'downloaded'],
                ['document_id' => 'cd_5', 'parent_type' => 'course', 'batch_id' => '', 'course_id' => '200', 'folder_id' => '91', 'sort_order' => '1', 'name' => 'Locked resold',
                    'is_resold' => '1', 'is_own' => '0', 'format' => 'pdf', 'file_path' => '', 'status' => 'locked_resold'],
                ['document_id' => 'cd_7', 'parent_type' => 'course', 'batch_id' => '', 'course_id' => '100', 'folder_id' => '12', 'sort_order' => '1', 'name' => 'Passage pack',
                    'is_resold' => '0', 'is_own' => '1', 'format' => 'pdf', 'file_path' => 'c100_one.pdf', 'status' => 'downloaded'],
                ['document_id' => 'cd_6', 'parent_type' => 'course', 'batch_id' => '', 'course_id' => '100', 'folder_id' => '999', 'sort_order' => '1', 'name' => 'Orphan folder doc',
                    'is_resold' => '0', 'is_own' => '1', 'format' => 'pdf', 'file_path' => 'c100_one.pdf', 'status' => 'downloaded'],
            ],
            'tests' => [
                ['test_item_id' => 'ct_1', 'test_id' => 'T1', 'course_id' => '100', 'folder_id' => '11', 'sort_order' => '9', 'name' => 'Mock quiz 1', 'description' => '', 'is_resold' => '0',
                    'is_own' => '1', 'parent_type' => 'course', 'has_questions' => 'yes', 'duration_min' => '30'],
                ['test_item_id' => 'tp_T2', 'test_id' => 'T2', 'course_id' => '', 'folder_id' => '', 'sort_order' => '1', 'name' => 'Portal test', 'description' => '', 'is_resold' => '0',
                    'is_own' => '1', 'parent_type' => 'test_portal', 'has_questions' => 'yes', 'duration_min' => ''],
                ['test_item_id' => 'ct_9', 'test_id' => 'T9', 'course_id' => '200', 'folder_id' => '91', 'sort_order' => '1', 'name' => 'Resold test', 'description' => '', 'is_resold' => '1',
                    'is_own' => '0', 'parent_type' => 'course', 'has_questions' => 'no', 'duration_min' => ''],
                ['test_item_id' => 'ct_8', 'test_id' => 'T8', 'course_id' => '100', 'folder_id' => '11', 'sort_order' => '10', 'name' => 'Name-only own test', 'description' => '', 'is_resold' => '0',
                    'is_own' => '1', 'parent_type' => 'course', 'has_questions' => 'no', 'duration_min' => ''],
            ],
            'questions' => [
                $this->q('q1', 'T1', 'S1', 'Section A', 1, 'multiple_choice', 'Capital of India?', 'Because it is Delhi'),
                $this->q('q2', 'T1', 'S1', 'Section A', 2, 'true_false', 'Sun is a star'),
                $this->q('q3', 'T1', 'S1', 'Section A', 3, 'fill_ups', 'Water is ____'),
                $this->q('q4', 'T1', 'S1', 'Section A', 4, 'integer', 'How many days in a week?'),
                $this->q('q5', 'T1', 'S2', 'Section B', 5, 'comprehension', 'Read the passage', '', '<p>Passage text</p><script>alert(1)</script>'),
                $this->q('q6', 'T1', 'S2', 'Section B', 6, 'multiple_choice', 'Look', '', '', '<p onclick="x()">What <img src="https://x/y.png" onerror="alert(1)"></p>'),
                $this->q('q7', 'T2', 'S3', 'Only', 1, 'multiple_choice', 'No right option'),
            ],
            'options' => [
                $this->o('o1', 'q1', 'A', 1, 'Mumbai', 0), $this->o('o2', 'q1', 'B', 2, 'Delhi', 1), $this->o('o3', 'q1', 'C', 3, 'Pune', 0),
                $this->o('o4', 'q2', 'A', 1, 'True', 1), $this->o('o5', 'q2', 'B', 2, 'False', 0),
                $this->o('o6', 'q3', 'A', 1, 'wet', 1),
                $this->o('o7', 'q4', 'A', 1, '7', 1),
                $this->o('o8', 'q6', 'A', 1, 'One', 0), $this->o('o9', 'q6', 'B', 2, 'Two', 1),
                $this->o('o10', 'q7', 'A', 1, 'x', 0), $this->o('o11', 'q7', 'B', 2, 'y', 0),
            ],
            'results' => [
                ['result_id' => 'r1', 'test_id' => 'T1', 'student_id' => '1', 'student_name' => 'राहुल पाटील', 'marks_scored' => '3', 'max_marks' => '4', 'rank' => '1', 'grade' => 'A', 'accuracy' => '75', 'time_taken_sec' => '600'],
                ['result_id' => 'r2', 'test_id' => 'T1', 'student_id' => '777', 'student_name' => 'Ghost', 'marks_scored' => '1', 'max_marks' => '4', 'rank' => '2', 'grade' => 'C', 'accuracy' => '25', 'time_taken_sec' => '300'],
            ],
            'students' => [
                ['student_id' => '1', 'user_id' => '11', 'name' => 'राहुल पाटील', 'email' => '', 'country_code' => '91', 'mobile' => '919876543210'],
                ['student_id' => '2', 'user_id' => '12', 'name' => 'Priya', 'email' => 'Priya@Example.com', 'country_code' => '91', 'mobile' => '919000000002'],
                ['student_id' => '3', 'user_id' => '13', 'name' => 'Matches by phone', 'email' => '', 'country_code' => '91', 'mobile' => '919000000003'],
                ['student_id' => '4', 'user_id' => '14', 'name' => 'Admin email clash', 'email' => 'admin@mns.test', 'country_code' => '91', 'mobile' => '919000000004'],
                ['student_id' => '', 'user_id' => '15', 'name' => 'No student id A', 'email' => '', 'country_code' => '91', 'mobile' => '919000000005'],
                ['student_id' => '', 'user_id' => '16', 'name' => 'No student id B', 'email' => '', 'country_code' => '91', 'mobile' => '919000000006'],
            ],
            'batches' => [
                ['batch_id' => '900', 'batch_code' => 'abc900', 'name' => 'OET Batch 1', 'course_id' => '', 'created_at' => '2026-08-01T00:00:00.000Z', 'is_archived' => '0', 'student_count' => '1'],
                ['batch_id' => '901', 'batch_code' => 'abc901', 'name' => 'IELTS linked batch', 'course_id' => '100', 'created_at' => '2026-09-01T00:00:00.000Z', 'is_archived' => '0', 'student_count' => '1'],
            ],
            'enrolments' => [
                ['enrolment_id' => 'be_900_11', 'student_id' => '1', 'user_id' => '11', 'batch_id' => '900', 'batch_code' => 'abc900', 'course_id' => '', 'status' => 'active'],
                ['enrolment_id' => 'be_901_12', 'student_id' => '2', 'user_id' => '12', 'batch_id' => '901', 'batch_code' => 'abc901', 'course_id' => '100', 'status' => 'active'],
            ],
            'course_enrolments' => [
                ['course_enrolment_id' => 'ce_100_11', 'student_id' => '1', 'user_id' => '11', 'course_id' => '100', 'buy_date' => '2026-01-18', 'expiry_date' => '2026-07-18',
                    'is_active' => '0', 'is_expired' => '1', 'is_access_revoked' => '0', 'amount_paid' => '5000', 'order_id' => '4001', 'receipt_url' => 'https://r/1.pdf'],
                ['course_enrolment_id' => 'ce_100_12', 'student_id' => '2', 'user_id' => '12', 'course_id' => '100', 'buy_date' => '2026-02-01', 'expiry_date' => '2056-02-01',
                    'is_active' => '1', 'is_expired' => '0', 'is_access_revoked' => '0', 'amount_paid' => '0', 'order_id' => '', 'receipt_url' => ''],
                ['course_enrolment_id' => 'ce_200_11', 'student_id' => '1', 'user_id' => '11', 'course_id' => '200', 'buy_date' => '2026-02-01', 'expiry_date' => '2027-02-01',
                    'is_active' => '1', 'is_expired' => '0', 'is_access_revoked' => '0', 'amount_paid' => '100', 'order_id' => '4002', 'receipt_url' => ''],
            ],
        ];
    }

    private function q($id, $test, $sec, $secName, $no, $type, $text, $solution = '', $paragraph = '', $html = ''): array
    {
        return ['question_id' => $id, 'test_id' => $test, 'section_id' => $sec, 'section_name' => $secName, 'question_no' => (string) $no, 'order_in_section' => (string) $no,
            'type' => $type, 'question_text' => $text, 'question_html' => $html, 'paragraph' => $paragraph, 'positive_marks' => '2', 'solution_text' => $solution, 'solution_html' => ''];
    }

    private function o($id, $q, $label, $order, $text, $correct): array
    {
        return ['option_id' => $id, 'question_id' => $q, 'test_id' => 'x', 'label' => $label, 'order' => (string) $order, 'text' => $text, 'html' => '', 'is_correct' => (string) $correct];
    }

    private function run_import(bool $dry = false): ClassPlusImporter
    {
        $imp = new ClassPlusImporter($this->base, $dry, $this->data());
        $imp->attachmentDir = $this->dest;
        $imp->run();
        return $imp;
    }

    private function counts(): array
    {
        $o = [];
        foreach (['users', 'courses', 'sections', 'lessons', 'enrollments', 'payment_histories', 'batches', 'exam_tests', 'exam_sections', 'exam_parts', 'exam_groups', 'exam_questions', 'exam_attempts'] as $t) {
            $o[$t] = DB::table($t)->count();
        }
        return $o;
    }

    // ------------------------------------------------------------------ tests

    public function test_resold_courses_and_their_content_are_not_imported(): void
    {
        $imp = $this->run_import();
        $this->assertSame(2, DB::table('courses')->whereIn('classplus_id', ['c_100', 'c_101'])->count());
        $this->assertSame(2, DB::table('courses')->where('classplus_id', 'like', 'c_%')->count()); // 100 and 101 only; no container courses here
        $this->assertNull(DB::table('courses')->where('classplus_id', 'c_200')->first());
        $this->assertSame(0, DB::table('lessons')->whereIn('classplus_id', ['cv_2', 'cd_5', 'ct_9'])->count());
        $this->assertSame(0, DB::table('sections')->where('classplus_id', 'like', 'f:200:%')->count());
        $this->assertSame(0, DB::table('enrollments')->where('classplus_id', 'ce_200_11')->count());
        $this->assertSame(1, $imp->report['courses']['skipped']);
        $this->assertSame(0, DB::table('exam_tests')->where('classplus_id', 't_T9')->count());
    }

    public function test_folder_tree_becomes_ordered_sections_with_path_titles(): void
    {
        $this->run_import();
        $titles = DB::table('sections')->where('classplus_id', 'like', 'f:100:%')->orderBy('sort')->pluck('title', 'classplus_id')->all();
        $this->assertSame('Reading', $titles['f:100:11']);
        $this->assertSame('Reading › Passages', $titles['f:100:12']);
        $this->assertSame('Writing', $titles['f:100:13']);
        $this->assertSame('Unsorted (missing folder)', $titles['f:100:missing']);
        $this->assertArrayNotHasKey('f:100:14', $titles, 'empty folders get no section');
        $order = array_keys($titles);
        $this->assertSame(['f:100:11', 'f:100:12', 'f:100:13', 'f:100:missing'], $order);
        $this->assertSame('Reading / Passages', DB::table('sections')->where('classplus_id', 'f:100:12')->value('classplus_path'));
    }

    public function test_only_youtube_videos_are_imported(): void
    {
        $imp = $this->run_import();
        // ClassPlus-hosted videos (no link) are not imported at all, and leave no empty sections behind
        $this->assertSame(0, DB::table('lessons')->where('classplus_id', 'cv_1')->count());
        $this->assertSame(0, DB::table('lessons')->where('classplus_source_status', 'pending_reupload')->count());
        $this->assertSame(1, $imp->facts['hosted_not_imported']);
        $this->assertArrayHasKey('hosted by ClassPlus, no YouTube link (not imported, by decision)', $imp->report['videos']['reasons']);

        $yt = DB::table('lessons')->where('classplus_id', 'bv_900_a')->first();
        $this->assertSame(1, (int) $yt->status);
        $this->assertSame('video-url', $yt->lesson_type);
        $this->assertSame('youtube', $yt->video_type);
        $this->assertSame('https://youtu.be/AAAAAAAAAAA', $yt->lesson_src);
        $this->assertSame('00:45:00', $yt->duration);
        $this->assertSame(1, $imp->facts['youtube_playable']);
    }

    public function test_documents_copied_flagged_and_missing_handled(): void
    {
        $imp = $this->run_import();
        $d1 = DB::table('lessons')->where('classplus_id', 'cd_1')->first();
        $this->assertSame('document_type', $d1->lesson_type);
        $this->assertSame(1, (int) $d1->status);
        $this->assertFileExists($this->dest . DIRECTORY_SEPARATOR . $d1->attachment);
        $this->assertSame('%PDF-1.4 one', file_get_contents($this->dest . DIRECTORY_SEPARATOR . $d1->attachment));

        if ($this->hasUnicodeFile) {
            $d2 = DB::table('lessons')->where('classplus_id', 'cd_2')->first();
            $this->assertSame('दस्तऐवज', $d2->title);
            $this->assertSame(1, (int) $d2->status, 'a file with a Marathi name is copied');
        }
        foreach (['cd_3' => 'file_not_available', 'cd_4' => 'file_missing'] as $id => $why) {
            $row = DB::table('lessons')->where('classplus_id', $id)->first();
            $this->assertSame($why, $row->classplus_source_status);
            $this->assertSame(0, (int) $row->status);
            $this->assertNull($row->attachment);
        }
        $this->assertCount(2, $imp->facts['documents_missing']);
        $this->assertNotNull(DB::table('lessons')->where('classplus_id', 'cd_6')->value('section_id'), 'doc in an unknown folder goes to the Unsorted section');
    }

    public function test_tests_questions_and_options_are_mapped_into_the_exam_engine(): void
    {
        $imp = $this->run_import();
        $test = DB::table('exam_tests')->where('classplus_id', 't_T1')->first();
        $this->assertSame('draft', $test->status);
        $this->assertSame(30, (int) $test->duration_minutes);
        $this->assertSame((int) DB::table('exam_types')->where('code', 'classplus')->value('id'), (int) $test->exam_type_id);
        $this->assertSame(2, DB::table('exam_sections')->where('test_id', $test->id)->count());

        $mc = DB::table('exam_questions')->where('classplus_id', 'q1')->first();
        $this->assertSame(['Mumbai', 'Delhi', 'Pune'], json_decode($mc->options, true));
        $this->assertSame(['Delhi'], json_decode($mc->answer, true));
        $this->assertSame('Because it is Delhi', $mc->explanation);
        $this->assertEquals(2.0, (float) $mc->marks);
        $this->assertSame('mcq_single', DB::table('exam_groups')->where('id', $mc->group_id)->value('qtype'));
        $this->assertSame('completion', DB::table('exam_groups')->where('id', DB::table('exam_questions')->where('classplus_id', 'q3')->value('group_id'))->value('qtype'));
        $this->assertSame('short_answer', DB::table('exam_groups')->where('id', DB::table('exam_questions')->where('classplus_id', 'q4')->value('group_id'))->value('qtype'));
        $this->assertSame(['Sun is a star'], [DB::table('exam_questions')->where('classplus_id', 'q2')->value('prompt')]);

        // comprehension heading is not a question, its paragraph is the part passage (scripts stripped)
        $this->assertNull(DB::table('exam_questions')->where('classplus_id', 'q5')->first());
        $passage = DB::table('exam_parts')->join('exam_sections', 'exam_sections.id', '=', 'exam_parts.section_id')
            ->where('exam_sections.test_id', $test->id)->where('exam_sections.title', 'Section B')->value('exam_parts.passage');
        $this->assertStringContainsString('Passage text', $passage);
        $this->assertStringNotContainsString('<script', $passage);

        // dangerous html is cleaned, the image stays
        $html = DB::table('exam_questions')->where('classplus_id', 'q6')->value('prompt');
        $this->assertStringContainsString('<img', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('onclick', $html);

        // a question with no correct option is skipped and counted
        $this->assertNull(DB::table('exam_questions')->where('classplus_id', 'q7')->first());
        $this->assertArrayHasKey('no correct option marked', $imp->report['questions']['reasons']);

        // test items in the course tree: a linking lesson for own tests with questions only
        $this->assertSame(1, DB::table('lessons')->where('classplus_id', 'ct_1')->count());
        $this->assertSame(0, DB::table('lessons')->where('classplus_id', 'ct_8')->count());
        $this->assertStringContainsString('/exams/test/', DB::table('lessons')->where('classplus_id', 'ct_1')->value('attachment'));
        $this->assertSame(0, (int) DB::table('lessons')->where('classplus_id', 'ct_1')->value('status'));
    }

    public function test_students_matched_created_and_unicode_names_kept(): void
    {
        $imp = $this->run_import();
        $s1 = DB::table('users')->where('classplus_id', 's_1')->first();
        $this->assertSame('राहुल पाटील', $s1->name);
        $this->assertSame('student', $s1->role);
        $this->assertSame('+919876543210', $s1->phone);
        $this->assertSame('cp1@students.invalid', $s1->email);
        $this->assertSame(1, (int) $s1->classplus_placeholder_email);
        $this->assertNotSame('', $s1->password);
        $this->assertFalse(\Hash::check('', $s1->password));

        $s2 = DB::table('users')->where('classplus_id', 's_2')->first();
        $this->assertSame('priya@example.com', $s2->email);
        $this->assertSame(0, (int) $s2->classplus_placeholder_email);

        // phone 9000000003 already belongs to an existing student: linked, not duplicated, nothing overwritten
        $this->assertSame(2, (int) DB::table('users')->where('classplus_id', 's_3')->value('id'));
        $this->assertSame('Existing Student', DB::table('users')->where('id', 2)->value('name'));
        $this->assertSame('old@mns.test', DB::table('users')->where('id', 2)->value('email'));

        // email belongs to an admin: never link to the admin; a new student gets a placeholder email
        $s4 = DB::table('users')->where('classplus_id', 's_4')->first();
        $this->assertNotSame(1, (int) $s4->id);
        $this->assertSame('cp4@students.invalid', $s4->email);
        $this->assertNull(DB::table('users')->where('id', 1)->value('classplus_id'));

        $this->assertSame(1, $imp->facts['students_matched']);
        $this->assertSame(5, $imp->facts['students_created'], 'students without a student_id are separate accounts');
        $this->assertSame(4, $imp->facts['students_placeholder_email']);
        $this->assertSame(['No student id A', 'No student id B'], DB::table('users')->whereIn('classplus_id', ['s_u15', 's_u16'])->orderBy('id')->pluck('name')->all());
    }

    public function test_batches_enrolments_payments_and_results(): void
    {
        $this->run_import();
        // batch 900 gets a container course, batch 901 uses the linked own course
        $container = DB::table('courses')->where('classplus_id', 'b_900')->first();
        $this->assertSame('[Batch] OET Batch 1', $container->title);
        $this->assertSame('pending', $container->status);
        $this->assertSame((int) DB::table('courses')->where('classplus_id', 'c_100')->value('id'), (int) DB::table('batches')->where('classplus_id', 'b_901')->value('course_id'));
        $this->assertSame((int) $container->id, (int) DB::table('batches')->where('classplus_id', 'b_900')->value('course_id'));
        // batch videos live in the container course
        $this->assertSame((int) $container->id, (int) DB::table('lessons')->where('classplus_id', 'bv_900_a')->value('course_id'));
        $this->assertSame('Day 1', DB::table('sections')->where('course_id', $container->id)->value('title'));

        $this->assertSame(1, DB::table('enrollments')->where('classplus_id', 'be_900_11')->count());
        $this->assertSame((int) DB::table('batches')->where('classplus_id', 'b_900')->value('id'), (int) DB::table('enrollments')->where('classplus_id', 'be_900_11')->value('batch_id'));

        $paid = DB::table('enrollments')->where('classplus_id', 'ce_100_11')->first();
        $this->assertSame('paid', $paid->enrollment_type);
        $this->assertSame('expired', $paid->classplus_status);
        $this->assertSame(strtotime('2026-07-18 23:59:59'), (int) $paid->expiry_date);
        $life = DB::table('enrollments')->where('classplus_id', 'ce_100_12')->first();
        $this->assertNull($life->expiry_date, 'a ~30 year expiry means lifetime access');
        $this->assertSame('free', $life->enrollment_type);

        $pay = DB::table('payment_histories')->where('classplus_id', 'ce_100_11')->first();
        $this->assertEquals(5000.0, (float) $pay->amount);
        $this->assertSame('4001', $pay->transaction_id);
        $this->assertSame('classplus', $pay->payment_type);
        $this->assertSame(1, DB::table('payment_histories')->count(), 'free enrolment and resold enrolment create no payment');

        // 6 months in the course -> expiry_period months
        $this->assertSame(6, (int) DB::table('courses')->where('classplus_id', 'c_100')->value('expiry_period'));
        $this->assertNull(DB::table('courses')->where('classplus_id', 'c_101')->value('expiry_period'));

        $att = DB::table('exam_attempts')->get();
        $this->assertCount(1, $att, 'a result for a student who is not in the export is skipped');
        $this->assertSame('submitted', $att[0]->status);
        $this->assertEquals(3.0, (float) $att[0]->raw_score);
        $this->assertSame('A', json_decode($att[0]->result, true)['grade']);
    }

    public function test_course_fields_and_unicode_course_name(): void
    {
        $this->run_import();
        $c = DB::table('courses')->where('classplus_id', 'c_100')->first();
        $this->assertSame('active', $c->status);
        $this->assertEquals(8500.0, (float) $c->price);
        $this->assertSame(1, (int) $c->is_paid);
        $this->assertSame('ielts-academic-100', $c->slug);
        $m = DB::table('courses')->where('classplus_id', 'c_101')->first();
        $this->assertSame('मराठी अभ्यासक्रम', $m->title);
        $this->assertSame('pending', $m->status);
        $this->assertStringEndsWith('-101', $m->slug, 'a non-English name still gets a readable unique slug');
        $this->assertSame(0, (int) $m->is_paid);
    }

    public function test_running_twice_gives_the_same_counts(): void
    {
        $this->run_import();
        $first = $this->counts();
        $files = glob($this->dest . DIRECTORY_SEPARATOR . '*');
        $imp = $this->run_import();
        $this->assertSame($first, $this->counts());
        $this->assertSame($files, glob($this->dest . DIRECTORY_SEPARATOR . '*'));
        $this->assertSame(0, $imp->report['courses']['created']);
        $this->assertSame(0, $imp->report['videos']['created']);
        $this->assertSame(0, $imp->report['documents']['created']);
        $this->assertSame(0, $imp->report['students']['created']);
    }

    public function test_dry_run_saves_nothing(): void
    {
        $before = $this->counts();
        $imp = $this->run_import(true);
        $this->assertSame($before, $this->counts());
        $this->assertSame(2, $imp->report['courses']['created'], 'the dry run still reports what would be created');
        $this->assertFalse(is_dir($this->dest) && count(glob($this->dest . '/*')) > 0, 'no files copied in a dry run');
    }

    public function test_import_sends_no_mail_or_notifications(): void
    {
        Mail::fake();
        Notification::fake();
        $this->run_import();
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
        Notification::assertNothingSent();
    }

    public function test_only_option_runs_one_table_and_rejects_unknown(): void
    {
        $imp = new ClassPlusImporter($this->base, false, $this->data());
        $imp->run('courses');
        $this->assertSame(0, DB::table('lessons')->count());
        $this->assertGreaterThan(0, DB::table('courses')->count());
        $this->expectException(\InvalidArgumentException::class);
        $imp->run('nonsense');
    }

    public function test_command_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';
        $code = Artisan::call('classplus:import', ['path' => $this->base, '--dry-run' => true]);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('Refusing to run', Artisan::output());
    }
}
