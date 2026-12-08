{{-- @preserve-markup --}}
<section class="shell section">
    <h1>{!! $bookingLifecycleService->text('travel.choose_seats') !!}
    </h1>
    <p>{!! 
        $bookingLifecycleService->
        text('travel.demo_seat_layout_based_on_offer_capacity_infants_do_not_have_separate_seats') !!}
    </p>
    <form method="post">{!! $bookingLifecycleService->formToken($id) !!}
