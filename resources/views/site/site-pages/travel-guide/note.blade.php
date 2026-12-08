{{-- @preserve-markup --}}
</div>{!! "\n" !!}
<div 
    class="note">وجهة في هذه النسخة نموذج تجريبي للحجز، ولا يصدر تذاكر فعلية أو ينفذ دفعًا حقيقيًا. شروط 
    الدخول والأمتعة النهائية تعتمد على الجهات الرسمية وشركة الطيران.
</div>
</section>{!! "\n" !!}{!! "\n" !!}
<section class="shell section box">
    <h2>{!! $bookingLifecycleService->text('travel.need_help_with_a_booking') !!}
    </h2>
    <p>{!! 
        $bookingLifecycleService->
        text('travel.open_a_support_ticket_and_track_responses_from_your_account') !!}
    </p>
    <a class="btn secondary" 
        href="/support">{!! $bookingLifecycleService->text('travel.contact_support') !!}
    </a>
</section>{!! "\n" !!}
