<?php

namespace Database\Seeders;

use App\Support\MedicalServiceSpecialtyAssignments;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MedicalServiceAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        $specialtyIds = DB::table('specialties')->pluck('id', 'specialty_code')->all();
        $serviceProfiles = config('service_devices.service_profiles', []);
        $specialtyLinksAdded = 0;
        $deviceProfilesUpdated = 0;

        foreach (DB::table('medical_services')->get(['id', 'service_code', 'name', 'device_profile']) as $service) {
            $specialtyCodes = MedicalServiceSpecialtyAssignments::forSeededService(
                $service->service_code,
                $service->name
            );

            foreach ($specialtyCodes as $specialtyCode) {
                if (! isset($specialtyIds[$specialtyCode])) {
                    // Optional service specialties are created by the local extended dataset seeder.
                    continue;
                }

                $specialtyLinksAdded += DB::table('medical_service_specialties')->insertOrIgnore([
                    'medical_service_id' => $service->id,
                    'specialty_id' => $specialtyIds[$specialtyCode],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $deviceProfile = $serviceProfiles[$service->service_code] ?? null;
            if (is_string($deviceProfile) && $service->device_profile !== $deviceProfile) {
                $deviceProfilesUpdated += DB::table('medical_services')
                    ->where('id', $service->id)
                    ->update(['device_profile' => $deviceProfile, 'updated_at' => now()]);
            }
        }

        if ($this->command) {
            $this->command->info("Đã thêm {$specialtyLinksAdded} liên kết chuyên khoa và cập nhật {$deviceProfilesUpdated} hồ sơ thiết bị.");
        }
    }
}
