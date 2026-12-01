<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateServiceStatusRequest;
use App\Models\ServiceStatus;
use Illuminate\Http\Request;

class ServiceStatusController extends Controller
{
    /**
     * Danh sách trạng thái dịch vụ.
     */
    public function index(Request $request, StatusSettingsController $settings): \Illuminate\View\View
    {
        return $settings->index($request, 'service');
    }

    public function show(int $id)
    {
        $status = ServiceStatus::findOrFail($id);

        return view(
            'admin.service-statuses.show',
            compact('status')
        );
    }

    /**
     * Form sửa trạng thái dịch vụ.
     */
    public function edit(int $id)
    {
        $status = ServiceStatus::findOrFail($id);

        return view(
            'admin.service-statuses.edit',
            compact('status')
        );
    }

    /**
     * Cập nhật trạng thái dịch vụ.
     */
    public function update(
        UpdateServiceStatusRequest $request,
        int $id
    ) {
        $status = ServiceStatus::findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | Dữ liệu đã được validation trong FormRequest
        |--------------------------------------------------------------------------
        |
        | Không nhận:
        | - name
        | - process_order
        |
        | Vì vậy dù gửi request thủ công cũng không cập nhật
        | được hai trường này.
        |
        */
        $validated = $request->validated();

        $status->update([
            'description' => $validated['description'] ?? null,

            'allows_transition' => $validated['allows_transition'],

            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route(
                'admin.service-statuses.show',
                $status->id
            )
            ->with(
                'success',
                'Cập nhật trạng thái dịch vụ thành công.'
            );
    }
}
