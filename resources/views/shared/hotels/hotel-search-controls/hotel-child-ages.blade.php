{{-- @preserve-markup --}}
<label>{{ $bookingLifecycleService->text('travel.stay_type') }}
    <select name="stay_type">
        <option value="individual">{{ $bookingLifecycleService->text('travel.individual_solo') }}
        </option>
        <option 
            value="family" {!! ($input["stay_type"] ?? "") === "family" ? "selected" : "" !!}>{{ 
            $bookingLifecycleService->text('travel.family') }}
        </option>
    </select>
</label>
<div class="hotel-child-ages" data-saved-ages="{{ json_encode($input["child_ages"] ?? []) }}">
</div>
<div class="hotel-room-allocation" 
    data-saved-allocation="{{ json_encode(["adults" => $input["room_adults"] ?? [], "children" => 
    $input["room_children"] ?? []]) }}">
</div>
<button class="btn">{{ $bookingLifecycleService->text('travel.search_stays') }}
</button>
</div>
