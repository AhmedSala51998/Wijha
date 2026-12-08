{{-- @preserve-markup --}}
</select>
</label>
<label class="checkline">
    <input type="checkbox" name="meals[{!! $i !!}][available]" 
        value="1" {!! !empty($meal['available']) ? 'checked' : '' !!}>متاحة
</label>
</div>
