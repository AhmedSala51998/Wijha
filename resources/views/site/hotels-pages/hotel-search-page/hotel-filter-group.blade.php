{{-- @preserve-markup --}}
</select>
</label>
</div>
</details>
<details class="hotel-filter-group" open>
    <summary>{{ $bookingLifecycleService->text('travel.price_and_sorting') }}
    </summary>
    <div class="hotel-extra-filters">
        <label>{{ $bookingLifecycleService->text('travel.hotel_name') }}
            <input name="hotel_name" value="{{ $input["hotel_name"] ?? "" }}">
        </label>
        <label>{{ $bookingLifecycleService->text('travel.maximum_total_stay_price') }}
            <input type="number" name="max_total" min="0" step="0.01" 
                value="{{ $input["max_total"] ?? "" }}">
        </label>
        <label>{{ $bookingLifecycleService->text('travel.sort_by_price') }}
            <select name="sort">
                <option value="price_asc">{{ $bookingLifecycleService->text('travel.lowest_price') }}
                </option>
                <option 
                    value="price_desc" {!! ($input["sort"] ?? "") === "price_desc" ? "selected" : "" !!}>{{ 
                    $bookingLifecycleService->text('travel.highest_price') }}
                </option>
            </select>
        </label>
    </div>
</details>
<details class="hotel-filter-group" open>
    <summary>{{ $bookingLifecycleService->text('travel.meals_and_cancellation') }}
    </summary>
    <div class="hotel-extra-filters">{!! $hotelEnhancementsService->hotelAdvancedFilters($input) !!}
        <label class="checkline">
            <input type="checkbox" name="breakfast" 
                value="1" {!! !empty($input["breakfast"]) ? "checked" : "" !!}>{{ 
                $bookingLifecycleService->text('travel.breakfast_included') }}
        </label>
        <label class="checkline">
            <input type="checkbox" name="refundable" 
                value="1" {!! !empty($input["refundable"]) ? "checked" : "" !!}>{{ 
                $bookingLifecycleService->text('travel.refundable_according_to_policy') }}
        </label>
    </div>
</details>
<details class="hotel-filter-group" open>
    <summary>{{ $bookingLifecycleService->text('travel.amenities') }}
    </summary>
    <div class="hotel-extra-filters">
