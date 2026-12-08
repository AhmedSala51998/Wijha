{{-- @preserve-markup --}}
<div class="booked-hotel-summary">
    <p>{{ $hotel["room_name"] }} · {{ $s["rooms"] }} غرفة · {{ $s["nights"] }} ليلة · {{ $s["adults"] }} 
        بالغ · {{ $s["children"] }} طفل · {{ $s["stay_type"] === "family" ? "إقامة عائلية" : "إقامة فردية / 
        عزاب" }}
    </p>
</div>
