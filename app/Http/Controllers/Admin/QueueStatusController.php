<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateQueueStatusRequest;
use App\Models\QueueStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QueueStatusController extends Controller
{
    public function index(Request $request, StatusSettingsController $settings): \Illuminate\View\View
    {
        return $settings->index($request, 'queue');
    }

    public function show(
        QueueStatus $queueStatus
    ): View {
        $queueStatus->loadCount(
            'queues'
        );

        return view(
            'admin.queue-statuses.show',
            compact('queueStatus')
        );
    }

    public function edit(
        QueueStatus $queueStatus
    ): View {
        return view(
            'admin.queue-statuses.edit',
            compact('queueStatus')
        );
    }

    public function update(
        UpdateQueueStatusRequest $request,
        QueueStatus $queueStatus
    ): RedirectResponse {
        $data = $request->validated();

        $queueStatus->update([
            'description' => $data['description'] ?? null,

            'process_order' => $data['process_order'],

            'allows_transition' => $data['allows_transition'],

            'is_active' => $data['is_active'],
        ]);

        return redirect()
            ->route(
                'admin.queue-statuses.show',
                $queueStatus
            )
            ->with(
                'success',
                'Cập nhật trạng thái hàng đợi thành công.'
            );
    }
}
