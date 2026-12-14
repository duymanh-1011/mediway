<aside class="admin-sidebar" id="admin-sidebar" aria-label="Điều hướng quản trị" tabindex="-1">

    <div class="sidebar-brand">
        <button type="button" class="admin-sidebar-close" data-sidebar-close aria-label="Đóng thanh điều hướng" title="Đóng thanh điều hướng">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>

        <a class="sidebar-brand-title" href="{{ route('admin.dashboard') }}">Mediway</a>

        <div class="sidebar-brand-subtitle">
            Hệ thống quản lý bệnh viện
        </div>

    </div>


    @php
        $sections = [
            'Tổng quan' => [
                ['Bảng điều khiển', 'dashboard', ['dashboard']],
            ],
            'Hệ thống' => [
                ['Tài khoản', 'users.index', ['users.*']],
                ['Vai trò', 'roles.index', ['roles.*']],
                ['Quản trị viên', 'administrators.index', ['administrators.*']],
                ['Nhật ký hoạt động', 'audit-logs.index', ['audit-logs.*']],
                ['Cấu hình trạng thái', 'status-settings.index', [
                    'status-settings.*', 'appointment-statuses.*', 'visit-statuses.*', 'queue-statuses.*',
                    'service-statuses.*', 'payment-statuses.*',
                ]],
            ],
            'Nhân sự & bệnh nhân' => [
                ['Bệnh nhân', 'patients.index', ['patients.*', 'patient-medical-history.*', 'personal-health-records.*']],
                ['Bác sĩ', 'doctors.index', ['doctors.*']],
                ['Nhân viên', 'employees.index', ['employees.*']],
            ],
            'Danh mục' => [
                ['Chuyên khoa', 'specialties.index', ['specialties.*']],
                ['Phòng khám', 'examination-rooms.index', ['examination-rooms.*']],
                ['Nhóm dịch vụ y tế', 'service-groups.index', ['service-groups.*', 'medical-services.*']],
                ['Mẫu phiếu kết quả', 'service-result-templates.index', ['service-result-templates.*']],
                ['Nhóm bệnh', 'disease-groups.index', ['disease-groups.*', 'diseases.*']],
                ['Thuốc', 'medicines.index', ['medicines.*']],
            ],
            'Lịch và đặt khám' => [
                ['Lịch làm việc bác sĩ', 'doctor-schedules.month.index', ['doctor-schedules.*']],
                ['Lịch hẹn', 'appointments.index', ['appointments.*']],
            ],
            'Vận hành khám' => [
                ['Lượt khám', 'visits.index', ['visits.*', 'clinical-notes.*', 'diagnoses.*', 'conclusions.*', 'prescriptions.*']],
                ['Hàng đợi phòng khám', 'queues.index', ['queues.*']],
            ],
            'Dịch vụ' => [
                ['Chỉ định dịch vụ', 'service-orders.index', ['service-orders.*', 'service-order-items.*', 'service-results.*']],
            ],
            'Thanh toán' => [
                ['Cấu hình phí khám', 'payments.examination-fee.edit', ['payments.examination-fee.*']],
                ['Khoản phải thanh toán', 'payables.index', ['payables.*']],
                ['Giao dịch thanh toán', 'payment-transactions.index', ['payment-transactions.*']],
            ],
        ];
    @endphp

    <nav class="sidebar-nav">
        @foreach ($sections as $title => $links)
            <div class="sidebar-section">
                <div class="sidebar-section-title">{{ $title }}</div>
                @foreach ($links as [$label, $routeName, $patterns])
                    @php($active = request()->routeIs(...array_map(fn ($pattern) => 'admin.'.$pattern, $patterns)))
                    <a href="{{ route('admin.'.$routeName) }}" @class(['sidebar-link', 'active' => $active])
                        @if (request()->routeIs('admin.'.$routeName)) aria-current="page" @endif>
                        <span class="sidebar-link-dot"></span>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

</aside>
