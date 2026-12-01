<div class="f08-foot">
    <span>Hiển thị {{ $pages->firstItem() ?? 0 }}–{{ $pages->lastItem() ?? 0 }} / {{ $pages->total() }} {{ $unit }}</span>
    @if ($pages->hasPages())
        <nav class="f08-pages" aria-label="Phân trang">
            @if ($pages->previousPageUrl())<a class="f08-page" href="{{ $pages->previousPageUrl() }}">Trước</a>@endif
            <span>Trang {{ $pages->currentPage() }} / {{ $pages->lastPage() }}</span>
            @if ($pages->nextPageUrl())<a class="f08-page" href="{{ $pages->nextPageUrl() }}">Sau</a>@endif
        </nav>
    @endif
</div>
