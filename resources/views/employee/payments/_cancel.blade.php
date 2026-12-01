@php
    $dialogId = 'cancel-payable-'.$payable->id;
    $reopen = (string) old('cancel_id') === (string) $payable->id && $errors->any();
@endphp

<div class="payable-cancel" data-payable-cancel @if($reopen) data-reopen @endif>
    <button type="button" class="portal-btn payable-cancel-trigger" aria-haspopup="dialog" aria-controls="{{ $dialogId }}" data-cancel-open>
        Hủy khoản thu
    </button>

    <dialog id="{{ $dialogId }}" class="portal-modal payable-cancel-dialog" aria-labelledby="{{ $dialogId }}-title">
        <form class="portal-modal__content" method="post" action="{{ route('employee.payments.cancel', $payable) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="cancel_id" value="{{ $payable->id }}">

            <h2 id="{{ $dialogId }}-title">Hủy khoản thu</h2>
            <p>Khoản thu {{ $payable->payable_code }}</p>

            <label for="{{ $dialogId }}-reason">Lý do hủy</label>
            <textarea id="{{ $dialogId }}-reason" name="cancel_reason" rows="4" maxlength="1000" required autofocus
                placeholder="Nhập lý do hủy..."
                @if($reopen && $errors->has('cancel_reason')) aria-invalid="true" aria-describedby="{{ $dialogId }}-error" @endif
            >{{ $reopen ? old('cancel_reason') : '' }}</textarea>
            @if($reopen && $errors->any())
                <p id="{{ $dialogId }}-error" class="payable-cancel-error" role="alert">{{ $errors->first('cancel_reason') ?: $errors->first() }}</p>
            @endif

            <div class="portal-modal__actions">
                <button type="submit" class="portal-btn portal-btn--secondary" formmethod="dialog" formnovalidate>Quay lại</button>
                <button type="submit" class="portal-btn payable-cancel-confirm" name="confirm_cancel" value="1">Xác nhận hủy</button>
            </div>
        </form>
    </dialog>
</div>
