<?php

namespace App\Support\Doctor;

use App\Models\Medicine;
use Illuminate\Support\Str;

final class PrescriptionMedicineGroups
{
    // Nhóm tra cứu theo hoạt chất của danh mục Mediway. Một thuốc có thể xuất hiện ở nhiều nhóm.
    private const GROUPS = [
        'pain' => ['Giảm đau', ['paracetamol', 'ibuprofen', 'diclofenac diethylamine']],
        'fever' => ['Hạ sốt', ['paracetamol', 'ibuprofen']],
        'anti-inflammatory' => ['Chống viêm', ['ibuprofen', 'diclofenac diethylamine', 'hydrocortisone', 'prednisolone', 'budesonide', 'betamethasone valerate', 'dexamethasone']],
        'antibiotic' => ['Kháng sinh', ['amoxicillin', 'amoxicillin + clavulanate', 'azithromycin', 'doxycycline', 'cephalexin', 'ciprofloxacin', 'metronidazole', 'gentamicin']],
        'allergy' => ['Kháng histamin', ['cetirizine', 'loratadine']],
        'antifungal' => ['Kháng nấm', ['fluconazole', 'clotrimazole', 'miconazole']],
        'antiviral' => ['Kháng vi-rút', ['acyclovir']],
        'antiparasitic' => ['Chống ký sinh trùng', ['albendazole']],
        'respiratory' => ['Hô hấp', ['acetylcysteine', 'salbutamol', 'budesonide']],
        'digestive' => ['Tiêu hóa', ['omeprazole', 'aluminium hydroxide + magnesium hydroxide', 'pantoprazole', 'famotidine', 'domperidone', 'ondansetron', 'loperamide hydrochloride', 'lactulose', 'docusate sodium']],
        'cardiovascular' => ['Tim mạch và huyết áp', ['losartan potassium', 'amlodipine', 'enalapril maleate', 'hydrochlorothiazide', 'furosemide', 'spironolactone', 'bisoprolol fumarate', 'glyceryl trinitrate', 'atorvastatin', 'simvastatin', 'clopidogrel', 'warfarin sodium']],
        'diabetes' => ['Điều trị đái tháo đường', ['metformin', 'metformin hydrochloride', 'gliclazide', 'insulin nguoi']],
        'vitamins' => ['Vitamin và khoáng chất', ['sat sulfat', 'acid folic', 'vitamin d3', 'calci carbonat', 'thiamine hydrochloride', 'vitamin b1 + b6 + b12']],
    ];

    public static function labels(): array
    {
        return array_map(fn (array $group) => $group[0], self::GROUPS) + ['unclassified' => 'Chưa phân nhóm'];
    }

    public static function forMedicine(Medicine $medicine): array
    {
        $ingredient = Str::lower(Str::ascii(Str::squish((string) $medicine->active_ingredient)));
        $groups = [];
        foreach (self::GROUPS as $key => [, $ingredients]) {
            if (in_array($ingredient, $ingredients, true)) {
                $groups[] = $key;
            }
        }

        return $groups ?: ['unclassified'];
    }
}
