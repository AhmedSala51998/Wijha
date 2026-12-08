{!! $opening !!}
@if($message)
    <p role="status">{{ $message }}</p>
@endif
<form class="box form-grid" method="post">{!! $bookingLifecycleService->formToken() !!}
    <label>{!! $bookingLifecycleService->text('travel.name') !!}
        <input name="name" value="{{ $user["name"] }}" required>
    </label>
    <label>{!! $bookingLifecycleService->text('travel.email') !!}
        <input type="email" name="email" value="{{ $user["email"] }}" required>
    </label>
    <label>{!! $bookingLifecycleService->text('travel.display_currency_base_settlement_in_sar') !!}
        <select name="currency">
            @foreach($currencies as $option)
                <option value="{{ $option->code }}" @selected($currency === $option->code)>{{ $option->label }}</option>
            @endforeach
</select>
</label>
<label>{!! $bookingLifecycleService->text('travel.current_password') !!}
    <input type="password" name="current_password" required autocomplete="current-password">
</label>
<label>{!! $bookingLifecycleService->text('travel.new_password_optional') !!}
    <input type="password" name="new_password" minlength="12" autocomplete="new-password">
</label>
<label>{!! $bookingLifecycleService->text('travel.confirm_new_password') !!}
    <input type="password" name="confirm" autocomplete="new-password">
</label>
<button class="btn">{!! $bookingLifecycleService->text('travel.save') !!}
</button>
</form>
@include('site.account-ui.account-shell-close.script')
