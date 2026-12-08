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
<script>const 
    container=document.getElementById('passengers'),count=document.getElementById('guests'),isFlight={!! 
    json_encode($o['kind'] === 'flight') !!},isEnglish={!! json_encode($isEnglish) !!},saved={!! json_encode($passengerOld, JSON_HEX_TAG | 
    JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};function draw(){let 
    old=[...container.querySelectorAll('.passenger')].map(el=>
    Object.fromEntries([...el.querySelectorAll('input,select')].map(input=>[input.name,input.value])));
    container.innerHTML='';for(let i=0;i<+count.value;i++){let 
    el=document.createElement('div');el.className='passenger';el.innerHTML=`
    <h3>${isFlight?(isEnglish?'Traveler':'المسافر'):(isEnglish?'Guest':'الضيف')} ${i+1}
    </h3>
    <fieldset class="form-grid">
        <label>${isFlight?(isEnglish?'Name as shown on passport':'الاسم كما في الجواز'):(isEnglish?'Guest full name':'اسم الضيف الكامل')}
            <input required maxlength="150" name="passenger_name[]">
        </label>${isFlight?`
        <label>${isEnglish?'Nationality':'الجنسية'}
            <input required maxlength="100" name="nationality[]">
        </label>
        <label>${isEnglish?'Passport issuing country':'جهة إصدار الجواز'}
            <select required name="passport_issue_country[]">
                <option value="OTHER">${isEnglish?'Other country / older passport format':'دولة أخرى / تصميم قديم'}
                </option>
                <option value="USA">${isEnglish?'United States (new format)':'الولايات المتحدة (تصميم حديث)'}
                </option>
                <option value="CHN">${isEnglish?'China (ordinary passport)':'الصين (جواز عادي)'}
                </option>
            </select>
        </label>
        <label>${isEnglish?'Date of birth':'تاريخ الميلاد'}
            <input required type="date" name="birth_date[]" max="${new Date().toISOString().slice(0,10)}">
        </label>
        <label>${isEnglish?'Passport number':'رقم الجواز'}
            <input required minlength="5" maxlength="30" pattern="[A-Za-z0-9٠-٩۰-۹ -]{5,30}" 
                title="${isEnglish?'Enter the number printed on your passport; the format depends on the issuing country':'اكتب الرقم المطبوع على جوازك؛ الصيغة تعتمد على جهة الإصدار'}" name="passport_number[]" 
                autocomplete="off">
        </label>
        <label>${isEnglish?'Passport expiry date':'تاريخ انتهاء الجواز'}
            <input required type="date" name="passport_expiry[]" 
                min="${new Date().toISOString().slice(0,10)}">
        </label>`:''}
    </fieldset>`;container.appendChild(el);if(old[i])Object.entries(old[i]).forEach(([k,v])=>{let 
        input=el.querySelector(`[name="${k}"]`);if(input)input.value=v})}}count.addEventListener('change',
        draw);draw();const travelerTypes={!! json_encode($o['kind'] === 'flight' ? 
        array_merge(array_fill(0, $flightBookingPlan['travelers']['adults'], $isEnglish ? 'Adult (12+ years)' : 'بالغ (12 سنة فأكثر)'), 
        array_fill(0, $flightBookingPlan['travelers']['children'], $isEnglish ? 'Child (2–11 years)' : 'طفل (2–11 سنة)'), array_fill(0, 
        $flightBookingPlan['travelers']['infants'], $isEnglish ? 'Infant (under 2)' : 'رضيع (أقل من سنتين)')) : []) 
        !!};container.querySelectorAll('.passenger 
        h3').forEach((h,i)=>{if(travelerTypes[i])h.textContent+=' — 
        '+travelerTypes[i];});saved.forEach((row,i)=>{const 
        box=container.querySelectorAll('.passenger')[i];if(!box)return;for(const [key,value] of 
        Object.entries(row)){const 
        input=box.querySelector(`[name="${key}[]"]`);if(input)input.value=value;}});
</script>
