@extends('portal.layouts.app')
@section('title', 'Thông báo - Mediway')
@section('content')
<section class="notification-page">
    <div class="portal-shell">
        <a class="notification-page__back portal-back" href="{{ route('patient.home') }}">← Quay lại tài khoản</a>
        <div class="notification-page__heading">
            <p class="portal-eyebrow">TÀI KHOẢN BỆNH NHÂN</p>
            <h1>Thông báo</h1>
            <p>Theo dõi thông tin liên quan đến hành trình chăm sóc sức khỏe của bạn.</p>
        </div>
        <div class="notification-page__panel">
            <nav class="notification-page__filters" aria-label="Danh mục thông báo">
                @foreach ($categories as $key => $label)
                    <a href="{{ route('patient.notifications', ['danh-muc' => $key]) }}" @class(['notification-page__filter', 'is-active' => $category === $key]) @if ($category === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="notification-page__content" aria-label="Danh sách thông báo">
                @forelse ($items as $item)
                    <article @class(['inbox-item', 'is-unread' => !$item->read_at])>
                        <form method="post" action="{{ route('patient.notifications.open') }}">
                            @csrf
                            <input type="hidden" name="notification_key" value="{{ $item->event_key }}">
                            <button class="notification-item" type="submit">
                                <span class="notification-item__body">
                                    <span class="notification-item__category">{{ $item->category }} · {{ $item->read_at ? 'Đã đọc' : 'Chưa đọc' }}</span>
                                    <strong>{{ $item->title }}</strong><span>{{ $item->description }}</span>
                                </span>
                                <time>{{ \Illuminate\Support\Carbon::parse($item->occurred_at)->format('H:i d/m/Y') }}</time>
                            </button>
                        </form>
                        <details class="inbox-actions" name="notification-menu">
                            <summary aria-label="Tùy chọn thông báo {{ $item->title }}">⋯</summary>
                            <form method="post" action="{{ route('patient.notifications.destroy') }}">
                                @csrf @method('DELETE')
                                <input type="hidden" name="notification_key" value="{{ $item->event_key }}">
                                <button type="submit"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7"/></svg> Xóa</button>
                            </form>
                        </details>
                    </article>
                @empty
                    <x-portal.empty-state title="Chưa có thông báo" />
                @endforelse
                {{ $items->links() }}
            </div>
        </div>
    </div>
</section>
@endsection
