<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('service_result_templates')->select('id', 'fields')->chunkById(100, function ($templates): void {
            foreach ($templates as $template) {
                $fields = json_decode($template->fields, true, flags: JSON_THROW_ON_ERROR);
                $updatedFields = array_map(function (array $field): array {
                    if (($field['type'] ?? null) === 'text'
                        && in_array($field['key'] ?? null, ['specimen_collected_at', 'specimen_received_at'], true)) {
                        $field['type'] = 'datetime-local';
                    }

                    return $field;
                }, $fields);

                if ($updatedFields !== $fields) {
                    DB::table('service_result_templates')->where('id', $template->id)->update([
                        'fields' => json_encode($updatedFields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Templates may now include date and time fields configured by administrators.
    }
};
