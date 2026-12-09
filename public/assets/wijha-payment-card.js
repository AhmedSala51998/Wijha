(() => {
    const root = document.querySelector('[data-wijha-moyasar-checkout]');
    if (!root) return;

    const holdTimer = document.querySelector('[data-payment-hold-timer]');
    const holdCountdown = holdTimer?.querySelector('[data-payment-countdown]');
    const holdExpiredUrl = holdTimer?.dataset.expiredUrl || '';
    let holdDeadline = holdTimer
        ? Date.now() + Math.max(0, Number(holdTimer.dataset.seconds) || 0) * 1000
        : 0;
    let holdRedirecting = false;

    function updateHoldCountdown() {
        if (!holdTimer || !holdCountdown) return;
        const secondsLeft = Math.max(0, Math.ceil((holdDeadline - Date.now()) / 1000));
        const hours = Math.floor(secondsLeft / 3600);
        const minutes = Math.floor((secondsLeft % 3600) / 60);
        const seconds = secondsLeft % 60;
        holdCountdown.textContent = [hours, minutes, seconds]
            .map((part) => String(part).padStart(2, '0')).join(':');
        if (secondsLeft === 0 && !holdRedirecting && holdExpiredUrl) {
            holdRedirecting = true;
            window.location.replace(holdExpiredUrl);
        }
    }

    function resetHoldCountdown(seconds) {
        if (!holdTimer || !holdCountdown) return;
        holdDeadline = Date.now() + Math.max(0, Number(seconds) || 0) * 1000;
        holdRedirecting = false;
        updateHoldCountdown();
    }

    if (holdTimer) {
        updateHoldCountdown();
        window.setInterval(updateHoldCountdown, 1000);
    }

    const form = root.querySelector('[data-card-form]');
    const numberInput = root.querySelector('[data-card-number]');
    const nameInput = root.querySelector('[data-card-name]');
    const monthInput = root.querySelector('[data-card-month]');
    const yearInput = root.querySelector('[data-card-year]');
    const cvvInput = root.querySelector('[data-card-cvv]');
    const scene = root.querySelector('[data-card-scene]');
    const errorBox = root.querySelector('[data-card-error]');
    const submitButton = root.querySelector('[data-card-submit]');
    const numberPreview = root.querySelector('[data-card-preview-number]');
    const namePreview = root.querySelector('[data-card-preview-name]');
    const expiryPreview = root.querySelector('[data-card-preview-expiry]');
    const cvvPreview = root.querySelector('[data-card-preview-cvv]');
    const frontLogo = root.querySelector('[data-card-front-logo]');
    const backLogo = root.querySelector('[data-card-back-logo]');
    const fieldLogo = root.querySelector('[data-card-field-logo]');
    const language = root.dataset.language === 'en' ? 'en' : 'ar';
    let submitting = false;

    const strings = {
        ar: {
            invalidName: 'اكتب اسم حامل البطاقة كما هو مطبوع عليها.',
            invalidNumber: 'راجع رقم البطاقة؛ يجب إدخال رقم صالح من بطاقة مدعومة.',
            invalidExpiry: 'أدخل شهرًا وسنة صالحين لانتهاء البطاقة.',
            invalidCvv: 'أدخل رمز الأمان الموجود خلف البطاقة.',
            processing: 'جارٍ تأمين عملية الدفع…',
            genericFailure: 'لم تكتمل عملية الدفع. راجع بيانات البطاقة أو جرّب بطاقة أخرى.',
            setupFailure: 'تعذر تجهيز الدفع الآن. حدّث الصفحة وحاول مرة أخرى.',
            connectionFailure: 'تعذر الاتصال بميسر. تحقق من اتصالك وحاول مرة أخرى.',
            secureFailure: 'تعذر تأكيد نتيجة الدفع. لا تعاود الدفع الآن؛ حدّث الصفحة أولًا.',
            pending: 'العملية قيد التحقق. سنعرض التأكيد بعد وصول نتيجة البنك.',
            refundPending: 'وصل الدفع بعد إلغاء الحجز. تم تسجيل استرداد المبلغ وسيُعاد تنفيذه تلقائيًا.',
            invalidResponse: 'تعذر بدء خطوة التحقق البنكي. حاول مرة أخرى.',
            numberPlaceholder: '0000 0000 0000 0000',
        },
        en: {
            invalidName: 'Enter the cardholder name as printed on the card.',
            invalidNumber: 'Check the card number and use a supported card.',
            invalidExpiry: 'Enter a valid card expiry month and year.',
            invalidCvv: 'Enter the security code from the back of the card.',
            processing: 'Securing your payment…',
            genericFailure: 'Payment was not completed. Check the card details or try another card.',
            setupFailure: 'We could not prepare the payment. Refresh and try again.',
            connectionFailure: 'Could not connect to Moyasar. Check your connection and try again.',
            secureFailure: 'We could not confirm the payment result. Do not retry yet; refresh first.',
            pending: 'Your payment is being verified. The confirmation will appear when the bank responds.',
            refundPending: 'The payment arrived after the booking was cancelled. A refund was queued and will be retried automatically.',
            invalidResponse: 'Could not start bank verification. Please try again.',
            numberPlaceholder: '0000 0000 0000 0000',
        },
    }[language];

    // Known Mada BINs used for the live preview. Moyasar remains the authority for routing.
    const madaBins = new Set([
        '420132', '484783', '403024', '406136', '406996', '407197', '407395', '409201',
        '410621', '410685', '412565', '417633', '419593', '421141', '422817', '422818',
        '422819', '428331', '428671', '428672', '428673', '431361', '432328', '434107',
        '439954', '440533', '440647', '440795', '445564', '446393', '446404', '446672',
        '455036', '455708', '457865', '457997', '458456', '462220', '468540', '468541',
        '468542', '468543', '474491', '483010', '483011', '483012', '486094', '486095',
        '486096', '489318',
    ]);

    const labels = {
        visa: 'VISA',
        mada: 'مدى',
        mastercard: 'mastercard',
        unknown: language === 'en' ? 'WIJHA' : 'وجهة',
    };

    const digitsOnly = (value) => String(value || '').replace(/\D/g, '');
    const formatGroups = (digits) => digits.replace(/(.{4})/g, '$1 ').trim();

    function detectBrand(digits) {
        if (!digits) return 'unknown';
        if (digits.length >= 6 && [...madaBins].some((bin) => digits.startsWith(bin))) return 'mada';
        if (/^(34|37)/.test(digits)) return 'unsupported';
        if (/^(5[1-5]|2[2-7])/.test(digits)) {
            if (digits.length >= 4) {
                const firstFour = Number(digits.slice(0, 4));
                if (firstFour >= 2221 && firstFour <= 2720) return 'mastercard';
            }
            const firstTwo = Number(digits.slice(0, 2));
            if (firstTwo >= 51 && firstTwo <= 55) return 'mastercard';
            if (digits.length >= 4 && Number(digits.slice(0, 4)) >= 2221 && Number(digits.slice(0, 4)) <= 2720) return 'mastercard';
        }
        if (digits.startsWith('4')) return 'visa';
        if (digits.startsWith('6')) return 'unsupported';
        return digits.length >= 6 ? 'unknown' : 'unknown';
    }

    function markMarkup(brand) {
        if (brand === 'visa') return '<img src="/assets/payment-logos/visa.png" alt="">';
        if (brand === 'mada') return '<img src="/assets/payment-logos/mada.svg" alt="">';
        if (brand === 'mastercard') return '<span class="wijha-mastercard-mark" aria-label="Mastercard"></span>';
        return labels[brand] || labels.unknown;
    }

    function updateBrand() {
        const digits = digitsOnly(numberInput.value);
        const brand = detectBrand(digits);
        scene.dataset.brand = brand === 'unsupported' ? 'unknown' : brand;
        frontLogo.dataset.brand = brand;
        backLogo.dataset.brand = brand;
        fieldLogo.dataset.brand = brand;
        const mark = markMarkup(brand);
        frontLogo.innerHTML = mark;
        backLogo.innerHTML = mark;
        fieldLogo.innerHTML = mark;
        frontLogo.setAttribute('aria-label', brand === 'unsupported' ? (language === 'en' ? 'Unsupported card' : 'بطاقة غير مدعومة') : (labels[brand] || ''));
        fieldLogo.setAttribute('aria-label', frontLogo.getAttribute('aria-label'));
        backLogo.setAttribute('aria-label', frontLogo.getAttribute('aria-label'));
    }

    function updateCardPreview() {
        const digits = digitsOnly(numberInput.value);
        if (!digits) {
            numberPreview.textContent = '•••• •••• •••• ••••';
        } else {
            numberPreview.textContent = digits.replace(/(.{4})/g, '$1 ').trim();
        }
        const cardName = nameInput.value.trim();
        namePreview.textContent = cardName ? cardName.toUpperCase() : (language === 'en' ? 'CARDHOLDER NAME' : 'اسم حامل البطاقة');
        const month = digitsOnly(monthInput.value).slice(0, 2).padStart(2, '0');
        const year = digitsOnly(yearInput.value).slice(-2);
        expiryPreview.textContent = (month === '00' ? 'MM' : month) + '/' + (year || 'YY');
        cvvPreview.textContent = digitsOnly(cvvInput.value).slice(0, 4) || '•••';
        updateBrand();
    }

    function setError(message, field) {
        errorBox.textContent = message;
        errorBox.hidden = false;
        root.querySelectorAll('input').forEach((input) => input.removeAttribute('aria-invalid'));
        if (field) {
            field.setAttribute('aria-invalid', 'true');
            field.focus();
        }
    }

    function clearError() {
        errorBox.hidden = true;
        errorBox.textContent = '';
        root.querySelectorAll('input').forEach((input) => input.removeAttribute('aria-invalid'));
    }

    function validLuhn(digits) {
        let sum = 0;
        let shouldDouble = false;
        for (let index = digits.length - 1; index >= 0; index -= 1) {
            let digit = Number(digits[index]);
            if (shouldDouble) {
                digit *= 2;
                if (digit > 9) digit -= 9;
            }
            sum += digit;
            shouldDouble = !shouldDouble;
        }
        return sum % 10 === 0;
    }

    function validate() {
        const cardName = nameInput.value.trim();
        const number = digitsOnly(numberInput.value);
        const month = Number(digitsOnly(monthInput.value));
        let yearDigits = digitsOnly(yearInput.value);
        if (yearDigits.length === 2) yearDigits = '20' + yearDigits;
        const year = Number(yearDigits);
        const cvv = digitsOnly(cvvInput.value);
        const brand = detectBrand(number);

        if (cardName.length < 3) return setError(strings.invalidName, nameInput), false;
        if (number.length < 13 || number.length > 19 || !validLuhn(number) || brand === 'unsupported') {
            return setError(strings.invalidNumber, numberInput), false;
        }
        const now = new Date();
        const thisYear = now.getFullYear();
        const thisMonth = now.getMonth() + 1;
        if (!month || month > 12 || yearDigits.length !== 4 || year < thisYear || (year === thisYear && month < thisMonth)) {
            return setError(strings.invalidExpiry, monthInput), false;
        }
        if (cvv.length < 3 || cvv.length > 4) return setError(strings.invalidCvv, cvvInput), false;
        clearError();
        return true;
    }

    function setBusy(busy) {
        submitting = busy;
        submitButton.disabled = busy;
        submitButton.setAttribute('aria-busy', busy ? 'true' : 'false');
        const label = submitButton.querySelector('[data-submit-label]');
        if (label) label.textContent = busy ? strings.processing : submitButton.dataset.originalLabel;
    }

    async function postJson(url, payload) {
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload),
            credentials: 'same-origin',
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const error = new Error(data.message || strings.setupFailure);
            error.status = response.status;
            throw error;
        }
        return data;
    }

    async function submitToMoyasar(paymentIntent, card) {
        const auth = btoa(root.dataset.publishableKey + ':');
        const response = await fetch('https://api.moyasar.com/v1/payment_intents/'
            + encodeURIComponent(paymentIntent.intent_id) + '/fulfill', {
            method: 'POST',
            mode: 'cors',
            headers: {
                'Authorization': 'Basic ' + auth,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                client_secret: paymentIntent.client_secret,
                source: {
                    type: 'creditcard',
                    name: card.name,
                    number: card.number,
                    month: card.month,
                    year: card.year,
                    cvc: card.cvc,
                },
            }),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const detail = data.message || data.errors?.source?.number?.[0] || data.errors?.source?.cvc?.[0];
            throw new Error(detail || strings.genericFailure);
        }
        return data;
    }

    function redirectToCallback(paymentId) {
        const callback = new URL(root.dataset.callbackUrl, window.location.origin);
        callback.searchParams.set('id', paymentId);
        window.location.assign(callback.toString());
    }

    numberInput.addEventListener('input', () => {
        const digits = digitsOnly(numberInput.value).slice(0, 19);
        numberInput.value = formatGroups(digits);
        updateCardPreview();
        clearError();
    });
    nameInput.addEventListener('input', () => { updateCardPreview(); clearError(); });
    monthInput.addEventListener('input', () => {
        monthInput.value = digitsOnly(monthInput.value).slice(0, 2);
        updateCardPreview();
        clearError();
        if (monthInput.value.length === 2) yearInput.focus();
    });
    yearInput.addEventListener('input', () => {
        yearInput.value = digitsOnly(yearInput.value).slice(0, 4);
        updateCardPreview();
        clearError();
        if (yearInput.value.length === 4) cvvInput.focus();
    });
    cvvInput.addEventListener('input', () => {
        cvvInput.value = digitsOnly(cvvInput.value).slice(0, 4);
        updateCardPreview();
        clearError();
    });
    cvvInput.addEventListener('focus', () => scene.classList.add('is-flipped'));
    cvvInput.addEventListener('blur', () => scene.classList.remove('is-flipped'));
    [numberInput, nameInput, monthInput, yearInput].forEach((input) => {
        input.addEventListener('focus', () => scene.classList.remove('is-flipped'));
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submitting || !validate()) return;
        setBusy(true);
        const card = {
            name: nameInput.value.trim(),
            number: digitsOnly(numberInput.value),
            month: digitsOnly(monthInput.value).padStart(2, '0'),
            year: digitsOnly(yearInput.value).length === 2 ? '20' + digitsOnly(yearInput.value) : digitsOnly(yearInput.value),
            cvc: digitsOnly(cvvInput.value),
        };
        try {
            const intent = await postJson(root.dataset.intentUrl, {
                booking_id: root.dataset.bookingId,
                csrf: root.dataset.csrf,
            });
            if (Number.isFinite(Number(intent.hold_seconds_remaining))) {
                resetHoldCountdown(intent.hold_seconds_remaining);
            }
            const payment = await submitToMoyasar(intent, card);
            numberInput.value = '';
            cvvInput.value = '';
            updateCardPreview();

            if (!payment.id) throw new Error(strings.genericFailure);
            const recorded = await postJson(root.dataset.recordUrl, {
                booking_id: root.dataset.bookingId,
                payment_id: payment.id,
                csrf: root.dataset.csrf,
            });

            if (payment.status === 'initiated' && payment.source?.transaction_url) {
                const transactionUrl = new URL(payment.source.transaction_url);
                if (transactionUrl.protocol !== 'https:' || transactionUrl.hostname !== 'api.moyasar.com') {
                    throw new Error(strings.invalidResponse);
                }
                window.location.assign(transactionUrl.toString());
                return;
            }
            if (['refunded', 'refund_pending', 'refund_processing'].includes(recorded.status)) {
                throw new Error(recorded.message || strings.refundPending);
            }
            if (payment.status === 'paid' || recorded.status === 'paid') {
                redirectToCallback(payment.id);
                return;
            }
            if (payment.status === 'failed' || recorded.status === 'failed') {
                throw new Error(strings.genericFailure);
            }
            throw new Error(strings.pending);
        } catch (error) {
            if (error.status === 409 && holdExpiredUrl) {
                window.location.replace(holdExpiredUrl);
                return;
            }
            cvvInput.value = '';
            scene.classList.remove('is-flipped');
            updateCardPreview();
            setError(error.message === 'Failed to fetch' ? strings.connectionFailure : (error.message || strings.genericFailure));
            setBusy(false);
        } finally {
            // Never keep sensitive card data in browser form state after a submission attempt.
            numberInput.value = '';
            cvvInput.value = '';
            updateCardPreview();
        }
    });

    submitButton.dataset.originalLabel = submitButton.querySelector('[data-submit-label]')?.textContent || '';
    updateCardPreview();
})();
