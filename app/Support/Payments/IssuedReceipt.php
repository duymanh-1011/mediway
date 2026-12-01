<?php

namespace App\Support\Payments;

use App\Models\AdminDisplay;
use App\Models\MedicalVisit;
use Illuminate\Support\Facades\DB;

class IssuedReceipt
{
    public static function store(string $source, int $id, array $data): void
    {
        $visit = $data['visit'];
        DB::table('payment_receipts')->insert([
            'source_type' => $source, 'source_id' => $id,
            'medical_visit_id' => $visit->id, 'patient_id' => $visit->patient_id,
            'document' => json_encode(self::document($data), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    public static function find(string $source, int $id, MedicalVisit $visit): ?array
    {
        $json = DB::table('payment_receipts')->where('source_type', $source)->where('source_id', $id)
            ->where('medical_visit_id', $visit->id)->where('patient_id', $visit->patient_id)->value('document');

        return $json === null ? null : json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    public static function document(array $data): array
    {
        $transaction = $data['transaction'] ?? null;
        $type = $data['receiptType'];
        $patient = $data['patient'];
        $amount = $data['receiptAmount'] ?? $transaction->amount;
        $number = $data['receiptNumber'] ?? $transaction->transaction_code;
        $paidAt = $data['receiptPaidAt'] ?? $transaction?->paid_at ?? $transaction?->confirmed_at
            ?? ($type === 'prescription' ? null : $transaction?->created_at);
        $extra = $data['receiptData'] ?? $data['receipt'] ?? [];
        $examFee = $extra['exam_fee_amount'] ?? $data['payable']->amount ?? $amount;
        $identifiers = ['Số giao dịch:' => $number, 'Mã bệnh nhân:' => $patient->patient_code] + ($data['receiptIdentifiers'] ?? []);
        if ($type === 'prescription') {
            $identifiers['Mã đơn thuốc:'] = $data['prescription']->prescription_code;
        }
        $item = $data['serviceItem'] ?? null;
        $lines = $data['receiptLines'] ?? match ($type) {
            'exam' => [['Phí khám bệnh', 'Lần', 1, $examFee, $examFee]],
            'service' => [[$item->medicalService->name, $item->medicalService->unit, null, $item->price_at_order, $item->price_at_order]],
            'prescription' => $data['prescription']->items->map(fn ($line) => [
                $line->medicine->name.($line->medicine->strength ? ' · '.$line->medicine->strength : ''),
                $line->usage_unit, $line->quantity, $line->unit_price, $line->line_total,
            ])->values()->all(),
        };

        return [
            'type' => $type, 'number' => (string) $number, 'amount' => $amount, 'paid_at' => $paidAt?->toIso8601String(),
            'identifiers' => $identifiers, 'lines' => $lines, 'collector' => $data['collector']?->full_name,
            'facility' => [config('mediway.clinic_name'), $data['visit']->examinationRoom?->name, config('mediway.clinic_address'), config('mediway.clinic_phone')],
            'payer_amount' => $extra['patient_payable_amount'] ?? null, 'insurance' => $extra['insurance_allocation'] ?? [],
            'patient' => [
                'Họ và tên' => $patient->full_name, 'Ngày sinh' => $patient->date_of_birth?->format('d/m/Y'),
                'Giới tính' => $patient->gender ? AdminDisplay::label($patient->gender) : null,
                'Số CCCD' => $patient->detail?->citizen_id_number, 'Số điện thoại' => $patient->user?->phone,
                'Địa chỉ' => $patient->detail?->current_address ?: $patient->detail?->permanent_address,
            ],
        ];
    }
}
