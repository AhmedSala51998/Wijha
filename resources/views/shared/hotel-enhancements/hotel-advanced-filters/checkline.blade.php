{{-- @preserve-markup --}}
@include('shared.hotel-enhancements.hotel-advanced-filters.html', ['sections' => $bodySections])
</select>
</label>
<label class="checkline">
    <input type="checkbox" name="free_cancel" 
        value="1" {!! !empty($input["free_cancel"]) ? "checked" : "" !!}>{{ 
        $bookingLifecycleService->text('travel.free_cancellation') }}
</label>
