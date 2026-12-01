<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ClinicalDocument;
use App\Models\PaymentTransaction;
use App\Models\Prescription;
use App\Models\ServiceResult;
use App\Support\Portal\PatientClinicalRecords;
use App\Support\PatientVisitServices;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClinicalRecordsController extends Controller
{
    public function results(Request $request)
    {
        $patient = $request->user()->patient;
        abort_unless($patient && $patient->status === 'ACTIVE', 404);

        $visits = $patient->medicalVisits()
            ->with(['doctor:id,full_name', 'specialty:id,name', 'status:id,name,description',
                'conclusion', 'diagnoses.disease:id,name,disease_code',
                'prescription' => fn ($query) => PatientClinicalRecords::restrict($query, 'prescriptions'),
                'serviceOrders.items.medicalService.serviceGroups', 'serviceOrders.items.serviceStatus',
                'serviceOrders.items.result' => fn ($query) => PatientClinicalRecords::restrict($query, 'service_results')])
            ->orderByDesc('checked_in_at')
            ->orderByDesc('id')->paginate(10)->withQueryString();
        $recoveredEndTimes = $this->recordedCompletionTimes($visits->getCollection());

        return view('portal.clinical.results', compact('visits', 'patient', 'recoveredEndTimes'));
    }

    public function visit(Request $request, int $visit, PatientVisitServices $catalog)
    {
        $patient = $request->user()->patient;
        abort_unless($patient && $patient->status === 'ACTIVE', 404);

        $record = $patient->medicalVisits()->with([
            'doctor:id,full_name', 'specialty:id,name', 'status:id,name,description', 'examinationRoom:id,name',
            'conclusion', 'diagnoses.disease:id,name,disease_code',
            'prescription' => fn ($query) => PatientClinicalRecords::restrict($query, 'prescriptions'),
            'prescription.doctor', 'prescription.items.medicine',
            'serviceOrders.items.medicalService.serviceGroups', 'serviceOrders.items.serviceStatus', 'serviceOrders.items.performer:id,full_name',
            'serviceOrders.items.result' => fn ($query) => PatientClinicalRecords::restrict($query, 'service_results'),
            'payables.serviceOrderItem.medicalService',
            'payables.transactions' => fn ($query) => $query->where('transaction_result', 'SUCCESS')->with([
                'collector:id,full_name', 'qrPayment:id,order_code,status,medical_visit_id',
                'qrPayment.items:id,qr_payment_id,payable_id', 'cashPaymentBatch:id,receipt_code,medical_visit_id',
            ]),
        ])->findOrFail($visit);

        $endedAt = $record->examination_ended_at ?? $this->recordedCompletionTimes(collect([$record]))->get($record->id);
        $tabs = ['tong-quan' => 'Tổng quan', 'dich-vu' => 'Dịch vụ', 'giay-to' => 'Giấy tờ', 'vien-phi' => 'Viện phí', 'don-thuoc' => 'Đơn thuốc'];
        $tab = $request->query('tab');
        $tab = is_string($tab) && isset($tabs[$tab]) ? $tab : 'tong-quan';
        $entries = $catalog->entries($record);
        $groups = $entries->groupBy('group');
        $groupFilter = $request->query('nhom');
        $groupFilter = is_string($groupFilter) && $groups->has($groupFilter) ? $groupFilter : '';
        $statusFilter = $request->query('trang-thai');
        $statusFilter = in_array($statusFilter, ['COMPLETED', 'PROCESSING', 'PENDING', 'CANCELLED', 'INACTIVE'], true) ? $statusFilter : '';
        $sort = $request->query('sap-xep') === 'moi-nhat' ? 'moi-nhat' : 'theo-nhom';
        $opened = $request->query('dich-vu');
        $opened = is_string($opened) ? $opened : '';
        $visible = $entries->filter(fn ($entry) => (! $groupFilter || $entry['group'] === $groupFilter)
            && (! $statusFilter || $entry['status'] === $statusFilter));
        if ($sort === 'moi-nhat') {
            $visible = $visible->sortByDesc(fn ($entry) => ($entry['result']?->resulted_at ?? $entry['completed'] ?? $entry['started'] ?? $entry['ordered'])?->timestamp ?? 0);
        }

        $payments = $record->payables->flatMap(function ($payable) {
            return $payable->transactions->map(fn ($transaction) => $transaction->setRelation('payable', $payable));
        })->sortBy('id')->groupBy(function ($transaction) {
            return match (true) {
                $transaction->payment_method === 'QR' && $transaction->qr_payment_id !== null => 'qr-'.$transaction->qr_payment_id,
                $transaction->payment_method === 'CASH' && $transaction->cash_payment_batch_id !== null => 'cash-'.$transaction->cash_payment_batch_id,
                default => 'transaction-'.$transaction->id,
            };
        })->map(function (Collection $lines) use ($record) {
            $transaction = $lines->first();
            $payable = $transaction->payable;
            $qr = $transaction->qrPayment;
            $batch = $transaction->cashPaymentBatch;
            $canPrint = match ($transaction->payment_method) {
                'QR' => $transaction->paidQrForReceipt($payable) !== null,
                'CASH' => !$transaction->cash_payment_batch_id || (int) $batch?->medical_visit_id === (int) $record->id,
                default => false,
            };

            return [
                'transaction' => $transaction,
                'title' => match ($payable->payment_type) {
                    'EXAMINATION_FEE' => 'Hóa đơn phí khám',
                    'SERVICE_FEE' => 'Hóa đơn phí dịch vụ',
                    'MEDICINE_FEE' => 'Hóa đơn tiền thuốc',
                    default => 'Hóa đơn thanh toán',
                },
                'number' => $qr?->order_code ?? $batch?->receipt_code ?? $transaction->transaction_code,
                'amount' => $lines->sum('amount'),
                'date' => $transaction->paid_at ?? $transaction->confirmed_at ?? $transaction->started_at ?? $transaction->created_at,
                'can_print' => $canPrint && ($payable->payment_type !== 'MEDICINE_FEE'
                    || ($record->status?->name === 'COMPLETED' && $record->prescription
                        && (int) $record->prescription->id === (int) $payable->prescription_id)),
            ];
        })->sortByDesc('date')->values();

        return view('portal.clinical.visit', compact(
            'record', 'patient', 'endedAt', 'tabs', 'tab', 'entries', 'groups', 'visible', 'groupFilter', 'statusFilter', 'sort', 'opened', 'payments'
        ));
    }

    public function receipt(Request $request, int $visit, int $transaction)
    {
        $patient = $request->user()->patient;
        abort_unless($patient && $patient->status === 'ACTIVE', 404);

        $receipt = PaymentTransaction::query()
            ->where('transaction_result', 'SUCCESS')
            ->where(fn ($q) => $q->where('payment_method', 'CASH')->orWhere(fn ($qr) => $qr
                ->where('payment_method', 'QR')->whereHas('qrPayment', fn ($payment) => $payment->where('medical_visit_id', $visit)->where('status', 'PAID'))))
            ->whereHas('payable.medicalVisit', fn ($record) => $record->whereKey($visit)->where('patient_id', $patient->id))
            ->with(['collector:id,full_name', 'payable.medicalVisit.status', 'payable.serviceOrderItem.medicalService'])
            ->findOrFail($transaction);

        if ($receipt->payable->payment_type === 'MEDICINE_FEE') {
            abort_unless($receipt->payable->medicalVisit?->status?->name === 'COMPLETED', 404);
            PatientClinicalRecords::restrict(Prescription::query(), 'prescriptions')
                ->whereKey($receipt->payable->prescription_id)
                ->where('medical_visit_id', $visit)
                ->firstOrFail();
        }

        $builder = app(\App\Support\Payments\ReceiptViewData::class);
        $data = $builder->forTransaction($receipt);

        $tab = $request->query('tab') === 'vien-phi' ? 'vien-phi' : 'giay-to';

        return response()->view('employee.payments.receipt', [
            ...$data,
            'receiptBackUrl' => route('patient.results.visit', ['visit' => $visit, 'tab' => $tab]),
            'receiptBackLabel' => $tab === 'vien-phi' ? 'Quay lại viện phí' : 'Quay lại giấy tờ',
        ])->header('Cache-Control', 'private, no-store');
    }

    public function printVisitResult(Request $request, int $visit)
    {
        $patient = $request->user()->patient;
        abort_unless($patient && $patient->status === 'ACTIVE', 404);

        $record = $patient->medicalVisits()->whereHas('conclusion')
            ->with(['examinationRoom:id,name', 'specialty:id,name', 'doctor:id,full_name',
                'conclusion.doctor:id,full_name', 'diagnoses.disease:id,disease_code,name'])
            ->findOrFail($visit);

        return response()->view('print.visit-result', compact('record', 'patient'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function printServiceResult(Request $request, int $result)
    {
        $clinicalResult = $this->patientServiceResult($request, $result);
        abort_unless($clinicalResult->hasContent(), 404);
        $clinicalResult->load([
            'serviceOrderItem.medicalService', 'serviceOrderItem.performer', 'serviceOrderItem.performerDoctor',
            'serviceOrderItem.serviceOrder.orderedByDoctor:id,full_name',
            'serviceOrderItem.serviceOrder.medicalVisit.patient.detail:id,patient_id,current_address,permanent_address,citizen_id_number',
            'serviceOrderItem.serviceOrder.medicalVisit.diagnoses.disease:id,disease_code,name',
            'serviceOrderItem.serviceOrder.medicalVisit.examinationRoom:id,name',
        ]);
        $record = $clinicalResult->serviceOrderItem->setRelation('result', $clinicalResult);
        $title = 'PHIẾU KẾT QUẢ DỊCH VỤ';
        $backUrl = route('patient.results.visit', [
            'visit' => $record->serviceOrder->medical_visit_id, 'tab' => 'dich-vu', 'dich-vu' => $record->id,
        ]);
        $attachmentUrls = [
            'pdf' => route('patient.results.document', [$result, 'result_pdf']),
            'image' => route('patient.results.document', [$result, 'result_image']),
        ];

        return response()->view('print.service-result', [
            ...compact('record', 'title', 'backUrl', 'attachmentUrls'),
            'includeProfileDetails' => true,
            'phone' => $request->user()->phone,
        ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function prescription(Request $request, int $prescription)
    {
        $patient = $request->user()->patient;
        abort_unless($patient && $patient->status === 'ACTIVE', 404);

        $record = PatientClinicalRecords::restrict(Prescription::query(), 'prescriptions')->whereHas('medicalVisit', fn ($visit) => $visit->where('patient_id', $patient->id))
            ->with(['doctor:id,full_name', 'medicalVisit.diagnoses.disease:id,disease_code,name',
                'medicalVisit.examinationRoom:id,name', 'medicalVisit.status', 'items.medicine'])
            ->findOrFail($prescription);

        $patient->load('detail:id,patient_id,current_address,permanent_address,citizen_id_number');
        $phone = $request->user()->phone;

        return response()->view('portal.clinical.prescription-document', compact('record', 'patient', 'phone'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function recordedCompletionTimes(Collection $visits): Collection
    {
        $legacy = $visits->filter(fn ($visit) => ! $visit->examination_ended_at && $visit->status?->name === 'COMPLETED')->keyBy('id');
        if ($legacy->isEmpty()) {
            return collect();
        }

        return AuditLog::query()->where('entity_type', 'medical_visits')->where('action', 'STATUS_CHANGE')
            ->whereIn('entity_id', $legacy->keys())->orderByDesc('performed_at')->orderByDesc('id')->get()
            ->filter(fn ($log) => $log->performed_at && isset($log->old_values['visit_status_id'], $log->new_values['visit_status_id'])
                && (int) $log->new_values['visit_status_id'] === (int) $legacy[$log->entity_id]->visit_status_id
                && (int) ($log->old_values['visit_status_id'] ?? 0) !== (int) $legacy[$log->entity_id]->visit_status_id)
            ->unique('entity_id')->pluck('performed_at', 'entity_id');
    }

    // Lấy đơn thuốc của bệnh nhân qua mối liên hệ với lượt khám.
    public function prescriptions(Request $request)
    {
        $patient = $request->user()->patient;
        abort_unless($patient && $patient->status === 'ACTIVE', 404);

        // Nạp bác sĩ và chi tiết thuốc; sắp xếp đơn mới trước và chia 10 đơn mỗi trang.
        $visitId = $request->query('visit');
        if ($visitId !== null) {
            abort_unless(is_string($visitId) && ctype_digit($visitId) && (int) $visitId > 0, 404);
            $patient->medicalVisits()->whereKey((int) $visitId)->firstOrFail();
        }
        $prescriptions = PatientClinicalRecords::restrict(Prescription::query(), 'prescriptions')
            ->whereHas('medicalVisit', fn ($visit) => $visit
                ->where('patient_id', $patient->id))
            ->when($visitId !== null, fn ($query) => $query->where('medical_visit_id', (int) $visitId))
            ->with(['doctor', 'medicalVisit.doctor', 'items.medicine', 'payable.paymentStatus'])
            ->orderByDesc('prescribed_at')
            ->paginate(10)->withQueryString();

        return view('portal.clinical.prescriptions', compact('prescriptions', 'visitId'));
    }

    // Mở PDF hoặc ảnh kết quả sau khi kiểm tra kết quả thuộc bệnh nhân hiện tại.
    public function resultDocument(Request $request, int $result, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['result_pdf', 'result_image'], true), 404);
        $clinicalResult = $this->patientServiceResult($request, $result);

        // Xác định cột đường dẫn, loại tệp và thư mục theo loại tài liệu được yêu cầu.
        $pathColumn = $type === 'result_pdf' ? 'result_pdf_path' : 'result_image_path';
        $fileType = $type === 'result_pdf' ? 'pdf' : 'image';
        $directory = 'service-results/'.$clinicalResult->service_order_item_id;

        $this->auditDownload($request, 'ServiceResult', $clinicalResult->id, $type);
        return app(ClinicalDocument::class)->response($clinicalResult->{$pathColumn}, $directory, $fileType);
    }

    private function patientServiceResult(Request $request, int $result): ServiceResult
    {
        $patient = $request->user()->patient;
        abort_unless($patient && $patient->status === 'ACTIVE', 404);

        return PatientClinicalRecords::restrict(ServiceResult::query(), 'service_results')
            ->whereHas('serviceOrderItem.serviceOrder.medicalVisit', fn ($visit) => $visit->where('patient_id', $patient->id))
            ->findOrFail($result);
    }

    // Kiểm tra quyền sở hữu trước khi mở PDF đơn thuốc, kể cả khi truy cập trực tiếp URL.
    public function prescriptionDocument(Request $request, int $prescription): StreamedResponse
    {
        $patient = $request->user()->patient;
        abort_unless($patient && $patient->status === 'ACTIVE', 404);

        $record = PatientClinicalRecords::restrict(Prescription::query(), 'prescriptions')
            ->whereKey($prescription)
            ->whereHas('medicalVisit', fn ($visit) => $visit
                ->where('patient_id', $patient->id))
            ->firstOrFail();

        $this->auditDownload($request, 'Prescription', $record->id, 'prescription_pdf');
        return app(ClinicalDocument::class)->response($record->prescription_pdf_path, 'prescriptions/'.$record->id, 'pdf');
    }
    // Ghi nhật ký truy cập tệp kết quả hoặc đơn thuốc của bệnh nhân.
    private function auditDownload(Request $request, string $entity, int $id, string $type): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->id,
            'role_name_snapshot' => 'Patient',
            'action' => 'PATIENT_DOCUMENT_DOWNLOADED',
            'entity_type' => $entity,
            'entity_id' => $id,
            'entity_business_code' => null,
            'old_values' => null,
            'new_values' => json_encode(['document_type' => $type], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'description' => 'Bệnh nhân đã truy cập tài liệu thuộc hồ sơ của mình.',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'performed_at' => now(),
            'created_at' => now(),
        ]);
    }
}
