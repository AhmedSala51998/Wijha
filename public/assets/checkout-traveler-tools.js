(() => {
    const isEnglish = document.getElementById('passengers')?.dataset.passportLanguage === 'en';
    const text = (ar, en) => isEnglish ? en : ar;
    let pdfJsPromise = null;
    const mrzRegionCodes = Object.fromEntries(('ABW:AW AFG:AF AGO:AO AIA:AI ALA:AX ALB:AL AND:AD ARE:AE ARG:AR ARM:AM ASM:AS ATA:AQ ATF:TF ATG:AG AUS:AU AUT:AT AZE:AZ BDI:BI BEL:BE BEN:BJ BES:BQ BFA:BF BGD:BD BGR:BG BHR:BH BHS:BS BIH:BA BLM:BL BLR:BY BLZ:BZ BMU:BM BOL:BO BRA:BR BRB:BB BRN:BN BTN:BT BVT:BV BWA:BW CAF:CF CAN:CA CCK:CC CHE:CH CHL:CL CHN:CN CIV:CI CMR:CM COD:CD COG:CG COK:CK COL:CO COM:KM CPV:CV CRI:CR CUB:CU CUW:CW CXR:CX CYM:KY CYP:CY CZE:CZ DEU:DE DJI:DJ DMA:DM DNK:DK DOM:DO DZA:DZ ECU:EC EGY:EG ERI:ER ESH:EH ESP:ES EST:EE ETH:ET FIN:FI FJI:FJ FLK:FK FRA:FR FRO:FO FSM:FM GAB:GA GBR:GB GEO:GE GGY:GG GHA:GH GIB:GI GIN:GN GLP:GP GMB:GM GNB:GW GNQ:GQ GRC:GR GRD:GD GRL:GL GTM:GT GUF:GF GUM:GU GUY:GY HKG:HK HMD:HM HND:HN HRV:HR HTI:HT HUN:HU IDN:ID IMN:IM IND:IN IOT:IO IRL:IE IRN:IR IRQ:IQ ISL:IS ISR:IL ITA:IT JAM:JM JEY:JE JOR:JO JPN:JP KAZ:KZ KEN:KE KGZ:KG KHM:KH KIR:KI KNA:KN KOR:KR KWT:KW LAO:LA LBN:LB LBR:LR LBY:LY LCA:LC LIE:LI LKA:LK LSO:LS LTU:LT LUX:LU LVA:LV MAC:MO MAF:MF MAR:MA MCO:MC MDA:MD MDG:MG MDV:MV MEX:MX MHL:MH MKD:MK MLI:ML MLT:MT MMR:MM MNE:ME MNG:MN MNP:MP MOZ:MZ MRT:MR MSR:MS MTQ:MQ MUS:MU MWI:MW MYS:MY MYT:YT NAM:NA NCL:NC NER:NE NFK:NF NGA:NG NIC:NI NIU:NU NLD:NL NOR:NO NPL:NP NRU:NR NZL:NZ OMN:OM PAK:PK PAN:PA PCN:PN PER:PE PHL:PH PLW:PW PNG:PG POL:PL PRI:PR PRK:KP PRT:PT PRY:PY PSE:PS PYF:PF QAT:QA REU:RE ROU:RO RUS:RU RWA:RW SAU:SA SDN:SD SEN:SN SGP:SG SGS:GS SHN:SH SJM:SJ SLB:SB SLE:SL SLV:SV SMR:SM SOM:SO SPM:PM SRB:RS SSD:SS STP:ST SUR:SR SVK:SK SVN:SI SWE:SE SWZ:SZ SXM:SX SYC:SC SYR:SY TCA:TC TCD:TD TGO:TG THA:TH TJK:TJ TKL:TK TKM:TM TLS:TL TON:TO TTO:TT TUN:TN TUR:TR TUV:TV TWN:TW TZA:TZ UGA:UG UKR:UA UMI:UM URY:UY USA:US UZB:UZ VAT:VA VCT:VC VEN:VE VGB:VG VIR:VI VNM:VN VUT:VU WLF:WF WSM:WS YEM:YE ZAF:ZA ZMB:ZM ZWE:ZW').split(' ').map((pair) => pair.split(':')));
    const regionNames = typeof Intl.DisplayNames === 'function'
        ? new Intl.DisplayNames([isEnglish ? 'en' : 'ar'], { type: 'region' })
        : null;
    const regionNamesEnglish = typeof Intl.DisplayNames === 'function'
        ? new Intl.DisplayNames(['en'], { type: 'region' })
        : null;
    const countryNameForMrz = (code) => {
        const region = mrzRegionCodes[code];
        return regionNames && region ? regionNames.of(region) : code;
    };

    async function loadPdfJs() {
        if (!pdfJsPromise) {
            pdfJsPromise = import('https://cdn.jsdelivr.net/npm/pdfjs-dist@6.5.438/build/pdf.mjs')
                .then((pdfjs) => {
                    pdfjs.GlobalWorkerOptions.workerSrc =
                        'https://cdn.jsdelivr.net/npm/pdfjs-dist@6.5.438/build/pdf.worker.mjs';
                    return pdfjs;
                })
                .catch((error) => {
                    pdfJsPromise = null;
                    throw error;
                });
        }
        return pdfJsPromise;
    }

    async function loadPassportPages(file, isPdf) {
        if (!isPdf) {
            const image = await createImageBitmap(file);
            return [{ image, dispose: () => image.close() }];
        }

        const pdfjs = await loadPdfJs();
        const pdfDocument = await pdfjs.getDocument({ data: await file.arrayBuffer() }).promise;
        const pages = [];
        try {
            // Passport data pages are usually among the first pages. Limit the work to keep it responsive.
            for (let pageNumber = 1; pageNumber <= Math.min(pdfDocument.numPages, 4); pageNumber += 1) {
                const page = await pdfDocument.getPage(pageNumber);
                const baseViewport = page.getViewport({ scale: 1 });
                const scale = Math.min(2.4, 2600 / Math.max(baseViewport.width, baseViewport.height));
                const viewport = page.getViewport({ scale: Math.max(1, scale) });
                const canvas = document.createElement('canvas');
                canvas.width = Math.ceil(viewport.width);
                canvas.height = Math.ceil(viewport.height);
                const context = canvas.getContext('2d', { willReadFrequently: true });
                await page.render({ canvasContext: context, viewport }).promise;
                pages.push({
                    image: canvas,
                    dispose: () => { canvas.width = 0; canvas.height = 0; },
                });
                page.cleanup();
            }
        } finally {
            await pdfDocument.destroy();
        }
        if (!pages.length) throw new Error('The PDF has no readable pages.');
        return pages;
    }

    const dateInput = document.querySelector('[data-flight-date-search]');
    dateInput?.addEventListener('change', () => {
        const routes = JSON.parse(dateInput.dataset.routes || '[]');
        const newDate = dateInput.value;
        if (!routes.length || !newDate || newDate === routes[0].date) return;
        if (!dateInput.reportValidity()) return;

        const parseDay = (day) => Date.parse(`${day}T00:00:00Z`);
        const offset = Math.round((parseDay(newDate) - parseDay(routes[0].date)) / 86400000);
        const shiftDay = (day) => {
            const date = new Date(parseDay(day) + offset * 86400000);
            return date.toISOString().slice(0, 10);
        };
        const params = new URLSearchParams({
            kind: 'flight',
            from: routes[0].from || '',
            to: routes[0].to || '',
            date: newDate,
            adults: dateInput.dataset.adults || '1',
            children: dateInput.dataset.children || '0',
            infants: dateInput.dataset.infants || '0',
            guests: String(Number(dateInput.dataset.adults || 1)
                + Number(dateInput.dataset.children || 0)
                + Number(dateInput.dataset.infants || 0)),
            cabin: dateInput.dataset.cabin || 'economy',
        });
        const trip = dateInput.dataset.trip || 'oneway';
        if (trip === 'return' && routes[1]) {
            params.set('trip', 'return');
            params.set('return_date', shiftDay(routes[1].date));
        } else if (trip === 'multi') {
            params.set('trip', 'multi');
            routes.slice(1).forEach((route) => {
                params.append('leg_from[]', route.from || '');
                params.append('leg_to[]', route.to || '');
                params.append('leg_date[]', shiftDay(route.date));
            });
        }
        if (dateInput.dataset.direct === '1') params.set('direct', '1');
        if (dateInput.dataset.baggage === '1') params.set('baggage', '1');

        dateInput.disabled = true;
        dateInput.closest('label')?.classList.add('is-searching-flight-date');
        const searchUrl = new URL(dateInput.dataset.searchUrl || '/search', window.location.href);
        searchUrl.search = params.toString();
        window.location.assign(searchUrl.toString());
    });

    let tesseractScript;
    let workerPromise;
    let activeProgress = null;
    function loadTesseract() {
        if (window.Tesseract) return Promise.resolve(window.Tesseract);
        if (tesseractScript) return tesseractScript;
        tesseractScript = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
            script.async = true;
            script.onload = () => window.Tesseract
                ? resolve(window.Tesseract)
                : reject(new Error('OCR library was not initialized.'));
            script.onerror = () => reject(new Error('OCR library could not be loaded.'));
            document.head.appendChild(script);
        });
        return tesseractScript;
    }

    async function getOcrWorker() {
        if (!workerPromise) {
            workerPromise = loadTesseract().then(async (tesseract) => {
                const worker = await tesseract.createWorker('eng', 1, {
                    logger: (event) => activeProgress?.(event),
                });
                await worker.setParameters({
                    tessedit_char_whitelist: '',
                    tessedit_pageseg_mode: '11',
                    preserve_interword_spaces: '1',
                });
                return worker;
            }).catch((error) => {
                workerPromise = null;
                throw error;
            });
        }
        return workerPromise;
    }

    function cropMrz(image, rotation = 0, startRatio = 0.48) {
        const sideways = Math.abs(rotation % 180) === 90;
        const rotatedWidth = sideways ? image.height : image.width;
        const rotatedHeight = sideways ? image.width : image.height;
        const rotated = document.createElement('canvas');
        rotated.width = rotatedWidth;
        rotated.height = rotatedHeight;
        const rotatedContext = rotated.getContext('2d');
        rotatedContext.translate(rotatedWidth / 2, rotatedHeight / 2);
        rotatedContext.rotate(rotation * Math.PI / 180);
        rotatedContext.drawImage(image, -image.width / 2, -image.height / 2);

        const sourceY = Math.floor(rotatedHeight * startRatio);
        const sourceHeight = rotatedHeight - sourceY;
        const width = Math.min(2800, Math.max(1800, rotatedWidth * 2));
        const scale = width / rotatedWidth;
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = Math.ceil(sourceHeight * scale) + 48;
        const context = canvas.getContext('2d', { willReadFrequently: true });
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.filter = 'grayscale(1) contrast(1.45)';
        context.drawImage(rotated, 0, sourceY, rotatedWidth, sourceHeight,
            0, 24, width, Math.ceil(sourceHeight * scale));
        rotated.width = 0;
        rotated.height = 0;
        return canvas;
    }

    function renderFullPassportPage(image, rotation = 0) {
        const sideways = Math.abs(rotation % 180) === 90;
        const sourceWidth = sideways ? image.height : image.width;
        const sourceHeight = sideways ? image.width : image.height;
        const scale = Math.min(2.5, Math.max(1, 2600 / Math.max(sourceWidth, sourceHeight)));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(sourceWidth * scale);
        canvas.height = Math.round(sourceHeight * scale);
        const context = canvas.getContext('2d', { willReadFrequently: true });
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.save();
        context.translate(canvas.width / 2, canvas.height / 2);
        context.rotate(rotation * Math.PI / 180);
        context.filter = 'grayscale(1) contrast(1.25)';
        context.drawImage(image, -image.width * scale / 2, -image.height * scale / 2,
            image.width * scale, image.height * scale);
        context.restore();
        return canvas;
    }

    function cleanMrzLine(value) {
        return value.toUpperCase().replace(/[^A-Z0-9<]/g, '');
    }

    function correctDigits(value) {
        return value.replace(/[OQDILZSBGAT]/g, (char) => ({
            O: '0', Q: '0', D: '0', I: '1', L: '1', Z: '2', S: '5', B: '8', G: '6', A: '4', T: '7',
        })[char]);
    }

    function mrzCheck(value, digit) {
        if (!/^\d$/.test(digit)) return false;
        const weights = [7, 3, 1];
        let total = 0;
        for (let index = 0; index < value.length; index += 1) {
            const char = value[index];
            const number = char === '<' ? 0 : /^\d$/.test(char)
                ? Number(char) : char.charCodeAt(0) - 55;
            if (number < 0 || number > 35) return false;
            total += number * weights[index % 3];
        }
        return total % 10 === Number(digit);
    }

    function recoverPassportNumber(value, checkDigit) {
        const confusable = { '0': 'O', O: '0', '1': 'I', I: '1', '2': 'Z', Z: '2',
            '5': 'S', S: '5', '6': 'G', G: '6', '8': 'B', B: '8' };
        let candidates = [''];
        for (const char of value) {
            const alternatives = [char, confusable[char]].filter(Boolean);
            candidates = candidates.flatMap((prefix) => alternatives.map((next) => prefix + next));
        }
        return candidates.find((candidate) => mrzCheck(candidate, checkDigit)) || '';
    }

    function mrzDate(value, birthDate) {
        if (!/^\d{6}$/.test(value)) return '';
        const currentYear = new Date().getFullYear();
        const twoDigitYear = Number(value.slice(0, 2));
        const year = birthDate
            ? twoDigitYear > currentYear % 100 ? 1900 + twoDigitYear : 2000 + twoDigitYear
            : 2000 + twoDigitYear;
        const month = value.slice(2, 4);
        const day = value.slice(4, 6);
        const result = `${year}-${month}-${day}`;
        const parsed = new Date(`${result}T00:00:00Z`);
        return !Number.isNaN(parsed.getTime()) && parsed.toISOString().slice(0, 10) === result ? result : '';
    }

    const visualLabels = {
        surname: ['Surname', 'Family name', 'Last name', 'Apelyido', 'Nom de famille', 'Apellido', 'Cognome', 'Sobrenome', 'Nachname', 'Фамилия', 'اسم العائلة', 'اللقب'],
        given: ['Given names', 'Given name', 'First name', 'Forenames', 'Pangalan', 'Prénom', 'Prenom', 'Nombre', 'Vorname', 'Nome', 'Имя', 'الاسم الأول', 'الأسماء'],
        middle: ['Middle name', 'Middle names', 'Pangalang gitna', 'Second name', 'Segundo nombre', 'Deuxième prénom', 'Segundo nome', 'الاسم الأوسط'],
        number: ['Passport number', 'Passport no', 'Passport #', 'Document number', 'Pasaporte blg',
            'Numero de pasaporte', 'Número de pasaporte', 'Numéro de passeport', 'Numero de passaporte', 'Reisepassnummer', 'Номер паспорта', 'رقم الجواز', 'رقم جواز السفر'],
        nationality: ['Nationality', 'Nasyonalidad', 'Nationalité', 'Nacionalidad', 'Cittadinanza',
            'Staatsangehörigkeit', 'Nacionalidade', 'Гражданство', 'الجنسية'],
        countryCode: ['Country code', 'Issuing country code', 'Kodigo ng bansa', 'Code du pays', 'Código do país', 'Ländercode', 'رمز الدولة', 'بلد الإصدار'],
        birth: ['Date of birth', 'Birth date', 'Petsa ng kapanganakan', 'Date de naissance',
            'Fecha de nacimiento', 'Geburtsdatum', 'Data di nascita', 'Дата рождения', 'تاريخ الميلاد'],
        expiry: ['Date of expiry', 'Expiry date', 'Date of expiration', 'Expiration date', 'Valid until',
            'Petsa ng bisa hanggang', "Date d'expiration", 'Fecha de expiración', 'Ablaufdatum', 'Valid until', 'Valido hasta', 'Gültig bis', 'Scadenza', 'Действителен до', 'تاريخ الانتهاء', 'تاريخ انتهاء الصلاحية'],
        place: ['Place of birth', 'Lugar ng kapanganakan', 'Place of issue', 'Lugar ng pag-isyu', 'مكان الميلاد'],
        sex: ['Sex', 'Gender', 'Kasarian', 'الجنس'],
        issued: ['Date of issue', 'Issued on', 'Petsa ng pagkakaloob', 'تاريخ الإصدار'],
        authority: ['Issuing authority', 'Authority', 'Maykapangyarihang nagkaloob', 'جهة الإصدار'],
    };

    function normalizedLabel(value) {
        return value.toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9\u0600-\u06ff]+/g, ' ').trim();
    }

    function extractLabeledValue(lines, labels) {
        for (let index = 0; index < lines.length; index += 1) {
            const line = lines[index].trim();
            for (const label of [...labels].sort((a, b) => b.length - a.length)) {
                const labelIndex = line.toLocaleLowerCase().indexOf(label.toLocaleLowerCase());
                if (labelIndex < 0) continue;
                const rest = valueBeforeNextLabel(line.slice(labelIndex + label.length));
                if (rest && !visualLabelLine(rest)) return rest;
                const next = (lines[index + 1] || '').trim();
                const nextValue = valueBeforeNextLabel(next);
                if (nextValue && !visualLabelLine(nextValue)) return nextValue;
            }
        }
        return '';
    }

    function valueBeforeNextLabel(value) {
        const labels = Object.values(visualLabels).flat();
        const lower = value.toLocaleLowerCase();
        let end = value.length;
        for (const label of labels) {
            const position = lower.indexOf(label.toLocaleLowerCase());
            if (position > 0) end = Math.min(end, position);
        }
        return value.slice(0, end).replace(/^[\s:：#./-]+|[\s:：#./-]+$/g, '').trim();
    }

    function visualLabelLine(value) {
        const key = normalizedLabel(value);
        return Object.values(visualLabels).flat().some((label) => {
            const normalized = normalizedLabel(label);
            return key === normalized || key.startsWith(`${normalized} `);
        });
    }

    function parseVisualDate(raw) {
        const value = raw.toUpperCase().replace(/[٠-٩۰-۹]/g, (digit) => String('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'.indexOf(digit) % 10))
            .replace(/[|]/g, '1').replace(/,/g, ' ').trim();
        const months = { JAN: '01', JANUARY: '01', FEB: '02', FEBRUARY: '02', MAR: '03', MARCH: '03',
            APR: '04', APRIL: '04', MAY: '05', JUN: '06', JUNE: '06', JUL: '07', JULY: '07',
            AUG: '08', AUGUST: '08', SEP: '09', SEPT: '09', SEPTEMBER: '09', OCT: '10', OCTOBER: '10',
            NOV: '11', NOVEMBER: '11', DEC: '12', DECEMBER: '12' };
        let match = value.match(/\b(\d{1,2})\s+([A-Z]{3,9})\s+(\d{4})\b/);
        if (match && months[match[2]]) return validIsoDate(`${match[3]}-${months[match[2]]}-${match[1].padStart(2, '0')}`);
        match = value.match(/\b([A-Z]{3,9})\s+(\d{1,2})\s+(\d{4})\b/);
        if (match && months[match[1]]) return validIsoDate(`${match[3]}-${months[match[1]]}-${match[2].padStart(2, '0')}`);
        match = value.match(/\b(\d{4})[-/. ](\d{1,2})[-/. ](\d{1,2})\b/);
        if (match) return validIsoDate(`${match[1]}-${match[2].padStart(2, '0')}-${match[3].padStart(2, '0')}`);
        match = value.match(/\b(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})\b/);
        if (match && Number(match[1]) > 12) return validIsoDate(`${match[3]}-${match[2].padStart(2, '0')}-${match[1].padStart(2, '0')}`);
        if (match && Number(match[2]) > 12) return validIsoDate(`${match[3]}-${match[1].padStart(2, '0')}-${match[2].padStart(2, '0')}`);
        return '';
    }

    function validIsoDate(value) {
        const date = new Date(`${value}T00:00:00Z`);
        return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value ? value : '';
    }

    function countryCodeFromVisual(value) {
        const code = value.toUpperCase().replace(/[^A-Z]/g, '');
        if (/^[A-Z]{3}$/.test(code) && mrzRegionCodes[code]) return code;
        if (/^[A-Z]{2}$/.test(code)) {
            return Object.entries(mrzRegionCodes).find(([, alpha2]) => alpha2 === code)?.[0] || '';
        }
        const target = normalizedLabel(value);
        for (const [alpha3, alpha2] of Object.entries(mrzRegionCodes)) {
            const english = regionNamesEnglish?.of(alpha2) || '';
            const localized = regionNames?.of(alpha2) || '';
            if (target === normalizedLabel(english) || target === normalizedLabel(localized)) return alpha3;
        }
        if (/^filipin[oa]s?$/i.test(value.trim())) return 'PHL';
        return '';
    }

    function parseVisualPassportText(ocrText) {
        const lines = ocrText.split(/\r?\n/).map((line) => line.replace(/[|]/g, ' ').trim()).filter(Boolean);
        const surname = extractLabeledValue(lines, visualLabels.surname);
        const given = extractLabeledValue(lines, visualLabels.given);
        const middle = extractLabeledValue(lines, visualLabels.middle);
        const fullName = [given, middle, surname].filter(Boolean).join(' ')
            .replace(/[^\p{L}\p{M} '-]/gu, ' ').replace(/\s+/g, ' ').trim();
        const passportNumber = extractLabeledValue(lines, visualLabels.number)
            .toUpperCase().replace(/[^A-Z0-9]/g, '');
        const nationality = extractLabeledValue(lines, visualLabels.nationality)
            .replace(/[^\p{L}\p{M} '-]/gu, ' ').replace(/\s+/g, ' ').trim();
        const countryCode = extractLabeledValue(lines, visualLabels.countryCode);
        const birthDate = parseVisualDate(extractLabeledValue(lines, visualLabels.birth));
        const passportExpiry = parseVisualDate(extractLabeledValue(lines, visualLabels.expiry));
        if (![fullName, passportNumber, nationality, birthDate, passportExpiry].some(Boolean)) return null;
        const issuer = countryCodeFromVisual(countryCode || nationality);
        return {
            name: fullName,
            nationality,
            issuer: issuer || 'OTHER',
            issuerName: issuer ? countryNameForMrz(issuer) : '',
            passportNumber: passportNumber.length >= 5 ? passportNumber : '',
            birthDate,
            passportExpiry,
            visualRead: true,
        };
    }

    function parsePassportMrz(ocrText) {
        const rows = ocrText.split(/\r?\n/).map(cleanMrzLine).filter((row) => row.length >= 20)
            .map((sourceRow) => {
                let row = sourceRow;
                // Tesseract often mistakes the TD3 filler '<' after the document type for a letter,
                // or drops it. Repair that one character when an ISO issuer code confirms the shift.
                if (row[0] === 'P' && row[1] !== '<') {
                    if (mrzRegionCodes[row.slice(2, 5)]) row = `${row[0]}<${row.slice(2)}`;
                    else if (mrzRegionCodes[row.slice(1, 4)]) row = `${row[0]}<${row.slice(1)}`;
                }
                // Long runs of L in the names area are commonly OCR'd filler characters.
                if (row[0] === 'P') row = row.slice(0, 8) + row.slice(8).replace(/L{3,}/g, '<<');
                return row;
            });
        const mrzPairs = [];
        for (let firstIndex = 0; firstIndex < rows.length - 1; firstIndex += 1) {
            const line1 = rows[firstIndex];
            if (!/^P[<A-Z]/.test(line1) || !line1.includes('<<')) continue;
            // OCR may emit a barcode/noise row between the two MRZ rows. Try the next few
            // text rows instead of requiring them to be adjacent in Tesseract's output.
            for (let secondIndex = firstIndex + 1;
                secondIndex < Math.min(rows.length, firstIndex + 5); secondIndex += 1) {
                if (rows[secondIndex].length >= 28 && rows[secondIndex].length <= 50) {
                    mrzPairs.push([line1, rows[secondIndex]]);
                }
            }
        }

        let parsed = null;
        for (const [rawLine1, rawLine2] of mrzPairs) {
            for (const width of [44, 36]) {
                const fitLine1 = (row) => row.length >= 12 && row.length <= width + 6
                    ? row.padEnd(width, '<').slice(0, width) : '';
                const line1 = fitLine1(rawLine1);
                if (!line1 || rawLine2.length < width - 16 || rawLine2.length > width + 6) continue;
                const line2Candidates = [rawLine2.padEnd(width, '<').slice(0, width)];
                if (rawLine2.length < width && /\d$/.test(rawLine2)) {
                    const suffixLength = width === 44 && /\d{2}$/.test(rawLine2) ? 2 : 1;
                    const suffix = rawLine2.slice(-suffixLength);
                    line2Candidates.push(rawLine2.slice(0, -suffixLength)
                        .padEnd(width - suffixLength, '<') + suffix);
                }
                for (let candidateLine2 of [...new Set(line2Candidates)]) {
                    const compositeIndex = width - 1;
                    const digitIndexes = [9, ...Array.from({ length: 7 }, (_, i) => i + 13),
                        19, ...Array.from({ length: 7 }, (_, i) => i + 21), 27,
                        ...(width === 44 ? [42, 43] : [34, 35])];
                    candidateLine2 = candidateLine2.split('');
                    for (const index of digitIndexes) candidateLine2[index] = correctDigits(candidateLine2[index]);
                    candidateLine2 = candidateLine2.join('');
                    const documentNumber = recoverPassportNumber(candidateLine2.slice(0, 9), candidateLine2[9]);
                    if (!documentNumber) continue;
                    const line2 = documentNumber + candidateLine2.slice(9);
                    const passportNumber = documentNumber.replace(/</g, '').trim();
                    const birth = line2.slice(13, 19);
                    const expiry = line2.slice(21, 27);
                    const composite = line2.slice(0, 10) + line2.slice(13, 20)
                        + line2.slice(21, compositeIndex);
                    if (!passportNumber || !mrzCheck(birth, line2[19])
                        || !mrzCheck(expiry, line2[27])
                        || !mrzCheck(composite, line2[compositeIndex])) continue;

                    parsed = { line1, line2, passportNumber, birth, expiry };
                    break;
                }
                if (parsed) break;
            }
            if (parsed) break;
        }
        let checksPassed = true;
        if (!parsed) {
            // OCR can misread a check digit while the visible identity fields remain clear.
            // Recover the fixed ICAO positions, mark them unverified, and let the traveler review.
            for (const [rawLine1, rawLine2] of mrzPairs) {
                for (const width of [44, 36]) {
                    const line1 = rawLine1.padEnd(width, '<').slice(0, width);
                    if (rawLine2.length < width - 14 || rawLine2.length > width + 6) continue;
                    const line2Chars = rawLine2.padEnd(width, '<').slice(0, width).split('');
                    for (const index of [9, ...Array.from({ length: 6 }, (_, i) => i + 13),
                        19, ...Array.from({ length: 6 }, (_, i) => i + 21), 27]) {
                        if (index < line2Chars.length) line2Chars[index] = correctDigits(line2Chars[index]);
                    }
                    const line2 = line2Chars.join('');
                    const passportNumber = line2.slice(0, 9).replace(/</g, '').trim();
                    const birth = line2.slice(13, 19);
                    const expiry = line2.slice(21, 27);
                    const nationality = line2.slice(10, 13).replace(/[01245678]/g, (char) => ({
                        0: 'O', 1: 'I', 2: 'Z', 4: 'A', 5: 'S', 6: 'G', 7: 'T', 8: 'B',
                    })[char]);
                    const issuer = line1.slice(2, 5).replace(/[01245678]/g, (char) => ({
                        0: 'O', 1: 'I', 2: 'Z', 4: 'A', 5: 'S', 6: 'G', 7: 'T', 8: 'B',
                    })[char]);
                    const birthDate = mrzDate(birth, true);
                    const passportExpiry = mrzDate(expiry, false);
                    if (!/^[A-Z0-9]{5,9}$/.test(passportNumber)
                        || !/^[A-Z]{3}$/.test(nationality)
                        || !/^[A-Z]{3}$/.test(issuer)
                        || !birthDate || !passportExpiry) continue;

                    parsed = { line1, line2, passportNumber, birth, expiry };
                    checksPassed = false;
                    break;
                }
                if (parsed) break;
            }
        }
        if (!parsed) return null;
        const { line1, line2, passportNumber, birth, expiry } = parsed;

        const nameParts = line1.slice(5).replace(/L{3,}/g, '<<').split('<<');
        const cleanNamePart = (value) => value.split('<')
            .map((part) => part.replace(/[^A-Z]/g, '').trim())
            .filter((part) => {
                if (!part || /^(?:([A-Z])\1{2,}|([A-Z]{2})\2+)$/i.test(part)) return false;
                return part.length < 5 || new Set(part).size / part.length >= 0.5;
            })
            .join(' ');
        const surname = cleanNamePart(nameParts.shift() || '');
        const givenNames = cleanNamePart(nameParts.join(' '));
        const issuer = line1.slice(2, 5).replace(/[01245678]/g, (char) => ({
            0: 'O', 1: 'I', 2: 'Z', 4: 'A', 5: 'S', 6: 'G', 7: 'T', 8: 'B',
        })[char]);
        const nationality = line2.slice(10, 13).replace(/[01245678]/g, (char) => ({
            0: 'O', 1: 'I', 2: 'Z', 4: 'A', 5: 'S', 6: 'G', 7: 'T', 8: 'B',
        })[char]);
        const fullName = [givenNames, surname].filter(Boolean).join(' ');
        const birthDate = mrzDate(birth, true);
        const passportExpiry = mrzDate(expiry, false);
        if (fullName.length < 2 || !/^[A-Z]{3}$/.test(nationality)
            || !/^[A-Z]{3}$/.test(issuer) || !birthDate || !passportExpiry) return null;
        const names = { SAU: ['السعودية', 'Saudi Arabia'], EGY: ['مصر', 'Egypt'],
            JOR: ['الأردن', 'Jordan'], PAK: ['باكستان', 'Pakistan'], IND: ['الهند', 'India'],
            PHL: ['الفلبين', 'Philippines'], BGD: ['بنغلاديش', 'Bangladesh'],
            IDN: ['إندونيسيا', 'Indonesia'], ARE: ['الإمارات', 'United Arab Emirates'],
            YEM: ['اليمن', 'Yemen'], SYR: ['سوريا', 'Syria'], LBN: ['لبنان', 'Lebanon'],
            SDN: ['السودان', 'Sudan'], TUR: ['تركيا', 'Türkiye'], GBR: ['المملكة المتحدة', 'United Kingdom'],
            USA: ['الولايات المتحدة', 'United States'], CAN: ['كندا', 'Canada'], FRA: ['فرنسا', 'France'],
            DEU: ['ألمانيا', 'Germany'], CHN: ['الصين', 'China'], NPL: ['نيبال', 'Nepal'], LKA: ['سريلانكا', 'Sri Lanka'],
            ETH: ['إثيوبيا', 'Ethiopia'], KEN: ['كينيا', 'Kenya'], MAR: ['المغرب', 'Morocco'],
            TUN: ['تونس', 'Tunisia'], IRQ: ['العراق', 'Iraq'],
        };

        return {
            name: fullName,
            nationality: names[nationality]?.[isEnglish ? 1 : 0] || countryNameForMrz(nationality),
            issuer: issuer === 'USA' && /^[A-Z]\d{8}$/.test(passportNumber) ? 'USA'
                : issuer === 'CHN' && /^(?:[GE]\d{8}|E[A-HJ-NP-Z]\d{7})$/.test(passportNumber) ? 'CHN'
                    : issuer === 'USA' || issuer === 'CHN' ? 'OTHER'
                        : /^[A-Z]{3}$/.test(issuer) ? issuer : 'OTHER',
            issuerName: names[issuer]?.[isEnglish ? 1 : 0] || countryNameForMrz(issuer),
            passportNumber,
            birthDate,
            passportExpiry,
            mrzVerified: checksPassed,
            visualRead: !checksPassed,
        };
    }

    const previewUrls = new WeakMap();
    let ocrBusy = false;
    let passportLightbox = null;
    let lightboxScale = 1;
    let lightboxOffset = { x: 0, y: 0 };
    let lightboxDrag = null;

    function ensurePassportLightbox() {
        if (passportLightbox) return passportLightbox;
        passportLightbox = document.createElement('dialog');
        passportLightbox.className = 'passport-lightbox';
        passportLightbox.setAttribute('aria-label', text('معاينة الجواز', 'Passport preview'));
        passportLightbox.innerHTML = `
            <section class="passport-lightbox-shell">
                <header class="passport-lightbox-toolbar">
                    <strong>${text('معاينة صفحة الجواز', 'Passport page preview')}</strong>
                    <div class="passport-lightbox-actions">
                        <button type="button" data-lightbox-zoom="out" aria-label="${text('تصغير', 'Zoom out')}">−</button>
                        <output data-lightbox-zoom-label>100%</output>
                        <button type="button" data-lightbox-zoom="in" aria-label="${text('تكبير', 'Zoom in')}">+</button>
                        <button type="button" data-lightbox-zoom="reset">${text('ملاءمة', 'Fit')}</button>
                        <button type="button" class="passport-lightbox-close" data-lightbox-close aria-label="${text('إغلاق المعاينة', 'Close preview')}">×</button>
                    </div>
                </header>
                <div class="passport-lightbox-stage" data-lightbox-stage></div>
                <p class="passport-lightbox-hint">${text('استخدم عجلة الفأرة للتكبير، واسحب الصورة لتحريكها.', 'Use the mouse wheel to zoom and drag to pan.')}</p>
            </section>`;
        document.body.appendChild(passportLightbox);
        passportLightbox.addEventListener('click', (event) => {
            if (event.target === passportLightbox || event.target.closest('[data-lightbox-close]')) {
                passportLightbox.close();
                return;
            }
            const zoomButton = event.target.closest('[data-lightbox-zoom]');
            if (!zoomButton) return;
            const action = zoomButton.dataset.lightboxZoom;
            setPassportLightboxZoom(action === 'in' ? lightboxScale + 0.25
                : action === 'out' ? lightboxScale - 0.25 : 1);
        });
        passportLightbox.addEventListener('close', () => {
            const stage = passportLightbox.querySelector('[data-lightbox-stage]');
            if (stage) stage.replaceChildren();
            lightboxScale = 1;
            lightboxOffset = { x: 0, y: 0 };
        });
        const stage = passportLightbox.querySelector('[data-lightbox-stage]');
        stage.addEventListener('wheel', (event) => {
            event.preventDefault();
            setPassportLightboxZoom(lightboxScale + (event.deltaY < 0 ? 0.15 : -0.15));
        }, { passive: false });
        stage.addEventListener('pointerdown', (event) => {
            if (lightboxScale <= 1 || event.target === stage) return;
            lightboxDrag = { x: event.clientX - lightboxOffset.x, y: event.clientY - lightboxOffset.y };
            stage.setPointerCapture(event.pointerId);
        });
        stage.addEventListener('pointermove', (event) => {
            if (!lightboxDrag) return;
            lightboxOffset = { x: event.clientX - lightboxDrag.x, y: event.clientY - lightboxDrag.y };
            applyPassportLightboxTransform();
        });
        ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((name) =>
            stage.addEventListener(name, () => { lightboxDrag = null; }));
        return passportLightbox;
    }

    function applyPassportLightboxTransform() {
        const media = passportLightbox?.querySelector('[data-lightbox-media]');
        if (media) media.style.transform = `translate(${lightboxOffset.x}px, ${lightboxOffset.y}px) scale(${lightboxScale})`;
        const label = passportLightbox?.querySelector('[data-lightbox-zoom-label]');
        if (label) label.textContent = `${Math.round(lightboxScale * 100)}%`;
    }

    function setPassportLightboxZoom(scale) {
        lightboxScale = Math.min(5, Math.max(0.6, scale));
        if (lightboxScale === 1) lightboxOffset = { x: 0, y: 0 };
        applyPassportLightboxTransform();
    }

    function openPassportLightbox(card) {
        const input = card?.querySelector('[data-passport-image]');
        const file = input?.files?.[0];
        const url = card ? previewUrls.get(card) || window.WijhaPassportPreviews[Number(card.dataset.passengerIndex)] : null;
        if (!url) return;
        const dialog = ensurePassportLightbox();
        const stage = dialog.querySelector('[data-lightbox-stage]');
        const isPdf = file?.type === 'application/pdf' || /\.pdf$/i.test(file?.name || '');
        const media = document.createElement(isPdf ? 'iframe' : 'img');
        media.dataset.lightboxMedia = '';
        if (isPdf) {
            media.title = text('معاينة ملف الجواز PDF', 'Passport PDF preview');
            media.src = url;
        } else {
            media.alt = text('صورة صفحة بيانات الجواز', 'Passport data page');
            media.src = url;
        }
        stage.replaceChildren(media);
        lightboxScale = 1;
        lightboxOffset = { x: 0, y: 0 };
        applyPassportLightboxTransform();
        if (!dialog.open) dialog.showModal();
    }

    document.addEventListener('change', async (event) => {
        const input = event.target.closest('[data-passport-image]');
        if (!input) return;
        const file = input.files?.[0];
        if (!file) return;
        const card = input.closest('.passenger');
        const previewBox = card?.querySelector('[data-passport-preview-box]');
        const preview = card?.querySelector('[data-passport-preview]');
        const status = card?.querySelector('[data-passport-status]');
        if (!card || !previewBox || !preview || !status) return;

        const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
        if ((!file.type.startsWith('image/') && !isPdf) || file.size > 20 * 1024 * 1024) {
            status.textContent = text('اختر صورة أو PDF واضحًا لا يتجاوز حجمه 20 ميجابايت.',
                'Choose a clear image or PDF up to 20 MB.');
            previewBox.hidden = false;
            return;
        }
        const previewIndex = Number(card.dataset.passengerIndex);
        const previousUrl = previewUrls.get(card) || window.WijhaPassportPreviews[previewIndex];
        if (passportLightbox?.open) passportLightbox.close();
        if (previousUrl) URL.revokeObjectURL(previousUrl);
        const previewUrl = URL.createObjectURL(file);
        previewUrls.set(card, previewUrl);
        window.WijhaPassportPreviews[previewIndex] = previewUrl;
        if (isPdf) {
            const frame = document.createElement('iframe');
            frame.dataset.passportPreview = '';
            frame.title = text('معاينة ملف الجواز', 'Passport file preview');
            frame.src = previewUrl;
            preview.replaceWith(frame);
        } else {
            let imagePreview = preview;
            if (preview.tagName !== 'IMG') {
                imagePreview = document.createElement('img');
                imagePreview.dataset.passportPreview = '';
                imagePreview.alt = text('معاينة صورة الجواز', 'Passport image preview');
                preview.replaceWith(imagePreview);
            }
            imagePreview.src = previewUrl;
        }
        previewBox.hidden = false;
        status.classList.remove('is-error', 'is-success');
        status.textContent = text('جارٍ قراءة بيانات صفحة الجواز…', 'Reading the passport data page…');
        input.disabled = true;

        while (ocrBusy) {
            status.textContent = text('الصورة في قائمة القراءة…', 'Your image is queued for reading…');
            await new Promise((resolve) => window.setTimeout(resolve, 120));
        }
        ocrBusy = true;
        try {
            let details = null;
            status.textContent = isPdf
                ? text('جارٍ فتح صفحات PDF داخل المتصفح…', 'Opening PDF pages in your browser…')
                : text('جارٍ تجهيز الصورة داخل المتصفح…', 'Preparing the image in your browser…');

            const pages = await loadPassportPages(file, isPdf);
            try {
                const worker = await getOcrWorker();
                activeProgress = (progress) => {
                    if (progress.status === 'recognizing text' && Number.isFinite(progress.progress)) {
                        status.textContent = text(`جارٍ قراءة البيانات… ${Math.round(progress.progress * 100)}٪`,
                            `Reading data… ${Math.round(progress.progress * 100)}%`);
                    }
                };

                for (let pageIndex = 0; pageIndex < pages.length && !details; pageIndex += 1) {
                    const image = pages[pageIndex].image;
                    let fullPageText = '';
                    let mrzText = '';
                    status.textContent = isPdf
                        ? text(`قراءة صفحة PDF ${pageIndex + 1} من ${pages.length}…`, `Reading PDF page ${pageIndex + 1} of ${pages.length}…`)
                        : text('جارٍ قراءة صفحة الجواز…', 'Reading the passport page…');

                    const candidates = [
                        { rotation: 0, start: 0.72 },
                        { rotation: 0, start: 0.64 },
                        { rotation: 0, start: 0.54 },
                        { rotation: 90, start: 0.62 },
                        { rotation: 270, start: 0.62 },
                        { rotation: 180, start: 0.62 },
                    ];
                    await worker.setParameters({
                        tessedit_char_whitelist: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789<',
                        tessedit_pageseg_mode: '6',
                        preserve_interword_spaces: '1',
                    });
                    for (let index = 0; index < candidates.length && !details; index += 1) {
                        const candidate = candidates[index];
                        status.textContent = text(
                            `نفحص سطور بيانات الجواز… (${index + 1}/${candidates.length})`,
                            `Reading passport MRZ lines… (${index + 1}/${candidates.length})`
                        );
                        const canvas = cropMrz(image, candidate.rotation, candidate.start);
                        try {
                            const result = await worker.recognize(canvas);
                            const recognizedText = result.data.text || '';
                            mrzText += `\n${recognizedText}`;
                            details = parsePassportMrz(recognizedText);
                        } finally {
                            canvas.width = 0;
                            canvas.height = 0;
                        }
                    }

                    if (!details) {
                        status.textContent = text('لم تظهر بيانات MRZ بوضوح؛ نفحص صفحة الجواز كاملة…',
                            'MRZ was not clear; scanning the full passport page…');
                    }
                    const rotations = [0, 90, 270, 180];
                    await worker.setParameters({
                        tessedit_char_whitelist: '',
                        tessedit_pageseg_mode: '11',
                        preserve_interword_spaces: '1',
                    });
                    for (let index = 0; index < rotations.length && !details; index += 1) {
                        const rotation = rotations[index];
                        status.textContent = text(
                            `نقرأ الصفحة كاملة ونجرب الاتجاه المناسب… (${index + 1}/${rotations.length})`,
                            `Reading the full page in different orientations… (${index + 1}/${rotations.length})`
                        );
                        const canvas = renderFullPassportPage(image, rotation);
                        try {
                            const result = await worker.recognize(canvas);
                            const recognizedText = result.data.text || '';
                            fullPageText += `\n${recognizedText}`;
                            mrzText += `\n${recognizedText}`;
                            details = parsePassportMrz(recognizedText);
                        } finally {
                            canvas.width = 0;
                            canvas.height = 0;
                        }
                    }

                    if (!details) details = parsePassportMrz(mrzText);
                    // Visual OCR is only a fallback after every MRZ orientation/crop was tried.
                    if (!details) details = parseVisualPassportText(fullPageText);
                }
            } finally {
                pages.forEach((page) => page.dispose());
            }
            if (!details) {
                status.textContent = text('لم نتمكن من تأكيد القراءة. أدخل البيانات يدويًا أو جرّب صورة أوضح.',
                    'We could not verify the reading. Enter the details manually or try a clearer photo.');
                status.classList.add('is-error');
                return;
            }
            const fields = {
                'passenger_name[]': details.name,
                'nationality[]': details.nationality,
                'passport_issue_country[]': details.issuer,
                'birth_date[]': details.birthDate,
                'passport_number[]': details.passportNumber,
                'passport_expiry[]': details.passportExpiry,
            };
            Object.entries(fields).forEach(([name, value]) => {
                const field = card.querySelector(`[name="${name}"]`);
                if (field && value) {
                    if (name === 'passport_issue_country[]'
                        && ![...field.options].some((option) => option.value === value)) {
                        const option = document.createElement('option');
                        option.value = value;
                        option.textContent = `${details.issuerName} (${value})`;
                        field.insertBefore(option, field.firstChild);
                    }
                    field.value = value;
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                    field.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
            status.textContent = details.mrzVerified === false
                    ? text('قرأنا البيانات، لكن تعذر التحقق من رموز MRZ. راجع كل حقل قبل المتابعة.',
                        'We read the fields, but could not validate the MRZ checks. Review every field before continuing.')
                    : details.visualRead
                    ? text('استخرجنا البيانات الظاهرة من صفحة الجواز. راجع الحقول وأكمل أي خانة ناقصة.',
                        'Details were read from the passport page. Review them and fill any missing fields.')
                    : text('تمت القراءة مع التحقق من رموز الجواز. راجع البيانات ويمكنك تعديلها.',
                        'Details were read and MRZ checks passed. Review and edit the fields as needed.');
            status.classList.remove('is-error');
            status.classList.add('is-success');
        } catch (error) {
            console.error('Passport OCR failed.', error);
            status.textContent = text('تعذر تشغيل القراءة الآن. أدخل البيانات يدويًا أو جرّب صورة أوضح.',
                'OCR could not start. Enter the details manually or try a clearer image.');
            status.classList.add('is-error');
        } finally {
            activeProgress = null;
            ocrBusy = false;
            input.disabled = false;
        }
    });

    document.addEventListener('click', (event) => {
        const previewAction = event.target.closest('[data-passport-open-preview], .passport-upload-preview img[data-passport-preview]');
        if (previewAction) {
            openPassportLightbox(previewAction.closest('.passenger'));
            return;
        }
        const button = event.target.closest('[data-passport-clear]');
        if (!button) return;
        const card = button.closest('.passenger');
        const input = card?.querySelector('[data-passport-image]');
        const previewBox = card?.querySelector('[data-passport-preview-box]');
        const preview = card?.querySelector('[data-passport-preview]');
        const status = card?.querySelector('[data-passport-status]');
        const previewIndex = card ? Number(card.dataset.passengerIndex) : -1;
        const previewUrl = card
            ? previewUrls.get(card) || window.WijhaPassportPreviews[previewIndex]
            : null;
        if (passportLightbox?.open) passportLightbox.close();
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        if (card) {
            previewUrls.delete(card);
            delete window.WijhaPassportPreviews[previewIndex];
        }
        if (input) input.value = '';
        if (preview) {
            if (preview.tagName === 'IFRAME') {
                const image = document.createElement('img');
                image.dataset.passportPreview = '';
                image.alt = text('معاينة صورة الجواز', 'Passport image preview');
                preview.replaceWith(image);
            } else {
                preview.removeAttribute('src');
            }
        }
        if (previewBox) previewBox.hidden = true;
        if (status) {
            status.classList.remove('is-error', 'is-success');
            status.textContent = text('الصورة اختيارية، ويمكنك كتابة البيانات يدويًا.',
                'Image upload is optional; you can enter the details manually.');
        }
    });
})();
