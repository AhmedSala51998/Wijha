{{-- @preserve-markup --}}
<fieldset data-connection-index="{!! $i !!}">
    <legend>مطار التوقف {!! $i + 1 !!}
    </legend>
    <div class="form-grid">
        <label>رمز مطار التوقف
            <input name="connection_code[]" maxlength="3" pattern="[A-Za-z]{3}" required 
                value="{{ $airport[0] }}">
        </label>
        <label>اسم مطار التوقف
            <input name="connection_name[]" maxlength="120" required value="{{ $airport[1] }}">
        </label>
        <label>المنطقة الزمنية
            <select name="connection_zone[]" data-timezone-lazy
                data-timezone-current="{{ $airport[2] }}">
                <option value="{{ $airport[2] }}" selected>{{ $airport[2] }}</option>
