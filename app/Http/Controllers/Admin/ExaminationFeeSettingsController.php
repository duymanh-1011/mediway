<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MedicalService;
use App\Services\ExaminationFeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExaminationFeeSettingsController extends Controller
{
    public function edit(ExaminationFeeService $examinationFees): View
    {
        $service = MedicalService::query()
            ->where('service_code', MedicalService::EXAMINATION_FEE_CODE)
            ->first();
        $amount = $examinationFees->currentAmount();

        return view('admin.payments.examination-fee', [
            'amount' => $amount,
            'usesDefaultAmount' => $service === null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:9999999999'],
        ], [
            'amount.required' => 'Vui lòng nhập phí khám.',
            'amount.integer' => 'Phí khám phải là số nguyên đồng Việt Nam.',
            'amount.min' => 'Phí khám phải lớn hơn 0.',
            'amount.max' => 'Phí khám vượt quá giới hạn cho phép.',
        ]);

        $amount = (int) $data['amount'];

        $changed = DB::transaction(function () use ($request, $amount): bool {
            $now = now();
            $recordExisted = MedicalService::query()
                ->where('service_code', MedicalService::EXAMINATION_FEE_CODE)
                ->exists();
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

            $service = MedicalService::query()
                ->where('service_code', MedicalService::EXAMINATION_FEE_CODE)
                ->lockForUpdate()
                ->firstOrFail();
            $oldAmount = (int) round((float) $service->price);

            if ($oldAmount === $amount && $recordExisted && $service->status === 'INACTIVE') {
                return false;
            }

            $service->update(['price' => $amount, 'status' => 'INACTIVE']);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'role_name_snapshot' => 'Administrator',
                'action' => 'UPDATE',
                'entity_type' => MedicalService::class,
                'entity_id' => $service->id,
                'entity_business_code' => $service->service_code,
                'old_values' => ['price' => $oldAmount],
                'new_values' => ['price' => $amount],
                'description' => 'Cập nhật mức phí khám bệnh.',
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
                'performed_at' => $now,
            ]);

            return true;
        }, 3);

        return to_route('admin.payments.examination-fee.edit')->with(
            'success',
            $changed ? 'Đã cập nhật phí khám.' : 'Mức phí khám không thay đổi.'
        );
    }
}
