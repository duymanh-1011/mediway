<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentStatus;
use App\Models\PaymentStatus;
use App\Models\QueueStatus;
use App\Models\ServiceStatus;
use App\Models\VisitStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatusSettingsController extends Controller
{
    private const GROUPS = [
        'appointment' => ['Lịch hẹn', AppointmentStatus::class],
        'visit' => ['Lượt khám', VisitStatus::class],
        'queue' => ['Hàng đợi', QueueStatus::class],
        'service' => ['Dịch vụ', ServiceStatus::class],
        'payment' => ['Thanh toán', PaymentStatus::class],
    ];

    public function index(Request $request, ?string $legacyGroup = null): View
    {
        $group = $legacyGroup ?? $request->query('group', 'appointment');
        if (! isset(self::GROUPS[$group])) {
            $group = 'appointment';
        }
        [$label, $model] = self::GROUPS[$group];
        $groups = array_map(fn ($definition) => $definition[0], self::GROUPS);
        $permissionField = $group === 'payment' ? 'allows_service_execution' : 'allows_transition';
        $statusContext = in_array($group, ['service', 'payment'], true) ? $group : null;
        $search = trim((string) ($request->query('q') ?? $request->query('search') ?? $request->query('keyword')));
        $active = $request->query('is_active');
        $permission = $request->query('permission') ?? $request->query('allows_transition');

        $total = $model::count();
        $activeCount = $model::query()->where('is_active', true)->count();
        $statuses = $model::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%")))
            ->when(in_array($active, ['0', '1'], true), fn ($query) => $query->where('is_active', (bool) $active))
            ->when(in_array($permission, ['0', '1'], true), fn ($query) => $query->where($permissionField, (bool) $permission))
            ->orderBy('process_order')->orderBy('id')->paginate(15)
            ->withPath(route('admin.status-settings.index'))
            ->appends(['group' => $group, 'q' => $search, 'is_active' => $active, 'permission' => $permission]);

        return view('admin.status-settings.index', compact(
            'group', 'groups', 'label', 'statuses', 'permissionField', 'statusContext',
            'search', 'active', 'permission', 'total', 'activeCount',
        ));
    }
}
