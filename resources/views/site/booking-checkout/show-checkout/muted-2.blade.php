{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<p>{{ $catalog->offer($o, 'title') }}
</p>
<p>{{ $catalog->offer($o, 'description') }}
</p>{!! $travelBookingService->seatBadge($o, $old['travel_date'] ?? $selectedDate) !!}
<hr>
<small>{!! $o['kind'] === 'hotel' ? 'السعر لليلة' : 'السعر للمسافر' !!}
</small>
<strong>{!! $travelBookingService->money($o['kind'] === 'flight' ? $flightPlansService->flightUnitPrice($o, 
    $selectedDate, $selectedFare, $flightBookingPlan['travelers']['cabin']) : $o['price']) !!}
</strong>
<p class="muted">
    @if (app()->getLocale() === 'en')
        {{ ($o['kind'] ?? '') === 'flight'
            ? 'The final total will appear on the payment page after the passenger count and flight details are included.'
            : 'The final total will appear on the payment page after the guest count and number of nights are included.' }}
    @elseif (($o['kind'] ?? '') === 'flight')
        الإجمالي النهائي سيظهر في صفحة الدفع بعد احتساب عدد المسافرين وتفاصيل الرحلة.
    @else
        الإجمالي النهائي سيظهر في صفحة الدفع بعد احتساب عدد الضيوف وعدد ليالي الإقامة.
    @endif
</p>
</aside>
</div>
</section>
<script>
(() => {
    window.WijhaPassportPreviews = window.WijhaPassportPreviews || [];
    const container = document.getElementById('passengers');
    const count = document.getElementById('guests');
    const isFlight = {!! json_encode($o['kind'] === 'flight') !!};
    const isEnglish = {!! json_encode($isEnglish) !!};
    const saved = {!! json_encode($passengerOld, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    const travelerTypes = {!! json_encode($o['kind'] === 'flight'
        ? array_merge(
            array_fill(0, $flightBookingPlan['travelers']['adults'], $isEnglish ? 'Adult (12+ years)' : 'بالغ (12 سنة فأكثر)'),
            array_fill(0, $flightBookingPlan['travelers']['children'], $isEnglish ? 'Child (2–11 years)' : 'طفل (2–11 سنة)'),
            array_fill(0, $flightBookingPlan['travelers']['infants'], $isEnglish ? 'Infant (under 2)' : 'رضيع (أقل من سنتين)')
        ) : []) !!};

    function draw() {
        const previous = [...container.querySelectorAll('.passenger')].map((card) =>
            Object.fromEntries([...card.querySelectorAll('input:not([type="file"]), select')]
                .filter((input) => input.name)
                .map((input) => [input.name, input.value])));
        container.replaceChildren();

        for (let i = 0; i < Number(count.value || 0); i += 1) {
            const card = document.createElement('div');
            card.className = 'passenger';
            card.dataset.passengerIndex = String(i);
            const heading = `${isFlight ? (isEnglish ? 'Traveler' : 'المسافر') : (isEnglish ? 'Guest' : 'الضيف')} ${i + 1}`;
            card.innerHTML = `
                <h3>${heading}${travelerTypes[i] ? ` — ${travelerTypes[i]}` : ''}</h3>
                <fieldset class="form-grid">
                    ${isFlight ? `
                    <div class="passport-upload-card" data-passport-upload>
                        <label class="passport-upload-trigger">
                            <span class="passport-upload-icon" aria-hidden="true"><svg width="25" height="25" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="4" y="2.75" width="16" height="18.5" rx="2.5" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="9" r="2.2" stroke="currentColor" stroke-width="1.6"/><path d="M7.5 17c.9-2 2.4-3 4.5-3s3.6 1 4.5 3M8 5.5h2M14 5.5h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg></span>
                            <span class="passport-upload-copy">
                                <strong>${isEnglish ? 'Upload passport photo (optional)' : 'ارفع صورة الجواز (اختياري)'}</strong>
                                <small>${isEnglish ? 'Choose a clear photo of the passport data page' : 'اختر صورة واضحة لصفحة بيانات الجواز'}</small>
                            </span>
                            <span class="passport-upload-action">${isEnglish ? 'Choose image or PDF' : 'اختيار صورة أو PDF'}</span>
                            <input type="file" accept="image/*,application/pdf,.pdf" data-passport-image aria-label="${isEnglish ? 'Passport image or PDF' : 'صورة أو PDF للجواز'}">
                        </label>
                        <p class="passport-upload-privacy">${isEnglish
                            ? 'The passport image or PDF is processed in your browser and is not sent to Wijha’s server or a paid OCR service.'
                            : 'تُعالج صورة الجواز أو ملف PDF داخل متصفحك، ولا يُرسل الملف إلى خادم وجهة أو إلى خدمة OCR مدفوعة.'}</p>
                        <div class="passport-upload-preview" data-passport-preview-box hidden>
                            <img data-passport-preview alt="${isEnglish ? 'Passport preview' : 'معاينة صورة الجواز'}">
                            <div class="passport-upload-result">
                                <span data-passport-status aria-live="polite">${isEnglish ? 'Preparing image…' : 'جارٍ تجهيز الصورة…'}</span>
                                <button type="button" class="passport-upload-open" data-passport-open-preview>${isEnglish ? 'Open full screen' : 'فتح بملء الشاشة'}</button>
                                <button type="button" class="passport-upload-clear" data-passport-clear>${isEnglish ? 'Remove image' : 'إزالة الصورة'}</button>
                            </div>
                        </div>
                    </div>` : ''}
                    <label>${isFlight ? (isEnglish ? 'Name as shown on passport' : 'الاسم كما في الجواز') : (isEnglish ? 'Guest full name' : 'اسم الضيف الكامل')}
                        <input required maxlength="150" name="passenger_name[]">
                    </label>
                    ${isFlight ? `
                    <label>${isEnglish ? 'Nationality' : 'الجنسية'}
                        <input required maxlength="100" name="nationality[]">
                    </label>
                    <label>${isEnglish ? 'Passport issuing country' : 'جهة إصدار الجواز'}
                        <select required name="passport_issue_country[]">
                            <option value="OTHER">${isEnglish ? 'Other country / older passport format' : 'دولة أخرى / تصميم قديم'}</option>
                            <option value="USA">${isEnglish ? 'United States (new format)' : 'الولايات المتحدة (تصميم حديث)'}</option>
                            <option value="CHN">${isEnglish ? 'China (ordinary passport)' : 'الصين (جواز عادي)'}</option>
                        </select>
                    </label>
                    <label>${isEnglish ? 'Date of birth' : 'تاريخ الميلاد'}
                        <input required type="date" name="birth_date[]" max="${new Date().toISOString().slice(0, 10)}">
                    </label>
                    <label>${isEnglish ? 'Passport number' : 'رقم الجواز'}
                        <input required minlength="5" maxlength="30" pattern="[A-Za-z0-9٠-٩۰-۹ -]{5,30}"
                            title="${isEnglish ? 'Enter the number printed on your passport; the format depends on the issuing country' : 'اكتب الرقم المطبوع على جوازك؛ الصيغة تعتمد على جهة الإصدار'}"
                            name="passport_number[]" autocomplete="off">
                    </label>
                    <label>${isEnglish ? 'Passport expiry date' : 'تاريخ انتهاء الجواز'}
                        <input required type="date" name="passport_expiry[]" min="${new Date().toISOString().slice(0, 10)}">
                    </label>` : ''}
                </fieldset>`;
            container.appendChild(card);

            const values = previous[i] || saved[i] || {};
            Object.entries(values).forEach(([name, value]) => {
                const fieldName = name.endsWith('[]') ? name : `${name}[]`;
                const input = card.querySelector(`[name="${fieldName}"]`);
                if (input) input.value = value;
            });
            const previewUrl = window.WijhaPassportPreviews[i];
            if (previewUrl) {
                const box = card.querySelector('[data-passport-preview-box]');
                const image = card.querySelector('[data-passport-preview]');
                if (box && image) {
                    image.src = previewUrl;
                    box.hidden = false;
                }
            }
        }
    }

    count.addEventListener('change', () => {
        const keep = Number(count.value) || 0;
        for (let i = keep; i < window.WijhaPassportPreviews.length; i += 1) {
            if (window.WijhaPassportPreviews[i]) URL.revokeObjectURL(window.WijhaPassportPreviews[i]);
        }
        window.WijhaPassportPreviews.length = Math.min(window.WijhaPassportPreviews.length, keep);
        draw();
    });
    draw();
})();
</script>
<script src="/assets/checkout-traveler-tools.js?v=20261212-mrz-preview-fullscreen-10" defer></script>
