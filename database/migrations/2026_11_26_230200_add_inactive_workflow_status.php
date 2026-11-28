<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['visit_statuses', 'queue_statuses'] as $table) {
            DB::table($table)->insertOrIgnore([
                'name' => 'INACTIVE', 'description' => 'Ngừng hoạt động', 'process_order' => 99,
                'allows_transition' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Historical stopped visits and queue entries must retain their status references.
    }
};
