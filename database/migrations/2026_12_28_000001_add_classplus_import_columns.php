<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ClassPlus import support. Additive only: new nullable columns, no existing data touched.
 * classplus_id makes the import idempotent (re-running updates, never duplicates).
 */
return new class extends Migration {
    private array $idTables = [
        'courses', 'sections', 'lessons', 'users', 'enrollments', 'payment_histories', 'batches',
        'exam_tests', 'exam_questions', 'exam_attempts',
    ];

    public function up(): void
    {
        foreach ($this->idTables as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'classplus_id')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->string('classplus_id', 80)->nullable();
                    $t->index('classplus_id', $table . '_classplus_id_idx');
                });
            }
        }
        if (Schema::hasTable('lessons') && !Schema::hasColumn('lessons', 'classplus_source_status')) {
            // ok | pending_reupload | file_not_available | file_missing
            Schema::table('lessons', fn (Blueprint $t) => $t->string('classplus_source_status', 30)->nullable());
        }
        if (Schema::hasTable('sections') && !Schema::hasColumn('sections', 'classplus_path')) {
            Schema::table('sections', fn (Blueprint $t) => $t->text('classplus_path')->nullable());
        }
        if (Schema::hasTable('enrollments') && !Schema::hasColumn('enrollments', 'classplus_status')) {
            Schema::table('enrollments', fn (Blueprint $t) => $t->string('classplus_status', 30)->nullable());
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'classplus_placeholder_email')) {
            // 1 = the email is a made-up placeholder because ClassPlus had none (needs a real email later)
            Schema::table('users', fn (Blueprint $t) => $t->boolean('classplus_placeholder_email')->default(false));
        }
        if (Schema::hasTable('exam_types') && !DB::table('exam_types')->where('code', 'classplus')->exists()) {
            DB::table('exam_types')->insert([
                'code' => 'classplus', 'name' => 'ClassPlus imports', 'active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // additive migration: intentionally does not drop anything
    }
};
