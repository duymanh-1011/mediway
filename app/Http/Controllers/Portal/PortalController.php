<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\ExaminationRoomQueue;
use App\Models\Payable;
use App\Models\ServiceResult;
use App\Models\VisitConclusion;
use App\Models\Prescription;
use App\Models\AuditLog;
use App\Models\Patient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortalController extends Controller
{
    public function placeholder(Request $request)
    {
        $patient = $request->user()?->patient;
        abort_unless($patient && $request->user()->canAccessPortal(), 403);

        return response()->view('portal.home', compact('patient'))->header('Cache-Control', 'private, no-store');
    }

    public function appointments(Request $request)
    {
        $patient = $request->user()?->patient;
        abort_unless($patient && $request->user()->canAccessPortal(), 403);
        $appointment = null;
        $unavailable = false;

        try {
            $appointment = $patient->appointments()
                ->select('appointments.*')
                ->join('appointment_time_slots', 'appointment_time_slots.id', '=', 'appointments.appointment_time_slot_id')
                ->join('doctor_schedules', 'doctor_schedules.id', '=', 'appointment_time_slots.doctor_schedule_id')
                ->whereHas('appointmentStatus', fn ($q) => $q->whereIn('name', ['BOOKED', 'CHECKED_IN', 'IN_EXAMINATION']))
                ->where(fn ($q) => $q->whereDate('appointment_date', '>', today())
                    ->orWhere(fn ($q) => $q->whereDate('appointment_date', today())->where(fn ($q) => $q
                        ->whereHas('appointmentStatus', fn ($status) => $status->whereIn('name', ['CHECKED_IN', 'IN_EXAMINATION']))
                        ->orWhere('doctor_schedules.end_time', '>', now()->format('H:i:s')))))
                ->orderBy('appointment_date')->orderBy('appointment_time_slots.start_time')->orderBy('appointments.id')
                ->with(['appointmentStatus', 'appointmentTimeSlot', 'doctor', 'specialty', 'examinationRoom'])->first();
        } catch (QueryException $e) {
            report($e);
            $appointment = null;
            $unavailable = true;
        }

        return response()->view('portal.appointments', compact('appointment', 'unavailable', 'patient'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function notifications(Request $request)
    {
        $categories = ['tat-ca' => 'Tất cả', 'he-thong' => 'Hệ thống', 'lich-hen' => 'Lịch hẹn', 'kham-benh' => 'Khám bệnh', 'ket-qua' => 'Kết quả', 'thanh-toan' => 'Thanh toán'];
        $category = $request->query('danh-muc', 'tat-ca');
        $category = is_string($category) && array_key_exists($category, $categories) ? $category : 'tat-ca';
        if ($request->expectsJson()) $category = 'tat-ca';
        $patient = $request->user()->patient;
        $events = $this->notificationItems($patient, $category);
        $inbox = DB::table('patient_notification_inbox')->where('patient_id', $patient->id);
        $known = (clone $inbox)->whereIn('event_key', $events->pluck('key'))->pluck('event_key')->flip();
        $new = $events->reject(fn ($event) => $known->has($event['key']));
        if ($new->isNotEmpty()) {
            $previouslyRead = AuditLog::where('user_id', $request->user()->id)->where('action', 'PATIENT_NOTIFICATION_READ')
                ->where('entity_type', 'patient_notification')->where('entity_id', $patient->id)
                ->whereIn('entity_business_code', $new->pluck('key'))->pluck('performed_at', 'entity_business_code');
            $inbox->insertOrIgnore($new->map(fn ($event) => [
                'patient_id' => $patient->id, 'event_key' => $event['key'], 'title' => $event['title'],
                'category' => $event['category'], 'description' => $event['description'],
                'target_path' => Str::after($event['url'], url('/')),
                'occurred_at' => $event['time'] ?? now(), 'read_at' => $previouslyRead->get($event['key']),
            ])->values()->all());
        }

        $inbox->whereNull('deleted_at');
        if ($request->expectsJson()) {
            $inbox->whereNull('read_at');
            $unread = (clone $inbox)->orderByDesc('occurred_at')->orderByDesc('id')
                ->limit(50)->get(['event_key as key', 'title', 'category']);
            $calls = $events->filter(fn ($event) => isset($event['call']));
            $callKeys = (clone $inbox)->whereIn('event_key', $calls->pluck('key'))->pluck('event_key')->flip();
            $call = $calls->first(fn ($event) => $callKeys->has($event['key']));
            return response()->json([
                'count' => $inbox->count(), 'unread' => $unread,
                'active_call' => $call ? [...$call['call'], 'key' => $call['key']] : null,
            ])->header('Cache-Control', 'private, no-store');
        }
        $items = $inbox->when($category !== 'tat-ca', fn ($q) => $q->where('category', $categories[$category]))
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('occurred_at')->orderByDesc('id')
            ->paginate(50)->withQueryString();

        return response()->view('portal.notifications', compact('categories', 'category', 'items'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function inboxItem(Request $request)
    {
        $key = $request->validate(['notification_key' => ['required', 'string', 'regex:/^[a-f0-9]{60}$/']])['notification_key'];
        return DB::table('patient_notification_inbox')
            ->where('patient_id', $request->user()->patient->id)->where('event_key', $key)->whereNull('deleted_at');
    }

    public function openNotification(Request $request)
    {
        $item = $this->inboxItem($request);
        $target = DB::transaction(function () use ($item, $request) {
            $notification = (clone $item)->lockForUpdate()->first();
            abort_unless($notification, 404);
            if ($notification->read_at === null) {
                $item->update(['read_at' => now()]);
                AuditLog::create([
                    'user_id' => $request->user()->id, 'role_name_snapshot' => 'Patient',
                    'action' => 'PATIENT_NOTIFICATION_READ', 'entity_type' => 'patient_notification',
                    'entity_id' => $notification->patient_id, 'entity_business_code' => $notification->event_key,
                    'description' => 'Bệnh nhân đã đọc thông báo.', 'performed_at' => now(),
                    'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
                ]);
            }
            return $notification->target_path;
        }, 3);
        if (preg_match('/#khoan-thu-(\d+)$/', $target, $match)) {
            $fee = Payable::whereHas('medicalVisit', fn ($q) => $q->where('patient_id', $request->user()->patient->id))
                ->with('paymentStatus')->find($match[1]);
            if ($fee && in_array($fee->paymentStatus?->name, ['PAID', 'CANCELLED'], true)) {
                return to_route('patient.results.visit', ['visit' => $fee->medical_visit_id,
                    'tab' => $fee->paymentStatus->name === 'PAID' ? 'vien-phi' : 'tong-quan']);
            }
        }

        return redirect()->to($target);
    }

    public function deleteNotification(Request $request)
    {
        abort_unless($this->inboxItem($request)->update(['deleted_at' => now()]), 404);

        return back()->with('success', 'Đã xóa thông báo.');
    }

    private function notificationItems(Patient $patient, string $category): Collection
    {
        $items = collect();

        if (in_array($category, ['tat-ca', 'lich-hen'], true)) {
            $appointments = Appointment::where('patient_id', $patient->id)->with(['appointmentStatus', 'appointmentTimeSlot'])
                ->orderByDesc('updated_at')->limit(20)->get();
            foreach ($appointments as $appointment) {
                $items->push(['key' => $this->notificationKey('appointment', $appointment->id, $appointment->updated_at.'|'.$appointment->displayStatus()), 'category' => 'Lịch hẹn', 'title' => 'Lịch hẹn '.$appointment->appointment_code,
                    'description' => \App\Models\AdminDisplay::label($appointment->displayStatus()),
                    'time' => $appointment->updated_at, 'url' => route('patient.appointments.show', $appointment)]);
            }
        }
        if (in_array($category, ['tat-ca', 'kham-benh'], true)) {
            $queues = ExaminationRoomQueue::whereHas('medicalVisit', fn ($q) => $q->where('patient_id', $patient->id))
                ->whereHas('status', fn ($q) => $q->where('name', 'CALLED'))
                ->whereNotNull('called_at')->with('medicalVisit.examinationRoom')->orderByDesc('called_at')->limit(20)->get();
            foreach ($queues as $queue) {
                $room = $queue->medicalVisit?->examinationRoom?->name;
                $message = $room ? 'Vui lòng đến '.$room.' theo hướng dẫn.' : 'Vui lòng kiểm tra hàng đợi và đến phòng khám theo hướng dẫn.';
                $items->push(['key' => $this->notificationKey('queue', $queue->id, $queue->called_at.'|'.$queue->call_count), 'call' => ['message' => $message, 'url' => route('patient.queues.index')], 'category' => 'Khám bệnh', 'title' => 'Đã đến lượt khám',
                    'description' => $message,
                    'time' => $queue->called_at, 'url' => route('patient.queues.index')]);
            }
        }
        if (in_array($category, ['tat-ca', 'ket-qua'], true)) {
            $results = \App\Support\Portal\PatientClinicalRecords::restrict(ServiceResult::query(), 'service_results')
                ->whereHas('serviceOrderItem.serviceOrder.medicalVisit', fn ($q) => $q->where('patient_id', $patient->id))
                ->where(fn ($q) => $q->whereNotNull('result_summary')->orWhereNotNull('result_conclusion')
                    ->orWhereNotNull('result_parameters')->orWhereNotNull('technical_details')->orWhereNotNull('template_values')->orWhereNotNull('result_pdf_path')->orWhereNotNull('result_image_path'))
                ->with(['serviceOrderItem.medicalService', 'serviceOrderItem.serviceOrder'])->orderByDesc('updated_at')->limit(20)->get();
            foreach ($results as $result) {
                if (! $result->hasContent()) {
                    continue;
                }
                $items->push(['key' => $this->notificationKey('result', $result->id, $result->updated_at), 'category' => 'Kết quả', 'title' => 'Có kết quả dịch vụ',
                    'description' => $result->serviceOrderItem?->medicalService?->name ?? 'Kết quả khám bệnh',
                    'time' => $result->serviceOrderItem->completed_at ?? $result->resulted_at ?? $result->updated_at,
                    'url' => route('patient.results.visit', ['visit' => $result->serviceOrderItem->serviceOrder->medical_visit_id, 'tab' => 'dich-vu', 'dich-vu' => $result->service_order_item_id]).'#dich-vu-'.$result->service_order_item_id]);
            }
            $conclusions = VisitConclusion::whereHas('medicalVisit', fn ($q) => $q->where('patient_id', $patient->id))
                ->orderByDesc('concluded_at')->limit(20)->get();
            foreach ($conclusions as $conclusion) {
                $items->push(['key' => $this->notificationKey('conclusion', $conclusion->id, $conclusion->updated_at), 'category' => 'Kết quả', 'title' => 'Có kết luận khám bệnh',
                    'description' => 'Bạn có thể xem kết luận trong kết quả khám bệnh.',
                    'time' => $conclusion->concluded_at ?? $conclusion->created_at, 'url' => route('patient.results.visit', $conclusion->medical_visit_id).'#ket-luan']);
            }
            $prescriptions = \App\Support\Portal\PatientClinicalRecords::restrict(Prescription::query(), 'prescriptions')
                ->whereHas('medicalVisit', fn ($q) => $q->where('patient_id', $patient->id))
                ->where('status', 'ACTIVE')->orderByDesc('prescribed_at')->limit(20)->get();
            foreach ($prescriptions as $prescription) {
                $items->push(['key' => $this->notificationKey('prescription', $prescription->id, $prescription->updated_at), 'category' => 'Kết quả', 'title' => 'Có đơn thuốc',
                    'description' => 'Đơn thuốc '.$prescription->prescription_code,
                    'time' => $prescription->prescribed_at ?? $prescription->created_at, 'url' => route('patient.prescriptions.show', $prescription->id)]);
            }
            // Nhắc chọn mua một lần khi lượt đã hoàn tất và chưa có khoản thu còn hiệu lực.
            $purchases = Prescription::where('status', 'ACTIVE')
                ->whereHas('medicalVisit', fn ($q) => $q->where('patient_id', $patient->id)->whereHas('status', fn ($s) => $s->where('name', 'COMPLETED')))
                ->whereDoesntHave('payables', fn ($q) => $q->whereDoesntHave('paymentStatus', fn ($s) => $s->where('name', 'CANCELLED')))
                ->with('medicalVisit')->orderByDesc('updated_at')->limit(20)->get();
            foreach ($purchases as $prescription) {
                $visit = $prescription->medicalVisit;
                $items->push(['key' => $this->notificationKey('prescription-purchase', $prescription->id, $visit->examination_ended_at ?? $visit->id),
                    'category' => 'Kết quả', 'title' => 'Lựa chọn mua thuốc tại bệnh viện',
                    'description' => 'Lượt khám đã hoàn tất. Xem lựa chọn mua thuốc theo đơn '.$prescription->prescription_code.'.',
                    'time' => $visit->examination_ended_at ?? $prescription->updated_at,
                    'url' => route('patient.prescriptions.purchase.show', $prescription->id)]);
            }
        }
        if (in_array($category, ['tat-ca', 'thanh-toan'], true)) {
            $payables = Payable::whereHas('medicalVisit', fn ($q) => $q->where('patient_id', $patient->id))
                ->outstandingForPatient()
                ->orderByDesc('generated_at')->limit(20)->get();
            foreach ($payables as $payable) {
                $items->push(['key' => $this->notificationKey('payable', $payable->id, $payable->updated_at), 'category' => 'Thanh toán', 'title' => 'Khoản cần thanh toán',
                    'description' => $payable->payable_code.' · '.number_format((float) $payable->amount, 0, ',', '.').' đ',
                    'time' => $payable->generated_at ?? $payable->created_at, 'url' => route('patient.payments.index').'#khoan-thu-'.$payable->id]);
            }
        }

        return $items->sortByDesc(fn ($item) => $item['time']?->timestamp ?? 0)->values();
    }

    private function notificationKey(string $type, int $id, mixed $version): string
    {
        return substr(hash('sha256', $type.'|'.$id.'|'.(string) $version), 0, 60);
    }
}
