<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePersonalHealthRecordRequest;
use App\Http\Requests\Admin\UpdatePersonalHealthRecordRequest;
use App\Models\Patient;
use App\Models\PersonalHealthRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PersonalHealthRecordController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $patientId = $request->query('patient_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $request->validate([
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $records = PersonalHealthRecord::query()
            ->with('patient')
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('patient', function ($patientQuery) use ($search) {
                    $patientQuery
                        ->where('patient_code', 'like', '%'.$search.'%')
                        ->orWhere('full_name', 'like', '%'.$search.'%')
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where(
                                'phone',
                                'like',
                                '%'.$search.'%'
                            );
                        });
                });
            })
            ->when(
                filled($patientId),
                fn ($query) => $query->where('patient_id', $patientId)
            )
            ->when(
                filled($dateFrom),
                fn ($query) => $query->whereDate('recorded_at', '>=', $dateFrom)
            )
            ->when(
                filled($dateTo),
                fn ($query) => $query->whereDate('recorded_at', '<=', $dateTo)
            )
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.personal-health-records.index', compact(
            'records',
            'search',
            'patientId',
            'dateFrom',
            'dateTo'
        ));
    }

    public function create(Request $request)
    {
        $patientId = $request->query('patient_id');

        $selectedPatient = null;

        if (filled($patientId)) {
            $selectedPatient = Patient::query()->findOrFail($patientId);
        }

        $patients = Patient::query()
            ->orderBy('patient_code')
            ->get(['id', 'patient_code', 'full_name', 'status']);

        return view('admin.personal-health-records.create', compact(
            'patients',
            'selectedPatient'
        ));
    }

    public function store(StorePersonalHealthRecordRequest $request)
    {
        $data = $request->validated();

        $record = DB::transaction(function () use ($data) {
            $patient = Patient::query()
                ->findOrFail($data['patient_id']);

            if ($patient->status !== 'ACTIVE') {
                throw ValidationException::withMessages([
                    'patient_id' => 'Hồ sơ bệnh nhân đã ngừng hoạt động nên chưa thể thêm lần đo mới.',
                ]);
            }

            return PersonalHealthRecord::create(
                PersonalHealthRecord::measurementData($data, $patient)
            );
        });

        return redirect()
            ->route('admin.personal-health-records.show', $record)
            ->with('success', 'Đã lưu lần đo chỉ số sức khỏe.');
    }

    public function show(PersonalHealthRecord $personalHealthRecord)
    {
        $personalHealthRecord->load('patient.user');

        return view('admin.personal-health-records.show', [
            'record' => $personalHealthRecord,
        ]);
    }

    public function edit(PersonalHealthRecord $personalHealthRecord)
    {
        $personalHealthRecord->load('patient');

        return view('admin.personal-health-records.edit', [
            'record' => $personalHealthRecord,
        ]);
    }

    public function update(
        UpdatePersonalHealthRecordRequest $request,
        PersonalHealthRecord $personalHealthRecord
    ) {
        $data = $request->validated();

        DB::transaction(function () use ($personalHealthRecord, $data) {
            $record = PersonalHealthRecord::query()
                ->lockForUpdate()
                ->findOrFail($personalHealthRecord->id);

            $patient = Patient::query()
                ->findOrFail($record->patient_id);

            /*
             * Giữ nguyên bệnh nhân sở hữu bản ghi.
             * Chỉ cập nhật các chỉ số và thời gian ghi nhận.
             */
            $record->update(
                PersonalHealthRecord::measurementData($data, $patient)
            );
        });

        return redirect()
            ->route('admin.personal-health-records.show', $personalHealthRecord)
            ->with('success', 'Đã cập nhật các chỉ số của lần đo.');
    }
}
