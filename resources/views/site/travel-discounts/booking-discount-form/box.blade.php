{{-- @preserve-markup --}}
<style>{!! "\n" !!}.booking-discount{max-width:880px;margin:24px 
    auto;padding:28px;box-sizing:border-box}{!! "\n" !!}.booking-discount h2{margin:0 0 
    22px;font-size:22px;line-height:1.5}{!! "\n" !!}.booking-discount 
    form{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px;align-items:start}{!! "\n" 
    !!}.booking-discount 
    label{display:flex;flex-direction:column;gap:9px;min-width:0;font-size:14px;font-weight:700;
    line-height:1.6}{!! "\n" !!}.booking-discount 
    input:not([type="hidden"]){display:block;width:100%;min-width:0;box-sizing:border-box;height:50px;
    padding:12px 14px;border:1px solid 
    #ccdce5;border-radius:12px;background:#fff;color:#123c51;font:inherit;font-weight:400;outline:none}{!! 
    "\n" !!}.booking-discount input:not([type="hidden"]):focus{border-color:#47768d;box-shadow:0 0 0 3px 
    #47768d1a}{!! "\n" !!}.booking-discount 
    button{grid-column:1/-1;justify-self:start;min-height:48px;padding:12px 
    24px;font-size:15px;line-height:1.5;white-space:normal;border-radius:12px;margin:0}{!! "\n" 
    !!}.booking-discount p{margin:16px 0 0;font-size:13px;line-height:1.8;color:#647787}{!! "\n" 
    !!}[data-theme="dark"] .booking-discount 
    input:not([type="hidden"]){background:#102b3c;border-color:#365365;color:#e5edf3}{!! "\n" 
    !!}[data-theme="dark"] .booking-discount p{color:#a9bdca}{!! "\n" 
    !!}@media(max-width:600px){.booking-discount{margin:20px auto;padding:20px}.booking-discount 
    form{grid-template-columns:minmax(0,1fr);gap:16px}.booking-discount 
    button{width:100%;justify-self:stretch}.booking-discount h2{font-size:20px}}{!! "\n" 
    !!}@media(min-width:1000px){{!! "\n" 
    !!}#main-content:has(#payment-form):has(>.shell>.booking-discount){display:grid;
    grid-template-columns:minmax(300px,380px) 
    minmax(0,1fr);column-gap:28px;align-items:start;max-width:1240px;padding:44px 24px 
    64px;margin-inline:auto;direction:ltr}{!! "\n" 
    !!}#main-content:has(#payment-form):has(>.shell>.booking-discount)>.section.narrow{grid-column:2;
    grid-row:1;max-width:none;width:100%;padding:0;margin:0;min-width:0}{!! "\n" 
    !!}#main-content:has(#payment-form):has(>.shell>.booking-discount)>.shell:has(>.booking-discount){
    grid-column:1;grid-row:1;width:100%;max-width:none;padding:86px 0 0;margin:0;min-width:0}{!! "\n" 
    !!}html[dir="rtl"] #main-content:has(#payment-form)>.shell{direction:rtl}{!! "\n" !!}html[dir="ltr"] 
    #main-content:has(#payment-form)>.shell{direction:ltr}{!! "\n" 
    !!}#main-content:has(#payment-form)>.shell>.booking-discount{margin:0;padding:24px;border-radius:20px;
    box-shadow:0 8px 28px #123b4b08}{!! "\n" !!}#main-content:has(#payment-form) .booking-discount 
    form{grid-template-columns:minmax(0,1fr);gap:18px}{!! "\n" !!}#main-content:has(#payment-form) 
    .booking-discount button{width:100%;justify-self:stretch}{!! "\n" !!}#main-content:has(#payment-form) 
    .booking-discount h2{padding-bottom:16px;border-bottom:1px solid #dce7ed;font-size:20px}{!! "\n" 
    !!}[data-theme="dark"] #main-content:has(#payment-form) .booking-discount h2{border-color:#365365}{!! 
    "\n" !!}}{!! "\n" !!}
</style>
<section class="box booking-discount">
    <h2>{!! $bookingLifecycleService->text('travel.coupon_and_points') !!}
    </h2>
    <form method="post" 
        action="/discount">{!! $bookingLifecycleService->formToken((int) $b["id"]) !!}
        <label>{!! $bookingLifecycleService->text('travel.promo_code_optional') !!}
            <input name="code" maxlength="30">
        </label>
        <label>{!! $bookingLifecycleService->text('travel.points_to_redeem_optional') !!}
            <input type="number" name="points" min="0" value="0">
        </label>
        <button class="btn">{!! $bookingLifecycleService->text('travel.apply_discount') !!}
        </button>
    </form>
    <p>{!! 
        $bookingLifecycleService->
        text('travel.to_remove_the_discount_leave_the_code_empty_and_points_at_zero_then_s' . 
        'elect_apply_disc') !!}
    </p>
</section>
