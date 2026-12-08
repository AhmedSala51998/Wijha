(() => {
    const fields = document.querySelectorAll('[data-phone-field]');
    const arabicDigits = '٠١٢٣٤٥٦٧٨٩';
    const persianDigits = '۰۱۲۳۴۵۶۷۸۹';

    const flagFor = (iso) => String.fromCodePoint(...iso.toUpperCase().split('').map((letter) => 127397 + letter.charCodeAt(0)));
    const renderFlag = (target, iso) => {
        const fallback = document.createElement('span');
        fallback.className = 'checkout-phone-flag-fallback';
        fallback.textContent = flagFor(iso);
        const image = document.createElement('img');
        image.className = 'checkout-phone-flag-image';
        image.src = `https://flagcdn.com/w40/${iso.toLowerCase()}.png`;
        image.alt = '';
        image.loading = 'lazy';
        image.addEventListener('load', () => { fallback.hidden = true; }, { once: true });
        image.addEventListener('error', () => { image.remove(); }, { once: true });
        target.replaceChildren(image, fallback);
    };
    const countryName = (country, language) => {
        if (country[language] && country[language] !== country.iso) return country[language];
        try {
            return new Intl.DisplayNames([language], { type: 'region' }).of(country.iso) || country.iso;
        } catch (_) {
            return country.iso;
        }
    };
    const digitsOnly = (value) => [...value].map((char) => {
        const ar = arabicDigits.indexOf(char);
        if (ar >= 0) return String(ar);
        const fa = persianDigits.indexOf(char);
        return fa >= 0 ? String(fa) : char;
    }).join('').replace(/\D/g, '');

    fields.forEach((field) => {
        const language = field.dataset.language || 'ar';
        const countriesNode = field.querySelector('[data-phone-countries]');
        const countries = JSON.parse(countriesNode?.textContent || '[]');
        const countryButton = field.querySelector('[data-country-button]');
        const dropdown = field.querySelector('[data-country-dropdown]');
        const search = field.querySelector('[data-country-search]');
        const options = field.querySelector('[data-country-options]');
        const isoInput = field.querySelector('[data-country-iso]');
        const numberInput = field.querySelector('[name="contact_phone_local"]');
        const flag = field.querySelector('[data-country-flag]');
        const dial = field.querySelector('[data-country-dial]');
        const hint = field.querySelector('[data-phone-hint]');
        const form = field.closest('form');
        let selected = countries.find((country) => country.iso === isoInput.value) || countries.find((country) => country.iso === 'SA');

        const setCountry = (country) => {
            selected = country;
            isoInput.value = country.iso;
            renderFlag(flag, country.iso);
            dial.textContent = `+${country.dial}`;
            dropdown.hidden = true;
            countryButton.setAttribute('aria-expanded', 'false');
            countryButton.setAttribute('aria-label', `${countryName(country, language)} +${country.dial}`);
            search.value = '';
            renderCountries();
            validateNumber();
        };

        const renderCountries = () => {
            const query = (search.value || '').trim().toLocaleLowerCase();
            const collator = new Intl.Collator(language);
            const matches = countries.filter((country) =>
                `${countryName(country, language)} ${country.ar} ${country.en} ${country.dial} ${country.iso}`.toLocaleLowerCase().includes(query)
            ).sort((a, b) => collator.compare(countryName(a, language), countryName(b, language)));
            options.replaceChildren();
            matches.forEach((country) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'checkout-phone-country-option';
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', country.iso === selected.iso ? 'true' : 'false');
                const optionFlag = document.createElement('span');
                optionFlag.className = 'checkout-phone-option-flag';
                optionFlag.setAttribute('aria-hidden', 'true');
                renderFlag(optionFlag, country.iso);
                const optionName = document.createElement('span');
                optionName.className = 'checkout-phone-option-name';
                optionName.textContent = countryName(country, language);
                const optionDial = document.createElement('span');
                optionDial.className = 'checkout-phone-option-dial';
                optionDial.textContent = `+${country.dial}`;
                option.append(optionFlag, optionName, optionDial);
                option.addEventListener('click', () => {
                    setCountry(country);
                    numberInput.focus();
                });
                options.append(option);
            });
            if (!matches.length) {
                const empty = document.createElement('div');
                empty.className = 'checkout-phone-empty';
                empty.textContent = language === 'en' ? 'No matching countries' : 'لا توجد دولة مطابقة';
                options.append(empty);
            }
        };

        const validateNumber = () => {
            let value = numberInput.value.trim();
            const asciiValue = [...value].map((char) => {
                const ar = arabicDigits.indexOf(char);
                if (ar >= 0) return String(ar);
                const fa = persianDigits.indexOf(char);
                return fa >= 0 ? String(fa) : char;
            }).join('');
            if (/[^0-9+().\s-]/u.test(asciiValue) || (asciiValue.includes('+') && !asciiValue.startsWith('+')) || (asciiValue.match(/\+/g) || []).length > 1) {
                hint.textContent = language === 'en' ? 'Use digits and phone separators only.' : 'استخدم الأرقام وفواصل الهاتف فقط.';
                numberInput.setCustomValidity(language === 'en' ? 'Remove letters or unsupported characters.' : 'احذف الحروف أو الرموز غير المسموح بها.');
                return false;
            }
            const hasInternationalPrefix = asciiValue.startsWith('+') || asciiValue.startsWith('00');
            let digits = digitsOnly(value);
            if (digits.startsWith('00')) digits = digits.slice(2);
            if (hasInternationalPrefix) {
                if (!digits.startsWith(selected.dial)) {
                    hint.textContent = language === 'en'
                        ? `This number must start with the selected country code +${selected.dial}.`
                        : `الرقم الدولي لا يطابق كود الدولة المختارة +${selected.dial}.`;
                    numberInput.setCustomValidity(language === 'en' ? 'Choose the matching country code.' : 'اختر كود الدولة المطابق للرقم.');
                    return false;
                }
                digits = digits.slice(selected.dial.length);
            } else if (digits.length > selected.max && digits.startsWith(selected.dial)) {
                digits = digits.slice(selected.dial.length);
            }
            if (selected.trunk && digits.startsWith(selected.trunk) && digits.length > selected.max) {
                digits = digits.slice(selected.trunk.length);
            }
            const valid = digits.length >= selected.min && digits.length <= selected.max
                && !new RegExp(`^([0-9])\\1+$`).test(digits)
                && selected.dial.length + digits.length <= 15;
            numberInput.setCustomValidity(valid ? '' : (language === 'en' ? 'Enter a valid phone number for this country.' : 'أدخل رقمًا صحيحًا ومكتملًا لهذه الدولة.'));
            hint.textContent = valid
                ? (language === 'en' ? `Valid length for ${countryName(selected, language)} (+${selected.dial}).` : `طول الرقم مناسب لـ${countryName(selected, language)} (+${selected.dial}).`)
                : (language === 'en' ? `Enter ${selected.min === selected.max ? selected.min : `${selected.min}–${selected.max}`} digits after the country code.` : `أدخل ${selected.min === selected.max ? selected.min : `${selected.min}–${selected.max}`} أرقام بعد كود الدولة.`);
            return valid;
        };

        countryButton.addEventListener('click', () => {
            const opening = dropdown.hidden;
            dropdown.hidden = !opening;
            countryButton.setAttribute('aria-expanded', opening ? 'true' : 'false');
            if (opening) {
                search.focus();
                renderCountries();
            }
        });
        search.addEventListener('input', renderCountries);
        numberInput.addEventListener('input', validateNumber);
        numberInput.addEventListener('blur', validateNumber);
        document.addEventListener('click', (event) => {
            if (!field.contains(event.target)) {
                dropdown.hidden = true;
                countryButton.setAttribute('aria-expanded', 'false');
            }
        });
        form?.addEventListener('submit', (event) => {
            if (!validateNumber()) {
                event.preventDefault();
                numberInput.reportValidity();
                numberInput.focus();
            }
        });

        setCountry(selected);
    });

    document.querySelectorAll('[data-flight-traveler-picker]').forEach((picker) => {
        const selects = Object.fromEntries([...picker.querySelectorAll('[data-flight-traveler-count]')]
            .map((select) => [select.dataset.flightTravelerCount, select]));
        const totalInput = document.getElementById('guests');
        const totalLabel = document.querySelector('[data-traveler-total]');
        const isEnglish = picker.dataset.isEnglish === '1';
        const values = {
            adults: Number.parseInt(picker.dataset.adults, 10) || 1,
            children: Number.parseInt(picker.dataset.children, 10) || 0,
            infants: Number.parseInt(picker.dataset.infants, 10) || 0,
        };
        const labels = {
            adults: isEnglish ? 'adult' : 'بالغ',
            children: isEnglish ? 'children' : 'أطفال',
            infants: isEnglish ? 'infants' : 'رضّع',
        };
        Object.entries(selects).forEach(([kind, select]) => {
            const min = kind === 'adults' ? 1 : 0;
            for (let amount = min; amount <= 6; amount += 1) {
                const option = document.createElement('option');
                option.value = String(amount);
                option.textContent = String(amount);
                select.append(option);
            }
        });

        const maximum = (kind) => {
            if (kind === 'adults') return 6 - values.children - values.infants;
            if (kind === 'children') return 6 - values.adults - values.infants;
            return Math.min(values.adults, 6 - values.adults - values.children);
        };
        const render = (changed = null) => {
            if (values.infants > values.adults) values.infants = values.adults;
            if (values.adults + values.children + values.infants > 6) {
                if (changed === 'children') {
                    values.children = Math.max(0, 6 - values.adults - values.infants);
                } else if (changed === 'infants') {
                    values.infants = Math.max(0, Math.min(values.adults, 6 - values.adults - values.children));
                } else {
                    values.children = Math.max(0, Math.min(values.children, 6 - values.adults - values.infants));
                    values.infants = Math.max(0, Math.min(values.infants, values.adults, 6 - values.adults - values.children));
                }
            }
            Object.entries(selects).forEach(([kind, select]) => {
                [...select.options].forEach((option) => {
                    option.disabled = Number(option.value) > maximum(kind);
                });
                select.value = String(values[kind]);
                select._wijhaSelectSync?.();
            });
            const total = values.adults + values.children + values.infants;
            if (totalInput) totalInput.value = String(total);
            if (totalLabel) {
                totalLabel.textContent = isEnglish
                    ? `Total travelers: ${total} (${values.adults} ${labels.adults}, ${values.children} ${labels.children}, ${values.infants} ${labels.infants})`
                    : `إجمالي المسافرين: ${total} (${values.adults} ${labels.adults}، ${values.children} ${labels.children}، ${values.infants} ${labels.infants})`;
            }
        };

        render();
        Object.entries(selects).forEach(([kind, select]) => {
            select.addEventListener('change', () => {
                values[kind] = Number.parseInt(select.value, 10) || 0;
                render(kind);
                const target = new URL(window.location.href);
                target.searchParams.set('adults', String(values.adults));
                target.searchParams.set('children', String(values.children));
                target.searchParams.set('infants', String(values.infants));
                target.searchParams.set('guests', String(values.adults + values.children + values.infants));
                window.location.assign(target.toString());
            });
        });
    });
})();
