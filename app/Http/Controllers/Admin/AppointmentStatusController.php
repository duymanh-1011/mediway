<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAppointmentStatusRequest;
use App\Models\AppointmentStatus;
use Illuminate\Http\Request;

class AppointmentStatusController extends Controller
{
    public function index(Request $request, StatusSettingsController $settings): \Illuminate\View\View
    {
        return $settings->index($request, 'appointment');
    }

    public function show(
        AppointmentStatus $appointmentStatus
    ) {
        return view(
            'admin.appointment-statuses.show',
            compact('appointmentStatus')
        );
    }

    public function edit(
        AppointmentStatus $appointmentStatus
    ) {
        return view(
            'admin.appointment-statuses.edit',
            compact('appointmentStatus')
        );
    }

    public function update(
        UpdateAppointmentStatusRequest $request,
        AppointmentStatus $appointmentStatus
    ) {
        $data =
            $request->validated();

        $data['allows_transition'] =
            $request->boolean(
                'allows_transition'
            );

        $data['is_active'] =
            $request->boolean(
                'is_active'
            );

        $appointmentStatus->update(
            $data
        );

        return redirect()
            ->route(
                'admin.appointment-statuses.show',
                $appointmentStatus
            )
            ->with(
                'success',
                'Cập nhật trạng thái lịch hẹn thành công.'
            );
    }
}
