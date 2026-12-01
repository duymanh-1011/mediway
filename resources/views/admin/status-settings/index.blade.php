@extends('admin.layouts.app')
@section('admin-page', 'status-settings-index')
@section('title', 'Cấu hình trạng thái - Mediway')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Bảng điều khiển</a>
    <span aria-hidden="true">/</span>
    <strong aria-current="page">Cấu hình trạng thái</strong>
@endsection

@section('content')
    <div class="admin-page-header">
        <div><h1>Cấu hình trạng thái</h1><p class="page-description">Quản lý trạng thái theo từng quy trình.</p></div>
    </div>
    <nav class="admin-tabs admin-status-tabs" aria-label="Nhóm trạng thái">
        @foreach ($groups as $key => $groupLabel)
            <a href="{{ route('admin.status-settings.index', ['group' => $key]) }}" @class(['active' => $group === $key])
                @if ($group === $key) aria-current="page" @endif>{{ $groupLabel }}</a>
        @endforeach
    </nav>
    <div class="stats-grid admin-status-stats">
        <div class="stat-card"><div class="stat-label">Tổng trạng thái</div><div class="stat-value">{{ $total }}</div></div>
        <div class="stat-card"><div class="stat-label">Đang hoạt động</div><div class="stat-value success">{{ $activeCount }}</div></div>
        <div class="stat-card"><div class="stat-label">Ngừng hoạt động</div><div class="stat-value danger">{{ $total - $activeCount }}</div></div>
    </div>
    @component('admin.layouts.partials.filter-panel', [
        'title' => 'Bộ lọc trạng thái '.mb_strtolower($label),
        'description' => 'Lọc theo tên, mô tả, trạng thái sử dụng và quyền xử lý.',
    ])
        <form method="get" action="{{ route('admin.status-settings.index') }}" class="admin-filter-form" data-filter-fields="3">
            <input type="hidden" name="group" value="{{ $group }}">
            <div class="admin-filter-field">
                <label for="status-query">Tìm kiếm</label>
                <input id="status-query" name="q" value="{{ $search }}" placeholder="Tên hoặc mô tả trạng thái">
            </div>
            <div class="admin-filter-field">
                <label for="status-active">Trạng thái</label>
                <select id="status-active" name="is_active">
                    <option value="">Tất cả trạng thái</option>
                    <option value="1" @selected($active === '1')>Đang hoạt động</option>
                    <option value="0" @selected($active === '0')>Ngừng hoạt động</option>
                </select>
            </div>
            <div class="admin-filter-field">
                <label for="status-permission">{{ $group === 'payment' ? 'Thực hiện dịch vụ' : 'Chuyển trạng thái' }}</label>
                <select id="status-permission" name="permission">
                    <option value="">Tất cả</option>
                    <option value="1" @selected($permission === '1')>Cho phép</option>
                    <option value="0" @selected($permission === '0')>Không cho phép</option>
                </select>
            </div>
            @include('admin.layouts.partials.filter-actions', ['resetUrl' => route('admin.status-settings.index', ['group' => $group])])
        </form>
    @endcomponent

    @include('admin.layouts.partials.status-list', [
        'listTitle' => 'Danh sách trạng thái '.mb_strtolower($label),
        'statusRows' => $statuses,
        'statusRoute' => 'admin.'.$group.'-statuses',
        'permissionField' => $permissionField,
        'statusContext' => $statusContext,
    ])
@endsection
