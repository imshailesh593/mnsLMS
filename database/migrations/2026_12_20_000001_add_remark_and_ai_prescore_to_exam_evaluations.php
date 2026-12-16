<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_evaluations', function (Blueprint $table) {
            $table->string('remark_status', 20)->nullable()->after('feedback'); // null | requested | completed
            $table->text('remark_reason')->nullable()->after('remark_status');
            $table->timestamp('remark_requested_at')->nullable()->after('remark_reason');

            $table->json('ai_scores')->nullable()->after('remark_requested_at');
            $table->decimal('ai_band', 4, 1)->nullable()->after('ai_scores');
            $table->text('ai_feedback')->nullable()->after('ai_band');
            $table->string('ai_model', 80)->nullable()->after('ai_feedback');
            $table->timestamp('ai_generated_at')->nullable()->after('ai_model');
        });
    }

    public function down(): void
    {
        Schema::table('exam_evaluations', function (Blueprint $table) {
            $table->dropColumn([
                'remark_status', 'remark_reason', 'remark_requested_at',
                'ai_scores', 'ai_band', 'ai_feedback', 'ai_model', 'ai_generated_at',
            ]);
        });
    }
};
