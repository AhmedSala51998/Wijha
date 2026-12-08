{{-- @preserve-markup --}}
{!! $hotelEnhancementsService->hotelExtraFields("property", $p) !!}
<label class="checkline">
    <input type="checkbox" 
        name="sample_listing" {!! $p["sample_listing"] ? "checked" : "" !!}> {{ $english ? 'Sample data and photos' : 'بيانات وصور تجريبية' }}
</label>
</div>
<button class="btn">{{ $english ? 'Save hotel' : 'حفظ الفندق' }}
</button>
</form>
</div>
