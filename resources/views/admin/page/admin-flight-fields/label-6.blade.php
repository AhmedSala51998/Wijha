{{-- @preserve-markup --}}
</select>
</label>
<label>مدة الانتظار بالدقائق
    <input name="connection_wait[]" type="number" min="15" max="1440" required 
        value="{{ $segment['layover_minutes'] ?? max(15, intdiv((int) ($meta['layover_minutes'] ?? 120), 
        max(1, (int) ($meta['stops'] ?? 1)))) }}">
</label>
</div>
</fieldset>{!! "\n" !!}
