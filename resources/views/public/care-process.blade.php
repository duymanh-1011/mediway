@extends('portal.layouts.app')
@section('title', 'Quy trình khám - Mediway')
@section('content')
<section class="portal-page-head"><div class="portal-shell"><p class="portal-eyebrow">QUY TRÌNH KHÁM</p><h1>Chuẩn bị cho buổi khám từng bước</h1><p class="portal-lead">Từ tài khoản bệnh nhân đến lịch hẹn và thông tin sau khám, bạn có thể theo dõi các bước cần thiết tại đây.</p><div class="public-guide__actions"><x-portal.button :href="route('patient.doctors.index')">Tìm bác sĩ và đặt lịch</x-portal.button><x-portal.button variant="secondary" :href="route('public.support')">Câu hỏi thường gặp</x-portal.button></div></div></section>
<section class="public-guide"><div class="portal-shell">
    <div class="public-guide__intro"><p class="portal-eyebrow">HƯỚNG DẪN</p><h2>Hành trình khám của bạn</h2><p>Các bước bên dưới mô tả những chức năng đang có trên cổng bệnh nhân.</p></div>
    <div class="public-guide__grid">
        <article class="public-guide__card"><span class="public-guide__number">01</span><h3>Đăng nhập và kiểm tra hồ sơ</h3><p>Tạo tài khoản hoặc đăng nhập. Mở Hồ sơ cá nhân để kiểm tra các thông tin cần thiết trước khi xác nhận lịch hẹn.</p></article>
        <article class="public-guide__card"><span class="public-guide__number">02</span><h3>Chọn phương thức và lịch hẹn</h3><p>Tra cứu theo chuyên khoa, bác sĩ hoặc phòng khám. Chọn ngày trong hôm nay và 4 ngày tiếp theo, rồi chọn khung giờ còn nhận lịch.</p></article>
        <article class="public-guide__card"><span class="public-guide__number">03</span><h3>Theo dõi và đến khám</h3><p>Mở Lịch khám để xem lịch sắp tới hoặc danh sách lịch hẹn. Kiểm tra ngày, giờ và phòng khám, chuẩn bị giấy tờ cần thiết và làm theo hướng dẫn tiếp nhận.</p></article>
        <article class="public-guide__card"><span class="public-guide__number">04</span><h3>Xem thông tin sau khám</h3><p>Khi dữ liệu tương ứng có trong tài khoản, bạn có thể xem hồ sơ sức khỏe, kết quả khám, đơn thuốc hoặc khoản cần thanh toán.</p></article>
    </div>
    <div class="public-guide__section public-feature"><img src="{{ asset('images/public/appointment.webp') }}" alt="Người bệnh sắp xếp lịch khám trên điện thoại" loading="lazy"><div><p class="portal-eyebrow">TRƯỚC KHI ĐẶT LỊCH</p><h2>Chuẩn bị để việc đặt hẹn thuận tiện hơn</h2><p>Hãy kiểm tra số điện thoại đăng nhập và thông tin trong hồ sơ cá nhân. Dành thời gian xem chuyên khoa, bác sĩ và các khung giờ còn nhận để chọn lịch phù hợp với nhu cầu của bạn.</p><p>Sau khi xác nhận, mở lại chi tiết lịch hẹn để kiểm tra thông tin. Nếu chưa nhận được thông báo thành công, hãy kiểm tra danh sách lịch trước khi thử đặt lại.</p></div></div>
    <div class="public-guide__section"><div class="public-guide__intro"><p class="portal-eyebrow">DANH SÁCH CHUẨN BỊ</p><h2>Những điều nên lưu ý</h2></div><div class="public-guide__grid public-guide__grid--3">
        <article class="public-guide__card"><h3>Trước ngày khám</h3><ul><li>Kiểm tra ngày giờ và địa điểm trong chi tiết lịch hẹn.</li><li>Chuẩn bị giấy tờ tùy thân, thông tin bảo hiểm nếu có.</li><li>Mang theo kết quả cũ và danh sách thuốc đang dùng.</li></ul></article>
        <article class="public-guide__card"><h3>Khi đến cơ sở khám</h3><ul><li>Đến theo thời gian và hướng dẫn của cơ sở khám.</li><li>Cung cấp thông tin cần thiết cho bộ phận tiếp nhận.</li><li>Ghi lại triệu chứng và câu hỏi muốn trao đổi với bác sĩ.</li></ul></article>
        <article class="public-guide__card"><h3>Sau buổi khám</h3><ul><li>Đọc kỹ chỉ định và hỏi lại khi chưa rõ.</li><li>Kiểm tra kết quả và đơn thuốc khi dữ liệu được cập nhật.</li><li>Ghi nhớ hướng dẫn theo dõi hoặc tái khám của bác sĩ.</li></ul></article>
    </div></div>
    <div class="public-guide__section"><div class="public-guide__intro"><p class="portal-eyebrow">KHI KHÔNG THỂ ĐẾN KHÁM</p><h2>Hủy lịch hẹn</h2><p>Mở Lịch khám, chọn lịch hẹn cần hủy và kiểm tra trạng thái. @include('public.partials.cancellation-policy') Nếu không thể hủy trên hệ thống, vui lòng liên hệ cơ sở khám để được hướng dẫn.</p></div><div class="public-guide__actions"><x-portal.button variant="secondary" :href="route('public.support')">Xem câu hỏi thường gặp</x-portal.button></div></div>
</div></section>
@endsection
