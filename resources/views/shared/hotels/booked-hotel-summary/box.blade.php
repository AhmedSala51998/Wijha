{{-- @preserve-markup --}}
<link rel="stylesheet" href="/assets/hotels.css">
<article class="box booked-hotel-summary">
    <h2>تفاصيل الإقامة
    </h2>
    <p>{{ $hotel["room_name"] }} · {{ $s["rooms"] }} غرفة · {{ $s["nights"] }} ليلة · {{ $s["stay_type"] 
        === "family" ? "إقامة عائلية" : "إقامة فردية / عزاب" }}
    </p>
    <p>{{ $s["adults"] }} بالغ · {{ $s["children"] }} طفل
