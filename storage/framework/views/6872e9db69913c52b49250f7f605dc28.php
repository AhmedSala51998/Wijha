
<?php
$stay = $page['stay'];
    $bookingLifecycleService = $page['bookingLifecycleService'];
    $travelBookingService = $page['travelBookingService'];
?>
<?php $catalog = app(\App\Services\CatalogTranslations::class); ?>
<link rel="stylesheet" href="/assets/hotels.css">
<section class="shell section mixed-hotel-builder mixed-hotel-page">
    <header class="mixed-hotel-heading">
        <span class="mixed-hotel-kicker"><?= e($bookingLifecycleService->serviceText('إقامة مخصصة', 'Custom stay')) ?></span>
        <h1><?= e($catalog->offer($page['o'], 'title')) ?> — <?= e($bookingLifecycleService->text('travel.different_room_types_in_one_booking')) ?></h1>
        <p><?= e($bookingLifecycleService->serviceText('اختر نوع كل غرفة، ثم راجع تفاصيل الإقامة وأكمل بيانات الضيوف.', 'Choose a room type for each room, review your stay, then enter the guest details.')) ?></p>
    </header>

    <div class="mixed-hotel-layout">
        <main class="mixed-hotel-main">
            <section class="box mixed-panel mixed-room-panel">
                <div class="mixed-section-heading">
                    <span class="mixed-step">1</span>
                    <div>
                        <h2><?= e($bookingLifecycleService->serviceText('اختيار أنواع الغرف', 'Choose room types')) ?></h2>
                        <p><?= e($bookingLifecycleService->serviceText('يمكنك اختيار نوع مختلف لكل غرفة في الحجز نفسه.', 'You can choose a different room type for each room in this booking.')) ?></p>
                    </div>
                </div>
                <form method="get" action="/mixed-hotel" class="mixed-room-form">
                    <input type="hidden" name="id" value="<?= e($page['oid']) ?>">
                    <?php foreach ($page['stayInputs'] as $key => $value): ?>
                        <?php
$stayInputName = $key;
                            $stayInputValues = [$value];
                            if (is_array($value)) {
                                $stayInputName .= '[]';
                                $stayInputValues = $value;
                            }
?>
                        <?php foreach ($stayInputValues as $v): ?>
                            <input type="hidden" name="<?= e($stayInputName) ?>" value="<?= e($v) ?>">
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                    <div class="mixed-room-list">
                        <?php for ($i = 0; $i < $stay['rooms']; $i++): ?>
                            <label class="mixed-room-choice">
                                <span class="mixed-room-number"><?= e($bookingLifecycleService->serviceText('الغرفة', 'Room')) ?> <?= e($i + 1) ?></span>
                                <span class="mixed-room-label"><?= e($bookingLifecycleService->text('travel.room_type')) ?></span>
                                <select name="room_types[]" aria-label="<?= e($bookingLifecycleService->serviceText('نوع الغرفة', 'Room type')) ?> <?= e($i + 1) ?>" required>
                                    <?php foreach ($page['rooms'] as $room): ?>
                                        <?php
$roomName = $page['isEnglish'] && !empty($room['name_en']) ? $room['name_en'] : $room['name'];
                                            $roomCapacity = $bookingLifecycleService->serviceText('حتى', 'Up to');
                                            $isSelectedRoom = (int) ($page['types'][$i] ?? 0) === (int) $room['id'];
