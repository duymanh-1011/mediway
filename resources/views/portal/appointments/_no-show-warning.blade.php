@if ($appointment->appointmentStatus?->name === 'BOOKED' && config('appointments_auto_cancel.enabled'))
    <div class="appointment-no-show-warning" role="note">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" />
            <path d="M12 9v4m0 4h.01" />
        </svg>
        <p><strong>Lưu ý khi đến khám</strong> Lịch hẹn sẽ tự động hủy nếu bạn chưa được tiếp nhận trong vòng {{ \App\Models\Appointment::NO_SHOW_GRACE_MINUTES }} phút kể từ giờ bắt đầu khung hẹn. Vui lòng đến trước giờ hẹn ít nhất 30 phút để làm thủ tục tiếp nhận.</p>
    </div>
@endif
