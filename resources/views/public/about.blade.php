@extends('portal.layouts.app')
@section('title', 'Về Mediway - Mediway')
@section('content')
<section class="portal-page-head">
    <div class="portal-shell">
        <p class="portal-eyebrow">VỀ MEDIWAY</p>
        <h1>Cổng thông tin dành cho người bệnh</h1>
        <p class="portal-lead">Mediway hỗ trợ đặt lịch và theo dõi thông tin của từng lần khám trong tài khoản bệnh nhân.</p>
        <div class="public-guide__actions">
            <x-portal.button :href="route('public.care-process')">Tìm hiểu quy trình khám</x-portal.button>
            <x-portal.button variant="secondary" :href="route('public.support')">Xem hỗ trợ</x-portal.button>
        </div>
    </div>
</section>
<section class="public-guide">
    <div class="portal-shell">
        <div class="public-guide__intro">
            <p class="portal-eyebrow">DÀNH CHO NGƯỜI BỆNH</p>
            <h2>Những việc bạn có thể thực hiện</h2>
            <p>Các thông tin hiển thị theo dữ liệu và trạng thái của hồ sơ, lịch hẹn và lượt khám.</p>
        </div>
        <div class="public-guide__grid public-guide__grid--3">
            <article class="public-guide__card"><span class="public-guide__number" aria-hidden="true">01</span><h3>Đặt lịch khám</h3><p>Tìm theo chuyên khoa, bác sĩ hoặc phòng khám và chọn khung giờ còn nhận lịch.</p></article>
            <article class="public-guide__card"><span class="public-guide__number" aria-hidden="true">02</span><h3>Theo dõi lịch hẹn</h3><p>Kiểm tra ngày giờ, phòng khám và trạng thái của lịch đã đặt trong tài khoản.</p></article>
            <article class="public-guide__card"><span class="public-guide__number" aria-hidden="true">03</span><h3>Xem thông tin sau khám</h3><p>Tra cứu kết quả, đơn thuốc và khoản thanh toán khi dữ liệu tương ứng đã được cập nhật.</p></article>
        </div>
        <div class="public-guide__section public-feature">
            <img src="{{ asset('images/public/about-care.webp') }}" alt="Nhân viên y tế hướng dẫn người bệnh tại khu vực tiếp đón" loading="lazy">
            <div>
                <p class="portal-eyebrow">SỬ DỤNG TÀI KHOẢN</p>
                <h2>Giữ an toàn cho hồ sơ của bạn</h2>
                <p>Đăng nhập để xem thông tin cá nhân và lịch khám. Không chia sẻ mật khẩu hoặc mã xác thực, đồng thời đăng xuất khi sử dụng thiết bị chung.</p>
                <p>Khi cần giải thích kết quả hoặc hướng dẫn điều trị, hãy trao đổi với bác sĩ hoặc cơ sở khám.</p>
                <div class="public-guide__actions">
                    <x-portal.button :href="route('patient.doctors.index')">Tìm lịch khám</x-portal.button>
                    <x-portal.button variant="secondary" :href="route('public.news')">Đọc hướng dẫn</x-portal.button>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
