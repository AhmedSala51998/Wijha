<?php echo $opening; ?>

<?php $catalog = app('App\Services\CatalogTranslations'); ?>
<form class="box form-grid price-alert-form" method="post"><?php echo $bookingLifecycleService->formToken(); ?>

    <label><?php echo $bookingLifecycleService->serviceText('العرض', 'Offer'); ?>

        <select name="offer_id" required aria-label="<?php echo e($bookingLifecycleService->serviceText('اختر العرض', 'Choose an offer')); ?>">
            <option value="" disabled <?php if($selectedOfferId < 1): echo 'selected'; endif; ?>><?php echo e($bookingLifecycleService->serviceText('اختر العرض', 'Choose an offer')); ?></option>
            <?php $__currentLoopData = $offers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $offer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $offerData = (array) $offer;
                    $offerTitle = $catalog->offer($offerData, 'title');
                    $offerRoute = $offerData['kind'] === 'flight'
                        ? $catalog->offer($offerData, 'city_from') . ' → ' . $catalog->offer($offerData, 'city_to')
                        : $catalog->offer($offerData, 'city_to');
                    $offerLabel = $offerTitle . ($offerRoute !== '' ? ' · ' . $offerRoute : '');
                ?>
                <option value="<?php echo e((int) $offerData['id']); ?>" data-kind="<?php echo e($offerData['kind']); ?>" <?php if($selectedOfferId === (int) $offerData['id']): echo 'selected'; endif; ?>><?php echo e($offerLabel); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </label>
    <label><?php echo $bookingLifecycleService->text('travel.date'); ?>

        <input type="date" name="date" min="<?php echo date("Y-m-d"); ?>"
            value="<?php echo e($alertDate); ?>" required>
    </label>
    <label class="price-alert-hotel-end" <?php if($selectedOfferKind !== 'hotel'): ?> hidden <?php endif; ?>>
        <?php echo $bookingLifecycleService->serviceText('تاريخ المغادرة من الفندق', 'Hotel check-out date'); ?>

        <input type="date" name="end" min="<?php echo e($alertDate !== '' ? (new DateTimeImmutable($alertDate))->modify('+1 day')->format('Y-m-d') : ''); ?>"
            value="<?php echo e($alertEnd); ?>" <?php if($selectedOfferKind === 'hotel'): ?> required <?php endif; ?>>
    </label>
    <?php $__currentLoopData = ['rooms' => 1, 'adults' => 1, 'children' => 0]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $default): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <input type="hidden" name="<?php echo e($field); ?>" value="<?php echo e($alertStay[$field] ?? $default); ?>">
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <input type="hidden" name="stay_type" value="<?php echo e($alertStay['stay_type'] ?? 'individual'); ?>">
    <?php $__currentLoopData = ['child_ages', 'room_adults', 'room_children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $arrayField): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php $__currentLoopData = ($alertStay[$arrayField] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <input type="hidden" name="<?php echo e($arrayField); ?>[]" value="<?php echo e($value); ?>">
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <div class="price-alert-row">
        <label class="price-alert-field">
            <span class="price-alert-label"><?php echo $bookingLifecycleService->text('travel.notify_at_this_price_or_below_sar'); ?></span>
            <input type="number" name="target" min="1" step="0.01" inputmode="decimal" dir="ltr"
                <?php if($alertCurrentPrice !== null): ?> max="<?php echo e(number_format(max(0, $alertCurrentPrice - 0.01), 2, '.', '')); ?>" data-current-price="<?php echo e(number_format($alertCurrentPrice, 2, '.', '')); ?>" <?php endif; ?>
                value="<?php echo e($suggestedTargetPrice); ?>"
                placeholder="<?php echo e($bookingLifecycleService->serviceText('مثال: 500', 'Example: 500')); ?>" required>
            <small class="price-alert-help"><?php echo e($bookingLifecycleService->serviceText(
                'أدخل الحد الأعلى الذي تقبله بالريال؛ يصلك التنبيه إذا أصبح سعر العرض بهذا المبلغ أو أقل.',
                'Enter your maximum price in SAR; you will be notified when the offer price reaches this amount or lower.'
            )); ?></small>
        </label>
        <button class="btn price-alert-submit"><?php echo $bookingLifecycleService->text('travel.create_alert'); ?></button>
    </div>
</form>
<script>
(() => {
    const form = document.querySelector('.price-alert-form');
    if (!form) return;
    const offer = form.querySelector('[name="offer_id"]');
    const date = form.querySelector('[name="date"]');
    const target = form.querySelector('[name="target"]');
    const endLabel = form.querySelector('.price-alert-hotel-end');
    const end = form.querySelector('[name="end"]');
    const originalOffer = offer?.value || '';
    const syncHotelFields = () => {
        const isHotel = offer?.selectedOptions?.[0]?.dataset?.kind === 'hotel';
        endLabel.hidden = !isHotel;
        end.required = isHotel;
        if (isHotel && date.value) {
            const minEnd = new Date(date.value + 'T00:00:00');
            minEnd.setDate(minEnd.getDate() + 1);
            const minValue = [minEnd.getFullYear(), String(minEnd.getMonth() + 1).padStart(2, '0'), String(minEnd.getDate()).padStart(2, '0')].join('-');
            end.min = minValue;
            if (!end.value || end.value <= date.value) end.value = minValue;
        }
    };
    offer?.addEventListener('change', () => {
        syncHotelFields();
        if (offer.value !== originalOffer && target) {
            target.value = '';
            target.removeAttribute('max');
            target.removeAttribute('data-current-price');
        }
    });
    date?.addEventListener('change', syncHotelFields);
    syncHotelFields();
    if (target?.dataset.currentPrice) {
        target.max = (Number(target.dataset.currentPrice) - 0.01).toFixed(2);
    }
})();
</script>
<style>
.account-main .price-alert-form>.price-alert-row { grid-column:1/-1; display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); grid-template-rows:auto auto auto; gap:9px 16px; align-items:stretch; }
.account-main .price-alert-row .price-alert-field { display:contents; }
.account-main .price-alert-row .price-alert-label { grid-column:1; grid-row:1; display:block; margin:0; line-height:1.4; }
.account-main .price-alert-row input { grid-column:1; grid-row:2; width:100%; min-width:0; }
.account-main .price-alert-row .price-alert-help { grid-column:1; grid-row:3; }
.account-main .price-alert-row .price-alert-submit { grid-column:2; grid-row:2; align-self:stretch; height:auto; min-height:0; margin:0; padding:0 18px; }
.account-main .price-alert-form .price-alert-help { color:#708895; font-size:12px; font-weight:400; line-height:1.55; }
[data-theme=dark] .account-main .price-alert-form .price-alert-help { color:#b6cbd4; }
@media(max-width:700px) {
    .account-main .price-alert-form>.price-alert-row { grid-template-columns:minmax(0,1fr); grid-template-rows:auto auto auto auto; }
    .account-main .price-alert-row .price-alert-label { grid-column:1; grid-row:1; }
    .account-main .price-alert-row input { grid-column:1; grid-row:2; }
    .account-main .price-alert-row .price-alert-help { grid-column:1; grid-row:3; }
    .account-main .price-alert-row .price-alert-submit { grid-column:1; grid-row:4; width:100%; }
}
.price-alert-card { display:grid; gap:18px; }
.price-alert-card h3 { margin:5px 0 0; font-size:19px; }
.price-alert-card-head { display:flex; justify-content:space-between; align-items:flex-start; gap:14px; }
.price-alert-state-row { display:flex; align-items:center; gap:9px; }
.price-alert-state { display:inline-flex; padding:4px 9px; border-radius:999px; font-size:11px; font-weight:800; }
.price-alert-state.is-active { background:#e7f6ef; color:#16805b; }
.price-alert-state.is-ended { background:#f1f3f5; color:#667c89; }
.price-alert-ended-note { margin:0; padding:11px 14px; border-inline-start:3px solid #9aabb5; border-radius:9px; background:#f3f6f8; color:#667c89; font-size:13px; line-height:1.6; }
.price-alert-flight-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
.price-alert-flight-fact { padding:13px 15px; border:1px solid #d8e5eb; border-radius:12px; background:#f6f9fa; }
.price-alert-flight-fact small { display:block; margin-bottom:6px; color:#708895; font-size:12px; }
.price-alert-flight-fact strong { display:block; color:#173f52; }
.price-alert-current { color:#167d69 !important; }
[data-theme=dark] .price-alert-flight-fact { border-color:#315567; background:#102b39; }
[data-theme=dark] .price-alert-flight-fact strong { color:#edf7fa; }
[data-theme=dark] .price-alert-flight-fact small { color:#a9c3ce; }
[data-theme=dark] .price-alert-state.is-active { background:#173f36; color:#83d7ae; }
[data-theme=dark] .price-alert-state.is-ended { background:#2d414d; color:#bfd0d8; }
[data-theme=dark] .price-alert-ended-note { border-color:#708a99; background:#1b3544; color:#c2d4dc; }
@media(max-width:600px) { .price-alert-flight-grid { grid-template-columns:1fr; } }
</style>
<?php $__currentLoopData = $alerts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $alert): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php
        $alertData = (array) $alert;
        $alertTitle = $catalog->offer($alertData, 'title');
        $alertFrom = $catalog->offer($alertData, 'city_from');
        $alertTo = $catalog->offer($alertData, 'city_to');
        $flightInfo = $alert->flightInfo ?? null;
    ?>
    <article class="box price-alert-card">
        <div class="price-alert-card-head">
            <div>
                <div class="price-alert-state-row">
                    <small><?php echo e($bookingLifecycleService->serviceText('تنبيه سعر', 'Price alert')); ?></small>
                    <span class="price-alert-state <?php echo e($alert->is_ended ? 'is-ended' : 'is-active'); ?>">
                        <?php echo e($alert->is_ended ? $bookingLifecycleService->serviceText('منتهٍ', 'Ended') : $bookingLifecycleService->serviceText('نشط', 'Active')); ?>

                    </span>
                </div>
                <h3><?php echo e($alertTitle); ?></h3>
                <?php if($alert->kind === 'flight'): ?>
                    <strong dir="ltr"><?php echo e($alertFrom); ?> → <?php echo e($alertTo); ?></strong>
                <?php endif; ?>
            </div>
            <span><?php echo e($alert->travel_date); ?></span>
        </div>
        <?php if($flightInfo): ?>
            <?php
                $departure = $flightInfo['departure'];
                $arrival = $flightInfo['arrival'];
                $duration = sprintf('%02dh %02dm', intdiv((int) $flightInfo['duration'], 60), (int) $flightInfo['duration'] % 60);
                $isEnglish = $siteContextService->currentLanguage() === 'en';
            ?>
            <div class="price-alert-flight-grid">
                <div class="price-alert-flight-fact">
                    <small><?php echo e($bookingLifecycleService->serviceText('شركة الطيران ورقم الرحلة', 'Airline and flight number')); ?></small>
                    <strong><?php echo e($isEnglish ? ($flightInfo['airline_name_en'] ?: $flightInfo['airline_name']) : $flightInfo['airline_name']); ?> · <span dir="ltr"><?php echo e($flightInfo['flight_number']); ?></span></strong>
                </div>
                <div class="price-alert-flight-fact">
                    <small><?php echo e($bookingLifecycleService->serviceText('المغادرة', 'Departure')); ?></small>
                    <strong><?php echo e($alertFrom); ?> (<?php echo e($flightInfo['from'][0]); ?>) · <span dir="ltr"><?php echo e($departure->format('Y-m-d H:i')); ?></span></strong>
                    <?php if($flightInfo['from_terminal_name'] || $flightInfo['from_terminal_number']): ?>
                        <small><?php echo e($bookingLifecycleService->serviceText('الصالة', 'Terminal')); ?>: <?php echo e(trim($flightInfo['from_terminal_name'].' '.$flightInfo['from_terminal_number'])); ?></small>
                    <?php endif; ?>
                </div>
                <div class="price-alert-flight-fact">
                    <small><?php echo e($bookingLifecycleService->serviceText('الوصول', 'Arrival')); ?></small>
                    <strong><?php echo e($alertTo); ?> (<?php echo e($flightInfo['to'][0]); ?>) · <span dir="ltr"><?php echo e($arrival->format('Y-m-d H:i')); ?></span></strong>
                    <?php if($flightInfo['to_terminal_name'] || $flightInfo['to_terminal_number']): ?>
                        <small><?php echo e($bookingLifecycleService->serviceText('الصالة', 'Terminal')); ?>: <?php echo e(trim($flightInfo['to_terminal_name'].' '.$flightInfo['to_terminal_number'])); ?></small>
                    <?php endif; ?>
                </div>
                <div class="price-alert-flight-fact">
                    <small><?php echo e($bookingLifecycleService->serviceText('مدة الرحلة والتوقفات', 'Duration and stops')); ?></small>
                    <strong><?php echo e($duration); ?> · <?php echo e($flightInfo['stops'] === 0 ? $bookingLifecycleService->serviceText('مباشرة', 'Direct') : $bookingLifecycleService->serviceText('عدد التوقفات: ', 'Stops: ').$flightInfo['stops']); ?></strong>
                </div>
                <div class="price-alert-flight-fact">
                    <small><?php echo e($bookingLifecycleService->serviceText('نوع الطائرة', 'Aircraft')); ?></small>
                    <strong><?php echo e($flightInfo['aircraft']); ?></strong>
                </div>
                <div class="price-alert-flight-fact">
                    <small><?php echo e($bookingLifecycleService->serviceText('السعر الحالي', 'Current price')); ?></small>
                    <strong class="price-alert-current"><?php echo e($alert->currentPrice !== null ? $travelBookingService->money($alert->currentPrice) : '—'); ?></strong>
                </div>
                <div class="price-alert-flight-fact">
                    <small><?php echo e($bookingLifecycleService->serviceText('أرسل تنبيهًا عند هذا السعر أو أقل', 'Notify me at this price or below')); ?></small>
                    <strong><?php echo e($travelBookingService->money($alert->target_price)); ?></strong>
                </div>
            </div>
        <?php else: ?>
            <div class="price-alert-flight-grid">
                <div class="price-alert-flight-fact">
                    <small><?php echo e($bookingLifecycleService->serviceText('المدينة', 'City')); ?></small>
                    <strong><?php echo e($alertTo); ?></strong>
                </div>
                <?php if($alert->kind === 'hotel' && !empty($alert->hotelStay)): ?>
                    <div class="price-alert-flight-fact">
                        <small><?php echo e($bookingLifecycleService->serviceText('فترة الإقامة', 'Stay dates')); ?></small>
                        <strong><span dir="ltr"><?php echo e($alert->hotelStay['date'] ?? $alert->travel_date); ?></span> — <span dir="ltr"><?php echo e($alert->hotelStay['end'] ?? '—'); ?></span></strong>
                    </div>
                    <div class="price-alert-flight-fact">
                        <small><?php echo e($bookingLifecycleService->serviceText('الغرف والضيوف', 'Rooms and guests')); ?></small>
                        <strong><?php echo e($alert->hotelStay['rooms'] ?? 1); ?> · <?php echo e($alert->hotelStay['adults'] ?? 1); ?> <?php echo e($bookingLifecycleService->serviceText('بالغ', 'adults')); ?> · <?php echo e($alert->hotelStay['children'] ?? 0); ?> <?php echo e($bookingLifecycleService->serviceText('طفل', 'children')); ?></strong>
                    </div>
                    <div class="price-alert-flight-fact">
                        <small><?php echo e($bookingLifecycleService->serviceText('السعر الحالي للإقامة', 'Current stay price')); ?></small>
                        <strong class="price-alert-current"><?php echo e($alert->currentPrice !== null ? $travelBookingService->money($alert->currentPrice) : '—'); ?></strong>
                    </div>
                <?php endif; ?>
                <div class="price-alert-flight-fact">
                    <small><?php echo e($bookingLifecycleService->serviceText('أرسل تنبيهًا عند هذا السعر أو أقل', 'Notify me at this price or below')); ?></small>
                    <strong><?php echo e($travelBookingService->money($alert->target_price)); ?></strong>
                </div>
            </div>
        <?php endif; ?>
        <?php if($alert->is_ended): ?>
            <p class="price-alert-ended-note" role="status"><?php echo e($alert->ended_reason); ?></p>
        <?php endif; ?>
        <form method="post" action="<?php echo e(route('site.alert_delete', request()->query())); ?>"><?php echo $bookingLifecycleService->formToken((int) $alert->id); ?>

            <button class="btn secondary"><?php echo $bookingLifecycleService->text('travel.delete_alert'); ?>

            </button>
        </form>
    </article>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php echo $__env->make('site.account-ui.account-shell-close.script', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php /**PATH C:\xampp\htdocs\wijha\resources\views/site/account/alerts.blade.php ENDPATH**/ ?>