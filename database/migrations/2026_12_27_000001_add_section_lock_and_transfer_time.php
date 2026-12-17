<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// One-way section locking + Listening transfer time. Test settings are copied onto each attempt at start.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('exam_tests', function (Blueprint $t) {
            $t->boolean('lock_sections')->default(false);
            $t->unsignedSmallInteger('transfer_minutes')->default(0);
        });
        Schema::table('exam_attempts', function (Blueprint $t) {
            $t->boolean('lock_sections')->default(false);
            $t->unsignedSmallInteger('current_section')->default(0);
            $t->unsignedInteger('transfer_seconds')->default(0);
        });

        // IELTS + OET locked by default; IELTS Listening gets the 10-minute transfer time
        $ids = DB::table('exam_types')->where(fn($q) => $q->where('code', 'like', 'ielts_%')->orWhere('code', 'oet'))->pluck('id');
        DB::table('exam_tests')->whereIn('exam_type_id', $ids)->update(['lock_sections' => true]);
        $ielts = DB::table('exam_types')->where('code', 'like', 'ielts_%')->pluck('id');
        DB::table('exam_tests')->whereIn('exam_type_id', $ielts)->where('skill', 'listening')->update(['transfer_minutes' => 10]);
    }

    public function down(): void
    {
        Schema::table('exam_attempts', fn(Blueprint $t) => $t->dropColumn(['lock_sections', 'current_section', 'transfer_seconds']));
        Schema::table('exam_tests', fn(Blueprint $t) => $t->dropColumn(['lock_sections', 'transfer_minutes']));
    }
};
