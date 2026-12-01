<?php

use App\Support\ServiceResultFormFields;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('service_result_templates')->select('id', 'name', 'fields')->chunkById(100, function ($templates): void {
            foreach ($templates as $template) {
                $fields = json_decode($template->fields, true, flags: JSON_THROW_ON_ERROR);
                if (! is_array($fields) || ! array_is_list($fields) || ! $fields) {
                    continue;
                }
                $expanded = ServiceResultFormFields::expand($template->name, $fields);
                if ($expanded !== $fields && count($expanded) <= 30) {
                    DB::table('service_result_templates')->where('id', $template->id)->update([
                        'fields' => json_encode($expanded, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        $serviceId = DB::table('medical_services')->where('service_code', 'DVXN001')->value('id');
        $assignments = DB::table('medical_service_result_templates')->where('medical_service_id', $serviceId);
        $assignment = $serviceId && $assignments->count() === 1 ? $assignments->first() : null;
        $current = $assignment ? DB::table('service_result_templates')->find($assignment->service_result_template_id) : null;
        $name = 'Phiếu kết quả xét nghiệm huyết học';
        if ($current?->name !== 'Phiếu kết quả xét nghiệm sinh hóa'
            || DB::table('service_result_templates')->where('name', $name)->exists()) {
            return;
        }

        DB::transaction(function () use ($assignments, $assignment, $current, $name): void {
            $id = DB::table('service_result_templates')->insertGetId([
                'name' => $name,
                'description' => 'Phiếu ghi nhận công thức máu và các chỉ số tế bào máu.',
                'fields' => $current->fields,
                'is_active' => $current->is_active,
                'effective_from' => $current->effective_from,
                'effective_until' => $current->effective_until,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $assignments->where('service_result_template_id', $assignment->service_result_template_id)
                ->update(['service_result_template_id' => $id, 'updated_at' => now()]);
        });
    }

    public function down(): void
    {
        // Keep field definitions that may have since been customised or used.
    }
};
