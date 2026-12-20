@extends('portal.layouts.app')
@section('title', 'Lịch khám - Mediway')
@section('content')
<link rel="stylesheet" href="{{ asset('css/patient-appointments.css') }}">
<link rel="stylesheet" href="{{ asset('css/appointment-no-show-warning.css') }}">
<section class="appointment-page">
    <div class="portal-shell">
        <a class="appointment-back portal-back" href="{{ route('patient.home') }}"><span aria-hidden="true">←</span> Quay lại tài khoản</a>
        <header class="appointment-heading">
            <div><p class="portal-eyebrow">TÀI KHOẢN BỆNH NHÂN</p><h1>Lịch khám của bạn</h1><p>Theo dõi thông tin lịch hẹn tại Mediway.</p></div>
            <div class="appointment-actions"><x-portal.button variant="primary" :href="route('patient.doctors.index')">Đặt lịch khám</x-portal.button><x-portal.button variant="secondary" :href="route('patient.appointments.index')">Xem tất cả lịch hẹn</x-portal.button></div>
        </header>
        @if ($unavailable)
            <x-portal.alert type="error">Không thể tải thông tin khám lúc này. Vui lòng thử lại sau hoặc liên hệ hỗ trợ.</x-portal.alert>
        @else
            @php
                $isUpcomingBooked = $appointment?->appointmentStatus?->name === 'BOOKED';
                $upcomingCancelProblem = $isUpcomingBooked
                    ? app(\App\Support\Portal\AppointmentChangePolicy::class)
                        ->problem($appointment, 'cancel')
                    : null;
                $canCancelUpcoming = $isUpcomingBooked && $upcomingCancelProblem === null;
            @endphp
            <div class="appointment-layout">
                <section class="appointment-panel" aria-labelledby="upcoming-title">
                    <div class="appointment-panel__header">
                        <div class="appointment-panel__title"><span class="appointment-panel__icon" aria-hidden="true">▦</span><div><h2 id="upcoming-title">Lịch khám gần nhất</h2><p>Thông tin lịch hẹn trong ngày hoặc sắp tới của bạn</p></div></div>
                        @if ($appointment)
                            @php($statusLabel = \App\Models\AdminDisplay::label($appointment->displayStatus()))
                            <x-portal.badge type="info">{{ $statusLabel }}</x-portal.badge>
                        @endif
                    </div>
                    @if ($appointment)
                        <div class="appointment-panel__body">
                            <div class="appointment-ticket"><div><span>LỊCH HẸN CỦA BẠN</span><strong>{{ $appointment->appointment_date?->format('d/m/Y') ?? 'Chưa có thông tin' }}</strong><p>{{ $appointment->appointmentTimeSlot?->start_time ? substr($appointment->appointmentTimeSlot->start_time, 0, 5) : 'Chưa có thông tin' }}@if ($appointment->appointmentTimeSlot?->end_time) – {{ substr($appointment->appointmentTimeSlot->end_time, 0, 5) }}@endif</p></div><div><span>MÃ LỊCH HẸN</span><strong>{{ $appointment->appointment_code }}</strong></div></div>
                            <p class="appointment-section-label">THÔNG TIN LỊCH HẸN</p>
                            <dl class="appointment-fields">
                                <div class="appointment-field"><dt>Mã lịch hẹn</dt><dd>{{ $appointment->appointment_code }}</dd></div>
                                <div class="appointment-field"><dt>Trạng thái</dt><dd>{{ $statusLabel }}</dd></div>
                                <div class="appointment-field"><dt>Ngày khám</dt><dd>{{ $appointment->appointment_date?->format('d/m/Y') ?? 'Chưa có thông tin' }}</dd></div>
                                <div class="appointment-field"><dt>Giờ khám</dt><dd>{{ $appointment->appointmentTimeSlot?->start_time ? substr($appointment->appointmentTimeSlot->start_time, 0, 5) : 'Chưa có thông tin' }}</dd></div>
                                <div class="appointment-field appointment-field--wide"><dt>Bệnh nhân</dt><dd>{{ $patient->full_name }}</dd></div>
                            </dl>
                            <p class="appointment-section-label">THÔNG TIN KHÁM</p>
                            <dl class="appointment-fields">
                                <div class="appointment-field"><dt>Bác sĩ</dt><dd>{{ $appointment->doctor?->full_name ?? 'Chưa có thông tin' }}</dd></div>
                                <div class="appointment-field"><dt>Chuyên khoa</dt><dd>{{ $appointment->specialty?->name ?? 'Chưa có thông tin' }}</dd></div>
                                <div class="appointment-field appointment-field--wide"><dt>Phòng khám</dt><dd>{{ $appointment->examinationRoom?->name ?? 'Chưa có thông tin' }}</dd></div>
                            </dl>
                            @if ($isUpcomingBooked)
                                <div class="appointment-panel__actions">
                                    @if ($canCancelUpcoming)
                                        <a class="appointment-cancel-action" href="{{ route('patient.appointments.cancel.form', $appointment) }}">Hủy lịch khám</a>
                                    @else
                                        <span class="appointment-cancel-action is-disabled" aria-disabled="true">Hủy lịch khám</span>
                                        @if ($upcomingCancelProblem)
                                            <p>{{ $upcomingCancelProblem }}</p>
                                        @endif
                                    @endif
                                </div>
                                @include('portal.appointments._no-show-warning', ['appointment' => $appointment])
                            @endif
                        </div>
                    @else
                        <div class="appointment-empty"><span aria-hidden="true">▦</span><h3>Chưa có lịch khám sắp tới</h3><p>Bạn chưa có lịch khám sắp tới.</p></div>
                    @endif
                </section>
            </div>
            <div class="appointment-help"><strong>Cần hỗ trợ?</strong><p>Liên hệ Mediway nếu bạn cần hỗ trợ về lịch khám.</p><a href="{{ route('public.support') }}">Xem thông tin hỗ trợ <span aria-hidden="true">→</span></a></div>
        @endif
    </div>
</section>
@endsection
