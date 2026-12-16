<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_evaluations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $t->foreignId('question_id')->constrained('exam_questions')->cascadeOnDelete();
            $t->string('status', 20)->default('pending');      // pending|claimed|marked
            $t->unsignedBigInteger('marker_id')->nullable()->index();
            $t->string('rubric', 40);
            $t->json('scores')->nullable();                     // {criterion: value}
            $t->decimal('band', 5, 1)->nullable();              // IELTS band, or OET scaled score
            $t->text('feedback')->nullable();
            $t->unsignedInteger('word_count')->default(0);
            $t->timestamp('claimed_at')->nullable();
            $t->timestamp('marked_at')->nullable();
            $t->timestamps();
            $t->unique(['attempt_id', 'question_id']);
            $t->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_evaluations');
    }
};
