<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// OET scaled scores go to 500, which did not fit decimal(3,1) -> 500 on submit.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('exam_attempts', function (Blueprint $t) {
            $t->decimal('band', 5, 1)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $t) {
            $t->decimal('band', 3, 1)->nullable()->change();
        });
    }
};
