<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('settings')) {
            return;
        }
        foreach (['system_name', 'system_title'] as $key) {
            DB::table('settings')->where('type', $key)->where('description', 'like', '%andipani%')
                ->update(['description' => 'MNS Institute']);
        }
    }

    public function down(): void
    {
    }
};
