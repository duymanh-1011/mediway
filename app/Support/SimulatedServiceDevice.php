<?php

namespace App\Support;

use App\Models\MedicalService;
use App\Models\ServiceResultTemplate;
use Illuminate\Support\Str;

class SimulatedServiceDevice
{
    public function payload(MedicalService $service, ServiceResultTemplate $template): array
    {
        $profiles = json_decode(file_get_contents(resource_path('data/simulated-service-devices.json')), true, flags: JSON_THROW_ON_ERROR);
        $profile = $profiles[$this->profileKey($service, $template)];
        $device = $profile['device'];
        $rawValues = [
            'specimen' => $profile['specimen'] ?? null,
            'technique' => $device,
            'method' => $device,
            ...($profile['fields'] ?? []),
        ];
        $measurements = $profile['measurements'] ?? null;
        $values = [];
        foreach ($template->fields as $field) {
            $key = $field['key'];
            $value = match ($field['type']) {
                'measurements' => $measurements,
                'text', 'textarea' => $rawValues[$key] ?? null,
                default => null,
            };
            if ($value !== null) {
                $values[$key] = $value;
            }
        }

        return ['device' => $device, 'simulated' => true, 'template_values' => $values];
    }

    private function profileKey(MedicalService $service, ServiceResultTemplate $template): string
    {
        $name = Str::lower(Str::ascii($service->name));
        $form = Str::lower(Str::ascii($template->name));
        $groups = $service->serviceGroups->pluck('service_group_code');

        return match (true) {
            Str::contains($name, ['cong thuc mau', 'te bao mau', 'huyet hoc']) => 'hematology',
            str_contains($name, 'crp') => 'crp',
            Str::contains($name, ['nuoi cay', 'cay nuoc tieu', 'khang sinh do']) => 'immunology',
            str_contains($name, 'nuoc tieu'), str_contains($form, 'nuoc tieu') => 'urine',
            $groups->contains('CSSK') && str_contains($name, 'duong huyet mao mach') => 'capillary-glucose',
            $groups->contains('CSSK') && str_contains($name, 'huyet ap') => 'blood-pressure',
            Str::contains($name, ['duong huyet', 'glucose']) => 'glucose',
            str_contains($name, 'hba1c') => 'hba1c',
            str_contains($name, 'creatinin') => 'creatinine',
            str_contains($name, 'mo mau') => 'lipids',
            str_contains($name, 'sieu am tri lieu') => 'therapeutic-ultrasound',
            str_contains($name, 'dau hieu sinh ton') => 'vitals',
            Str::contains($name, ['sieu am', 'doppler']), $groups->contains('SA') => 'ultrasound',
            str_contains($name, 'noi soi'), $groups->contains('NS') => 'endoscopy',
            Str::startsWith($name, ['ct ', 'chup ct ', 'cat lop ']) => 'ct',
            Str::contains($name, ['mri', 'cong huong tu']) => 'mri',
            str_contains($name, 'x-quang'), $groups->contains('CDHA') => 'xray',
            str_contains($name, 'holter') => 'holter',
            Str::contains($name, ['dien tam do', 'dien tim']) => 'ecg',
            str_contains($name, 'chuc nang ho hap') => 'spirometry',
            str_contains($name, 'thinh luc') => 'audiometry',
            str_contains($name, 'dien xung') => 'electrotherapy',
            Str::contains($form, ['vi sinh', 'mien dich']) => 'immunology',
            $groups->contains('XN') => 'chemistry',
            $groups->contains('TDCN') => 'function',
            $groups->contains('PHCN') => 'rehab',
            $groups->contains('TT') => 'procedure',
            str_contains($form, 'cham soc'), $groups->contains('CSSK') => 'care',
            default => 'other',
        };
    }
}
