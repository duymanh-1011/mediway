@php
    $cancelMinutes = config('patient_appointments.cancel_cutoff_minutes');
    $cancelEnabled = app(\App\Support\Portal\AppointmentChangePolicy::class)->enabled('cancel');
@endphp
@if ($cancelEnabled)
    Bạn có thể tự hủy lịch ở trạng thái đã đặt, chưa được tiếp nhận, chậm nhất {{ $cancelMinutes }} phút trước giờ khám.
@else
    Chức năng tự hủy lịch hiện chưa được mở. Vui lòng liên hệ cơ sở khám để được hướng dẫn.
@endif
