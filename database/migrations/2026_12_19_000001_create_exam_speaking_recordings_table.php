<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_speaking_recordings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('attempt_id');
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('user_id');
            $table->string('storage_path', 255);
            $table->string('mime_type', 100)->default('audio/webm');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedInteger('chunks_received')->default(0);
            $table->string('status', 20)->default('uploading'); // uploading | ready
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
            $table->index(['attempt_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_speaking_recordings');
    }
};
