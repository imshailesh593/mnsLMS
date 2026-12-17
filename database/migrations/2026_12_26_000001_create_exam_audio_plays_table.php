<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Server-side "plays once" for exam-mode Listening audio: first request time per attempt+part.
return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_audio_plays', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('attempt_id');
            $t->unsignedBigInteger('part_id');
            $t->timestamp('first_at');
            $t->unique(['attempt_id', 'part_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_audio_plays');
    }
};
