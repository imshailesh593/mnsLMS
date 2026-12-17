<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('builder_pages')) {
            return;
        }
        $exists = DB::table('builder_pages')->where('identifier', 'mns')->first();
        if (!$exists) {
            DB::table('builder_pages')->insert([
                'is_permanent' => 1, 'identifier' => 'mns', 'name' => 'MNS Institute',
                'status' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('builder_pages')->update(['status' => 0]);
        DB::table('builder_pages')->where('identifier', 'mns')->update(['status' => 1]);
    }

    public function down(): void
    {
        // Intentionally left: reactivate another home page from the admin panel.
    }
};
