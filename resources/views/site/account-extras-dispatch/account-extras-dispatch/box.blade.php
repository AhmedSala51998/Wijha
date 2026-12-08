{{-- @preserve-markup --}}
<form class="box form-grid" method="post">{!! $bookingLifecycleService->formToken() !!}
    <label>{!! $bookingLifecycleService->text('travel.name') !!}
        <input name="name" value="{{ $u["name"] }}" required>
    </label>
    <label>{!! $bookingLifecycleService->text('travel.email') !!}
        <input type="email" name="email" value="{{ $u["email"] }}" required>
    </label>
    <label>{!! $bookingLifecycleService->text('travel.display_currency_base_settlement_in_sar') !!}
        <select name="currency">
