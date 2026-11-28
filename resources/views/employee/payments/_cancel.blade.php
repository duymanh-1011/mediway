<details class="payable-cancel" @if(old('cancel_id') == $payable->id && $errors->any()) open @endif>
    <summary class="f08-detail-btn">Hủy khoản thu</summary>
    <form method="post" action="{{ route('employee.payments.cancel', $payable) }}">
        @csrf @method('PATCH')
        <input type="hidden" name="cancel_id" value="{{ $payable->id }}">
        <label>Lý do hủy
            <input type="text" name="cancel_reason" maxlength="1000" required value="{{ old('cancel_id') == $payable->id ? old('cancel_reason') : '' }}">
        </label>
        <button type="submit" name="confirm_cancel" value="1">Xác nhận hủy</button>
    </form>
</details>
