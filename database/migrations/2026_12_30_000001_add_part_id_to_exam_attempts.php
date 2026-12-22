<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('exam_attempts') && !Schema::hasColumn('exam_attempts', 'part_id')) {
            Schema::table('exam_attempts', function (Blueprint $t) {
                $t->unsignedBigInteger('part_id')->nullable()->after('test_id')->index(); // set => single-part practice attempt
            });
        }
    }

    public function down(): void
    {
    }
};
