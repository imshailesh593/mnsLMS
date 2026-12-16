<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_types', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();           // ielts_academic, ielts_general, oet, pte
            $t->string('name');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('exam_tests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_type_id')->constrained('exam_types');
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('skill', 20);                    // listening|reading|writing|speaking|full
            $t->text('description')->nullable();
            $t->unsignedSmallInteger('duration_minutes')->default(60);
            $t->boolean('is_free')->default(false);
            $t->string('status', 20)->default('draft'); // draft|published
            $t->unsignedInteger('version')->default(1);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->index(['status', 'exam_type_id', 'skill']);
        });

        Schema::create('exam_sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('test_id')->constrained('exam_tests')->cascadeOnDelete();
            $t->string('title');
            $t->unsignedSmallInteger('position')->default(0);
            $t->text('instructions')->nullable();
            $t->timestamps();
        });

        Schema::create('exam_parts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('section_id')->constrained('exam_sections')->cascadeOnDelete();
            $t->string('title')->nullable();
            $t->unsignedSmallInteger('position')->default(0);
            $t->longText('passage')->nullable();
            $t->string('audio_path')->nullable();        // private disk path, streamed via signed route
            $t->timestamps();
        });

        Schema::create('exam_groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('part_id')->constrained('exam_parts')->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->text('instruction')->nullable();
            $t->string('qtype', 30);
            $t->json('config')->nullable();              // {options:[], word_limit:n}
            $t->timestamps();
        });

        Schema::create('exam_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('group_id')->constrained('exam_groups')->cascadeOnDelete();
            $t->unsignedSmallInteger('number');          // display number across the test
            $t->text('prompt')->nullable();
            $t->json('options')->nullable();
            $t->json('answer');                          // NEVER sent to the browser before submit
            $t->decimal('marks', 5, 2)->default(1);
            $t->text('explanation')->nullable();
            $t->timestamps();
        });

        Schema::create('exam_band_tables', function (Blueprint $t) {
            $t->id();
            $t->string('exam_code', 40);
            $t->string('skill', 20);
            $t->string('name');
            $t->json('rows');                            // [{min,max,band}]
            $t->timestamps();
            $t->unique(['exam_code', 'skill']);
        });

        Schema::create('exam_series', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_type_id')->constrained('exam_types');
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->decimal('price', 10, 2)->default(0);
            $t->decimal('discounted_price', 10, 2)->nullable();
            $t->unsignedSmallInteger('validity_days')->default(90);
            $t->string('status', 20)->default('draft');
            $t->timestamps();
        });

        Schema::create('exam_series_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('series_id')->constrained('exam_series')->cascadeOnDelete();
            $t->foreignId('test_id')->constrained('exam_tests')->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->unique(['series_id', 'test_id']);
        });

        Schema::create('exam_entitlements', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->foreignId('series_id')->constrained('exam_series');
            $t->timestamp('valid_until')->nullable();
            $t->decimal('amount', 10, 2)->default(0);
            $t->string('payment_type', 40)->nullable();
            $t->string('payment_ref', 120)->nullable()->unique();   // razorpay payment id => idempotent
            $t->timestamps();
        });

        Schema::create('exam_attempts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->foreignId('test_id')->constrained('exam_tests');
            $t->unsignedInteger('test_version')->default(1);
            $t->string('mode', 10)->default('exam');       // exam|practice
            $t->string('status', 20)->default('in_progress'); // in_progress|submitted
            $t->timestamp('started_at');
            $t->timestamp('deadline_at')->nullable();      // server-authoritative
            $t->timestamp('submitted_at')->nullable();
            $t->decimal('raw_score', 6, 2)->nullable();
            $t->decimal('max_score', 6, 2)->nullable();
            $t->decimal('band', 3, 1)->nullable();
            $t->json('result')->nullable();
            $t->unsignedSmallInteger('blur_count')->default(0);
            $t->timestamps();
            $t->index(['user_id', 'test_id', 'status']);
        });

        Schema::create('exam_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $t->foreignId('question_id')->constrained('exam_questions')->cascadeOnDelete();
            $t->json('answer')->nullable();
            $t->boolean('flagged')->default(false);
            $t->unsignedInteger('time_spent')->default(0);
            $t->boolean('is_correct')->nullable();
            $t->decimal('score', 5, 2)->nullable();
            $t->timestamps();
            $t->unique(['attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        foreach (['exam_answers', 'exam_attempts', 'exam_entitlements', 'exam_series_items', 'exam_series',
                  'exam_band_tables', 'exam_questions', 'exam_groups', 'exam_parts', 'exam_sections', 'exam_tests', 'exam_types'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