?>
                                        <option value="<?= e($room['id']) ?>" <?php if ($isSelectedRoom): ?> selected <?php endif; ?>>
                                            <?= e($roomName) ?> · <?= e($roomCapacity) ?> <?= e($room['max_adults']) ?> <?= e($bookingLifecycleService->serviceText('بالغ', 'adults')) ?> / <?= e($room['max_children']) ?> <?= e($bookingLifecycleService->serviceText('طفل', 'children')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        <?php endfor; ?>
                    </div>
                    <button class="btn secondary mixed-update-button" type="submit"><?= e($bookingLifecycleService->text('travel.update_quote')) ?></button>
                </form>
            </section>

            <section class="box mixed-panel mixed-stay-panel">
                <div class="mixed-section-heading">
                    <span class="mixed-step">2</span>
                    <div>
                        <h2><?= e($bookingLifecycleService->serviceText('ملخص الإقامة', 'Stay summary')) ?></h2>
                        <p><?= e($bookingLifecycleService->serviceText('راجع توزيع الغرف والسعر قبل متابعة الحجز.', 'Review the room selection and total before continuing.')) ?></p>
                    </div>
                </div>
                <div class="mixed-stay-facts">
                    <div><small><?= e($bookingLifecycleService->serviceText('الوصول', 'Check-in')) ?></small><strong dir="ltr"><?= e($stay['date']) ?></strong></div>
                    <div><small><?= e($bookingLifecycleService->serviceText('المغادرة', 'Check-out')) ?></small><strong dir="ltr"><?= e($stay['end']) ?></strong></div>
                    <div><small><?= e($bookingLifecycleService->serviceText('مدة الإقامة', 'Length of stay')) ?></small><strong><?= e($stay['nights']) ?> <?= e($bookingLifecycleService->serviceText('ليلة', 'nights')) ?></strong></div>
                    <div><small><?= e($bookingLifecycleService->serviceText('الغرف والضيوف', 'Rooms and guests')) ?></small><strong><?= e($stay['rooms']) ?> · <?= e($stay['adults']) ?> <?= e($bookingLifecycleService->serviceText('بالغ', 'adults')) ?> · <?= e($stay['children']) ?> <?= e($bookingLifecycleService->serviceText('طفل', 'children')) ?></strong></div>
                </div>
                <div class="mixed-selected-rooms">
                    <?php foreach ($page['hotelSummaries'] as $summary): ?>
                        <?php
$roomName = $page['isEnglish'] && !empty($summary['room_details']['name_en'])
    ? $summary['room_details']['name_en']
    : ($summary['room_name'] ?? $summary['room_details']['name'] ?? $bookingLifecycleService->serviceText('نوع الغرفة', 'Room'));
?>
                        <article class="mixed-selected-room">
                            <span class="mixed-room-icon" aria-hidden="true">⌂</span>
                            <div class="mixed-selected-room-info">
                                <strong><?= e($roomName) ?></strong>
                                <small><?= e($summary['stay']['rooms']) ?> × <?= e($bookingLifecycleService->serviceText('غرفة', 'room')) ?> · <?= e($summary['stay']['adults']) ?> <?= e($bookingLifecycleService->serviceText('بالغ', 'adults')) ?> · <?= e($summary['stay']['children']) ?> <?= e($bookingLifecycleService->serviceText('طفل', 'children')) ?></small>
                                <small><?= e($summary['breakfast'] ? $bookingLifecycleService->serviceText('الإفطار مشمول', 'Breakfast included') : $bookingLifecycleService->serviceText('بدون إفطار', 'No breakfast')) ?> · <?= e($summary['refundable'] ? $bookingLifecycleService->serviceText('قابل للاسترداد', 'Refundable') : $bookingLifecycleService->serviceText('غير قابل للاسترداد', 'Non-refundable')) ?></small>
                            </div>
                            <strong class="mixed-selected-room-price"><?= $travelBookingService->money($summary['quote']['total']) ?></strong>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="mixed-total-row">
                    <div>
                        <small><?= e($bookingLifecycleService->text('travel.all_rooms_total')) ?></small>
                        <span><?= e($bookingLifecycleService->serviceText('شامل الرسوم والضرائب المعروضة', 'Including the displayed taxes and fees')) ?></span>
                    </div>
                    <strong><?= $travelBookingService->money($page['quote']['total']) ?></strong>
                </div>
            </section>

            <section class="box mixed-panel mixed-guest-panel">
                <div class="mixed-section-heading">
                    <span class="mixed-step">3</span>
                    <div>
                        <h2><?= e($bookingLifecycleService->serviceText('بيانات التواصل والضيوف', 'Contact and guest details')) ?></h2>
                        <p><?= e($bookingLifecycleService->serviceText('أدخل بيانات التواصل واسم كل ضيف لإكمال الحجز.', 'Add your contact details and the name of each guest to continue.')) ?></p>
                    </div>
                </div>
                <form method="post" class="mixed-booking-form">
                    <?= $bookingLifecycleService->formToken() ?>
                    <input type="hidden" name="offer_id" value="<?= e($page['oid']) ?>">
                    <input type="hidden" name="mixed_token" value="<?= e($page['token']) ?>">
                    <?php foreach ($page['stayInputs'] as $key => $value): ?>
                        <?php
$stayInputName = $key;
                            $stayInputValues = [$value];
                            if (is_array($value)) {
                                $stayInputName .= '[]';
                                $stayInputValues = $value;
                            }
?>
                        <?php foreach ($stayInputValues as $v): ?>
                            <input type="hidden" name="<?= e($stayInputName) ?>" value="<?= e($v) ?>">
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                    <?php foreach ($page['types'] as $type): ?>
                        <input type="hidden" name="room_types[]" value="<?= e($type) ?>">
                    <?php endforeach; ?>
                    <div class="mixed-contact-grid">
                        <label><?= e($bookingLifecycleService->serviceText('اسم التواصل', 'Contact name')) ?>
                            <input name="contact_name" value="<?= e($page['contact']['name']) ?>" required minlength="2" maxlength="150" autocomplete="name">
                        </label>
                        <label><?= e($bookingLifecycleService->serviceText('البريد الإلكتروني', 'Email address')) ?>
                            <input type="email" name="contact_email" value="<?= e($page['contact']['email']) ?>" required maxlength="190" autocomplete="email" dir="ltr">
                        </label>
                        <div class="checkout-phone-field" data-phone-field data-language="<?= $page['isEnglish'] ? 'en' : 'ar' ?>">
                            <label for="mixed-phone-local"><?= e($bookingLifecycleService->serviceText('رقم الجوال', 'Phone number')) ?></label>
                            <div class="checkout-phone-control" dir="<?= $page['isEnglish'] ? 'ltr' : 'rtl' ?>">
                                <button class="checkout-phone-country-button" type="button" data-country-button dir="ltr" aria-haspopup="listbox" aria-expanded="false">
                                    <span data-country-flag aria-hidden="true">🇸🇦</span><span data-country-dial>+966</span><span class="checkout-phone-chevron" aria-hidden="true">⌄</span>
                                </button>
                                <input id="mixed-phone-local" class="checkout-phone-input" type="tel" name="contact_phone_local" required maxlength="24" autocomplete="tel-national" inputmode="tel" dir="ltr" placeholder="5XXXXXXXX">
                                <input type="hidden" name="contact_phone_country" value="SA" data-country-iso>
                            </div>
                            <div class="checkout-phone-dropdown" data-country-dropdown dir="<?= $page['isEnglish'] ? 'ltr' : 'rtl' ?>" hidden>
                                <input type="search" class="checkout-phone-search" data-country-search placeholder="<?= e($page['isEnglish'] ? 'Search country or code' : 'ابحث باسم الدولة أو رمز الاتصال') ?>" aria-label="<?= e($page['isEnglish'] ? 'Search country or code' : 'ابحث باسم الدولة أو رمز الاتصال') ?>">
                                <div class="checkout-phone-country-options" data-country-options role="listbox"></div>
                            </div>
                            <small class="checkout-phone-hint" data-phone-hint><?= e($page['isEnglish'] ? 'Choose a country code, then enter the rest of the number.' : 'اختر كود الدولة ثم أدخل باقي الرقم.') ?></small>
                            <script type="application/json" data-phone-countries><?= json_encode($page['phoneCountries'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
                        </div>
                    </div>
                    <div class="mixed-guest-list">
                        <h3><?= e($bookingLifecycleService->text('travel.guest_names')) ?></h3>
                        <div class="mixed-contact-grid">
                            <?php for ($n = 0; $n < $page['guestCount']; $n++): ?>
                                <label><?= e($bookingLifecycleService->text('travel.guest_name')) ?> <?= e($n + 1) ?>
                                    <input name="passenger_name[]" required minlength="2" maxlength="150" autocomplete="off">
                                </label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="mixed-booking-footer">
                        <label class="mixed-policy-checkline">
                            <input type="checkbox" name="accept_policy" value="1" required>
                            <span><?= e($bookingLifecycleService->text('travel.i_accept_the_displayed_room_policies')) ?></span>
                        </label>
                        <button class="btn mixed-continue-button" type="submit"><?= e($bookingLifecycleService->text('travel.continue_booking')) ?></button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</section>
<link rel="stylesheet" href="/assets/mixed-hotel-rooms.css?v=20261203-5">

<?php /**PATH C:\xampp\htdocs\wijha\resources\views/site/travel-hotels/mixed-hotel-dispatch/page.blade.php ENDPATH**/ ?>