{{-- @preserve-markup --}}
<form class="box" method="post">
    <h2>{!! $bookingLifecycleService->text('travel.new_support_ticket') !!}
    </h2>
    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
    <label>{!! $bookingLifecycleService->text('travel.related_booking') !!}
        <select name="booking_id">
            <option value="">{!! $bookingLifecycleService->text('travel.general_enquiry') !!}
            </option>
