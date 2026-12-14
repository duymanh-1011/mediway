<?php

namespace Database\Seeders;

use App\Models\MedicalService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExaminationFeeSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('medical_services')->insertOrIgnore([
            'service_code' => MedicalService::EXAMINATION_FEE_CODE,
            'name' => 'Phí khám bệnh',
            'description' => 'Mức phí khám ban đầu được quản lý trong cấu hình thanh toán.',
            'price' => config('patient_appointments.examination_fee', 300000),
            'unit' => 'lần',
            'estimated_duration_minutes' => null,
            'preparation_instructions' => null,
            'precautions' => null,
            'display_order' => 0,
            'status' => 'INACTIVE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
