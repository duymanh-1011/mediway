@extends('admin.layouts.app')

@section('title', 'Cấu hình phí khám - Mediway')
@section('admin-page', 'examination-fee-settings')

@section('breadcrumb')
    <a href="{{ route('admin.payables.index') }}">Thanh toán</a>
    <span aria-hidden="true">/</span>
    <strong aria-current="page">Cấu hình phí khám</strong>
@endsection

@section('content')
    <div class="fee-settings-page">
        <header class="fee-settings-heading">
            <span class="fee-settings-eyebrow">THANH TOÁN</span>
            <h1 class="page-title">Cấu hình phí khám</h1>
            <p class="page-description">Quản lý mức phí khám ban đầu áp dụng khi tiếp nhận bệnh nhân.</p>
        </header>

        <div class="fee-settings-grid">
            <section class="fee-edit-card" aria-labelledby="fee-edit-title">
                <div class="fee-edit-heading">
                    <h2 id="fee-edit-title">Điều chỉnh mức phí</h2>
                    <p>Nhập số tiền mới bằng đồng Việt Nam.</p>
                </div>

                @if ($usesDefaultAmount)
                    <div class="fee-default-notice" role="status">
                        Chưa có mức phí riêng trong danh mục. Lưu biểu mẫu để bắt đầu sử dụng và quản lý mức phí tại đây.
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.payments.examination-fee.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="fee-form-field">
                        <label for="amount">Phí khám</label>
                        <div class="fee-input-wrap">
                            <input id="amount" name="amount" type="number" min="1" max="9999999999" step="1" required value="{{ old('amount', $amount) }}" @error('amount') aria-invalid="true" aria-describedby="amount-error" @enderror>
                            <span aria-hidden="true">VNĐ</span>
                        </div>
                        @error('amount')
                            <p id="amount-error" class="fee-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="fee-impact-note">
                        <span class="fee-impact-icon" aria-hidden="true">i</span>
                        <p>Khoản thu và biên lai đã phát sinh giữ nguyên số tiền. Lịch hẹn chưa được tiếp nhận sẽ áp dụng mức phí này tại thời điểm tiếp nhận.</p>
                    </div>

                    <div class="fee-form-actions">
                        <button type="submit" class="admin-btn admin-btn-primary">Lưu mức phí</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
