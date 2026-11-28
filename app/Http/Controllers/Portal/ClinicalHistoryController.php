<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreMeasurementRequest;
use App\Models\PersonalHealthRecord;
use Illuminate\Http\Request;

class ClinicalHistoryController extends Controller
{
    public function store(StoreMeasurementRequest $request)
    {
        $patient = $request->user()->patient;
        abort_unless($patient && $patient->status === 'ACTIVE', 404);
        $data = PersonalHealthRecord::measurementData($request->validated(), $patient);
        PersonalHealthRecord::create([...$data, 'notes' => null, 'patient_entered' => true, 'patient_notes' => $data['notes']]);

        return to_route('patient.health-history')->with('success', 'Đã lưu lần đo sức khỏe của bạn.');
    }

    public function index(Request $request)
    {
        // Chỉ lấy hồ sơ gắn với tài khoản bệnh nhân hiện tại.
        $patient = $request->user()->patient;
        abort_unless($patient && $patient->status === 'ACTIVE', 404);

        // Lấy chỉ số theo thời gian ghi nhận, mới nhất trước; không lấy ghi chú nội bộ.
        // withQueryString giữ các tham số trang còn lại khi chuyển trang.
        $healthRecords = $patient->healthRecords()
            ->select([
                'id', 'patient_id', 'patient_entered', 'patient_notes', 'height_cm', 'weight_kg', 'bmi',
                'systolic_blood_pressure', 'diastolic_blood_pressure', 'heart_rate',
                'body_temperature', 'spo2', 'respiratory_rate', 'blood_glucose', 'recorded_at',
            ])
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'health_page')->withQueryString();

        return view('portal.clinical.history', compact('healthRecords'));
    }
}
