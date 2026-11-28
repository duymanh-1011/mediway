<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalHealthRecord extends Model
{
    public const BLOOD_GLUCOSE_UNIT = 'mmol/L';

    protected $table = 'personal_health_records';

    protected $fillable = [
        'patient_id',
        'patient_code', 'patient_entered', 'patient_notes',
        'height_cm',
        'weight_kg',
        'bmi',
        'systolic_blood_pressure',
        'diastolic_blood_pressure',
        'heart_rate',
        'body_temperature',
        'spo2',
        'respiratory_rate',
        'blood_glucose',
        'recorded_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'patient_entered' => 'boolean',
            'height_cm' => 'float',
            'weight_kg' => 'decimal:2',
            'bmi' => 'decimal:2',
            'body_temperature' => 'decimal:1',
            'spo2' => 'decimal:2',
            'blood_glucose' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    public static function measurementData(array $data, Patient $patient): array
    {
        $height = (float) ($data['height_cm'] ?? 0);
        $weight = $data['weight_kg'] ?? null;
        $bmi = $height > 0 && $weight !== null ? ((float) $weight / $height) * (10000 / $height) : null;

        return [
            ...array_fill_keys(['height_cm', 'weight_kg', 'systolic_blood_pressure', 'diastolic_blood_pressure',
                'heart_rate', 'body_temperature', 'spo2', 'respiratory_rate', 'blood_glucose', 'notes'], null),
            ...$data,
            'patient_id' => $patient->id,
            'patient_code' => $patient->patient_code,
            'bmi' => $bmi !== null && is_finite($bmi) ? round($bmi, 2) : null,
            'recorded_at' => \Illuminate\Support\Carbon::createFromFormat('!Y-m-d\TH:i', $data['recorded_at']),
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
