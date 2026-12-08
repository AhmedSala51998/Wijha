{{-- @preserve-markup --}}
</select>
</label>
<label>رقم رحلة المرحلة
    <input name="segment_number[]" maxlength="20" required 
        value="{{ $segment['flight_number'] ?? $defaults['airline'] . (200 + $i) }}">
</label>
<label>وقت الطيران بالدقائق
    <input name="segment_duration[]" type="number" min="15" max="1800" required 
        value="{{ $segment['duration_minutes'] ?? max(15, intdiv((int) ($meta['duration_minutes'] ?? 130), 
        (int) ($meta['stops'] ?? 0) + 1) + ($i === 0 ? (int) ($meta['duration_minutes'] ?? 130) % ((int) 
        ($meta['stops'] ?? 0) + 1) : 0)) }}">
</label>
</div>
</fieldset>{!! "\n" !!}
