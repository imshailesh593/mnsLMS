<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('exam_tests') && !Schema::hasColumn('exam_tests', 'difficulty')) {
            Schema::table('exam_tests', function (Blueprint $t) {
                $t->string('difficulty', 10)->nullable()->after('skill'); // easy | medium | hard
            });
        }
    }

    public function down(): void
    {
    }
};
