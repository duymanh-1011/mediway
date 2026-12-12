<?php

namespace App\Support;

use App\Models\MedicalService;
use App\Models\ServiceResultTemplate;

class SimulatedServiceDevice
{
    public function payload(MedicalService $service, ServiceResultTemplate $template): array
    {
        $profileKey = $service->device_profile;
        $expectedProfile = config('service_devices.service_profiles.'.$service->service_code);
        if (! is_string($profileKey) || ! is_string($expectedProfile) || $profileKey !== $expectedProfile) {
            return ['device' => null, 'simulated' => true, 'template_values' => []];
        }

        $profiles = json_decode(file_get_contents(resource_path('data/simulated-service-devices.json')), true, flags: JSON_THROW_ON_ERROR);
        $profile = is_string($profileKey) ? ($profiles[$profileKey] ?? null) : null;
        $serviceOverrides = json_decode(file_get_contents(resource_path('data/simulated-service-device-overrides.json')), true, flags: JSON_THROW_ON_ERROR);
        $override = $serviceOverrides[$service->service_code] ?? null;
        if ($override !== null) {
            if (($override['profile'] ?? null) !== $profileKey) {
                return ['device' => null, 'simulated' => true, 'template_values' => []];
            }
            $profile = [...($profile ?? []), ...$override];
        }

        if (! $profile) {
            return ['device' => null, 'simulated' => true, 'template_values' => []];
        }

        $device = $profile['device'];
        $rawValues = [
            'specimen' => $profile['specimen'] ?? null,
            'technique' => $device,
            'method' => $device,
            ...($profile['fields'] ?? []),
        ];
        $measurements = $profile['measurements'] ?? null;
        if (is_array($measurements) && filled($profile['summary_field'] ?? null)) {
            $rawValues[$profile['summary_field']] = collect($measurements)->map(function (array $measurement): string {
                return trim(($measurement['name'] ?? 'Chỉ số').': '.($measurement['value'] ?? '')
                    .(filled($measurement['unit'] ?? null) ? ' '.$measurement['unit'] : ''));
            })->implode("\n");
        }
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

        return ['device' => $device, 'profile' => $profileKey, 'simulated' => true, 'template_values' => $values];
    }
}
