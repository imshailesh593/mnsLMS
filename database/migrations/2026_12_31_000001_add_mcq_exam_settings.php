<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Settings for admin-built MCQ exams. All additive + nullable/defaulted so existing tests are untouched. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('exam_tests')) {
            Schema::table('exam_tests', function (Blueprint $t) {
                if (!Schema::hasColumn('exam_tests', 'negative_percent')) { $t->unsignedTinyInteger('negative_percent')->default(0); }   // % of a question's marks deducted for a wrong answer
                if (!Schema::hasColumn('exam_tests', 'pass_percent'))     { $t->unsignedTinyInteger('pass_percent')->nullable(); }
                if (!Schema::hasColumn('exam_tests', 'shuffle_questions')) { $t->boolean('shuffle_questions')->default(false); }
                if (!Schema::hasColumn('exam_tests', 'shuffle_options'))   { $t->boolean('shuffle_options')->default(false); }
                if (!Schema::hasColumn('exam_tests', 'max_attempts'))      { $t->unsignedSmallInteger('max_attempts')->nullable(); }
                if (!Schema::hasColumn('exam_tests', 'show_answers'))      { $t->string('show_answers', 20)->default('after_submit'); }   // after_submit | never
                if (!Schema::hasColumn('exam_tests', 'start_at'))          { $t->timestamp('start_at')->nullable(); }
                if (!Schema::hasColumn('exam_tests', 'end_at'))            { $t->timestamp('end_at')->nullable(); }
                if (!Schema::hasColumn('exam_tests', 'course_id'))         { $t->unsignedBigInteger('course_id')->nullable()->index(); }   // only enrolled students may take it
            });
        }
        if (Schema::hasTable('exam_types') && !DB::table('exam_types')->where('code', 'mcq')->exists()) {
            DB::table('exam_types')->insert(['code' => 'mcq', 'name' => 'MCQ Exams', 'active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
