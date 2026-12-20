@extends('portal.layouts.app')
@section('title', 'Tin tức và hướng dẫn - Mediway')
@push('portal_page_styles')
    <link rel="stylesheet" href="{{ asset('css/public-news.css') }}?v={{ filemtime(public_path('css/public-news.css')) }}">
@endpush
@section('content')
<section class="portal-page-head">
    <div class="portal-shell">
        <p class="portal-eyebrow">TIN TỨC & HƯỚNG DẪN</p>
        <h1>Thông tin hữu ích cho hành trình khám</h1>
        <p class="portal-lead">Tìm hướng dẫn sử dụng Mediway và thông tin chăm sóc sức khỏe thường ngày.</p>
    </div>
</section>
<section class="public-guide">
    <div class="portal-shell">
        <div class="public-guide__intro">
            <p class="portal-eyebrow">DÀNH CHO BẠN</p>
            <h2>Hướng dẫn và thông tin</h2>
            <p>Chọn chủ đề hoặc tìm bài viết theo từ khóa.</p>
        </div>
        <div class="public-news-tools">
            <form class="public-news-search" method="GET" action="{{ route('public.news') }}">
                @if ($category)<input type="hidden" name="danh-muc" value="{{ $category }}">@endif
                <label for="news-query">Tìm bài viết</label>
                <div class="public-news-search__controls">
                    <div class="public-news-search__input">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg>
                        <input id="news-query" type="search" name="q" maxlength="100" value="{{ $query }}" placeholder="Nhập từ khóa bài viết">
                    </div>
                    <x-portal.button type="submit">Tìm kiếm</x-portal.button>
                </div>
                @if ($query !== '')<a class="portal-text-link public-news-search__clear" href="{{ route('public.news', array_filter(['danh-muc' => $category])) }}">Xóa tìm kiếm</a>@endif
            </form>
            <div class="public-news-tools__topics">
                <p id="news-topics-label">Chủ đề</p>
                <nav class="public-news-filter" aria-labelledby="news-topics-label">
                    <a href="{{ route('public.news', array_filter(['q' => $query])) }}" @class(['is-active' => $category === null]) @if ($category === null) aria-current="page" @endif>Tất cả</a>
                    @foreach ($categories as $item)
                        <a href="{{ route('public.news', array_filter(['danh-muc' => $item, 'q' => $query])) }}" @class(['is-active' => $category === $item]) @if ($category === $item) aria-current="page" @endif>{{ $item }}</a>
                    @endforeach
                </nav>
            </div>
        </div>
        @if ($news->isEmpty())
            <div class="public-guide__note" role="status">Không tìm thấy bài viết phù hợp. Hãy thử từ khóa hoặc chủ đề khác.</div>
        @else
            <div class="public-guide__grid public-guide__grid--3">
                @foreach ($news as $article)
                    <article class="public-guide__card public-news-card">
                        <a class="public-news-card__image" href="{{ route('public.news.show', $article['slug']) }}" tabindex="-1" aria-hidden="true"><img src="{{ asset($article['image']) }}" alt="" loading="lazy"></a>
                        <x-portal.badge type="info">{{ $article['category'] }}</x-portal.badge>
                        <h3><a class="portal-text-link" href="{{ route('public.news.show', $article['slug']) }}">{{ $article['title'] }}</a></h3>
                        <p>{{ $article['excerpt'] }}</p>
                        <a class="portal-text-link" href="{{ route('public.news.show', $article['slug']) }}" aria-label="Xem {{ $article['title'] }}">Xem chi tiết →</a>
                    </article>
                @endforeach
            </div>
        @endif
        <div class="public-guide__section public-guide__note">Với câu hỏi về tình trạng sức khỏe, hãy trao đổi trực tiếp với bác sĩ hoặc cơ sở khám.</div>
    </div>
</section>
@endsection
