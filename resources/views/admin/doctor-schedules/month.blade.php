@extends('admin.layouts.app')

@section('title', 'Lịch tháng của bác sĩ')

@section('breadcrumb')
    <a href="{{ route('admin.doctor-schedules.month.index') }}">Lịch làm việc bác sĩ</a>
    <span aria-hidden="true">/</span>
    <strong aria-current="page">Lịch tháng</strong>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Lịch làm việc · {{ $doctor->full_name }}</h1>
            <p class="page-description">@include('admin.layouts.partials.record-code', ['code' => $doctor->doctor_code]){{ $doctor->specialty ? ' · '.$doctor->specialty->name : '' }}</p>
        </div>
        <div class="header-actions">
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.doctor-schedules.month.index', ['month' => $month]) }}">Danh sách bác sĩ</a>
        </div>
    </div>

    <section class="admin-card">
        <form class="admin-filter-form" data-filter-fields="1" method="GET" action="{{ route('admin.doctor-schedules.month.show', $doctor) }}">
            <div class="admin-filter-field">
                <label for="month">Tháng làm việc</label>
                <input id="month" name="month" type="month" value="{{ $month }}" required>
            </div>
            <div class="admin-filter-actions"><button type="submit" class="admin-btn admin-btn-primary">Xem tháng</button></div>
        </form>
    </section>

    <section class="card admin-list-panel">
        @include('admin.layouts.partials.list-heading', ['listTitle' => 'Phân công theo ngày'])
        <div class="admin-list-table-wrap">
            <table class="admin-table admin-list-table schedule-month-table" data-mobile-records>
                <thead><tr><th scope="col">Ngày</th><th scope="col">Ca sáng</th><th scope="col">Ca chiều</th></tr></thead>
                <tbody>
                    @foreach($days as $date => $day)
                        <tr>
                            <td>
                                <span class="whitespace-nowrap font-semibold">{{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</span>
                                @foreach($day['legacy_schedules'] as $savedSchedule)
                                    <div class="mt-1">
                                        <a href="{{ route('admin.doctor-schedules.show', $savedSchedule) }}" class="admin-btn admin-btn-detail">
                                            {{ substr($savedSchedule->start_time, 0, 5) }}–{{ substr($savedSchedule->end_time, 0, 5) }}
                                        </a>
                                        @if($savedSchedule->examinationRoom)
                                            <span class="schedule-shift-room">{{ $savedSchedule->examinationRoom->name }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            @foreach($day['shifts'] as $code => $cell)
                                <td>
                                    @php
                                        $prefix = 'shift-'.$date.'-'.$code;
                                        $room = $cell['schedule']?->examinationRoom;
                                    @endphp
                                    <details>
                                        <summary class="cursor-pointer">
                                            <span class="admin-badge {{ ['WORKING' => 'admin-badge-success', 'OFF' => 'admin-badge-warning', 'UNCONFIGURED' => 'admin-badge-neutral'][$cell['state']] }}">{{ ['WORKING' => 'Làm việc', 'OFF' => 'Nghỉ', 'UNCONFIGURED' => 'Chưa cấu hình'][$cell['state']] }}</span>
                                            @if($cell['state'] === 'WORKING' && $room)
                                                <span class="schedule-shift-room">{{ $room->room_code }} · {{ $room->name }}</span>
                                            @endif
                                        </summary>
                                        <p class="my-2">{{ substr($cell['start'], 0, 5) }}–{{ substr($cell['end'], 0, 5) }}</p>
                                        @if($cell['state'] === 'WORKING')
                                            <p class="my-2"><a href="{{ route('admin.doctor-schedules.show', $cell['schedule']) }}">Xem khung giờ và lượt đăng ký</a></p>
                                        @endif
                                        <form method="POST" action="{{ route('admin.doctor-schedules.month.update', $doctor) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="date" value="{{ $date }}">
                                            <input type="hidden" name="shift" value="{{ $code }}">
                                            <input type="hidden" name="revision" value="{{ $cell['revision'] }}">
                                            <div class="form-group"><label for="{{ $prefix }}-state">Trạng thái</label>
                                            <select id="{{ $prefix }}-state" name="state" required>
                                                <option value="" @selected($cell['state'] === 'UNCONFIGURED') disabled>Chọn trạng thái</option>
                                                <option value="WORKING" @selected($cell['state'] === 'WORKING')>Làm việc</option>
                                                <option value="OFF" @selected($cell['state'] === 'OFF')>Nghỉ</option>
                                            </select></div>
                                            <div class="form-group">
                                                <label for="{{ $prefix }}-room">Phòng khám</label>
                                                <select id="{{ $prefix }}-room" name="room_id" data-month-room data-lookup-native>
                                                    <option value="">Chọn phòng</option>
                                                    @foreach($rooms as $availableRoom)
                                                        <option value="{{ $availableRoom->id }}" @selected($room?->id === $availableRoom->id)>
                                                            {{ $availableRoom->room_code }} · {{ $availableRoom->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <button type="submit" class="btn btn-primary">Lưu ca</button>
                                        </form>
                                    </details>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
