{{-- @preserve-markup --}}
@include('site.baggage-checkout.baggage-checkout.html', ['sections' => $bodySections])
<p>إجمالي الأمتعة الإضافية: 
    <strong data-baggage-total>0.00 ر.س
    </strong>
</p>
<p>الإجمالي شامل الأمتعة: 
    <strong data-booking-total>{!! number_format($base, 2) !!} ر.س
    </strong>
</p>
</section>
<script src="/assets/baggage.js" defer>
</script>
