<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class PhoneNumberService
{
    /** A practical region list for the checkout country picker. */
    public function countries(): array
    {
        $countries = [
            ['iso' => 'SA', 'dial' => '966', 'ar' => 'السعودية', 'en' => 'Saudi Arabia', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'AE', 'dial' => '971', 'ar' => 'الإمارات', 'en' => 'United Arab Emirates', 'min' => 8, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'KW', 'dial' => '965', 'ar' => 'الكويت', 'en' => 'Kuwait', 'min' => 8, 'max' => 8, 'trunk' => ''],
            ['iso' => 'QA', 'dial' => '974', 'ar' => 'قطر', 'en' => 'Qatar', 'min' => 8, 'max' => 8, 'trunk' => ''],
            ['iso' => 'BH', 'dial' => '973', 'ar' => 'البحرين', 'en' => 'Bahrain', 'min' => 8, 'max' => 8, 'trunk' => ''],
            ['iso' => 'OM', 'dial' => '968', 'ar' => 'عُمان', 'en' => 'Oman', 'min' => 8, 'max' => 8, 'trunk' => ''],
            ['iso' => 'EG', 'dial' => '20', 'ar' => 'مصر', 'en' => 'Egypt', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'JO', 'dial' => '962', 'ar' => 'الأردن', 'en' => 'Jordan', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'LB', 'dial' => '961', 'ar' => 'لبنان', 'en' => 'Lebanon', 'min' => 7, 'max' => 8, 'trunk' => '0'],
            ['iso' => 'IQ', 'dial' => '964', 'ar' => 'العراق', 'en' => 'Iraq', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'YE', 'dial' => '967', 'ar' => 'اليمن', 'en' => 'Yemen', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'MA', 'dial' => '212', 'ar' => 'المغرب', 'en' => 'Morocco', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'DZ', 'dial' => '213', 'ar' => 'الجزائر', 'en' => 'Algeria', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'TN', 'dial' => '216', 'ar' => 'تونس', 'en' => 'Tunisia', 'min' => 8, 'max' => 8, 'trunk' => ''],
            ['iso' => 'LY', 'dial' => '218', 'ar' => 'ليبيا', 'en' => 'Libya', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'SD', 'dial' => '249', 'ar' => 'السودان', 'en' => 'Sudan', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'US', 'dial' => '1', 'ar' => 'الولايات المتحدة', 'en' => 'United States', 'min' => 10, 'max' => 10, 'trunk' => '1'],
            ['iso' => 'CA', 'dial' => '1', 'ar' => 'كندا', 'en' => 'Canada', 'min' => 10, 'max' => 10, 'trunk' => '1'],
            ['iso' => 'GB', 'dial' => '44', 'ar' => 'المملكة المتحدة', 'en' => 'United Kingdom', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'FR', 'dial' => '33', 'ar' => 'فرنسا', 'en' => 'France', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'DE', 'dial' => '49', 'ar' => 'ألمانيا', 'en' => 'Germany', 'min' => 7, 'max' => 11, 'trunk' => '0'],
            ['iso' => 'IT', 'dial' => '39', 'ar' => 'إيطاليا', 'en' => 'Italy', 'min' => 9, 'max' => 10, 'trunk' => ''],
            ['iso' => 'ES', 'dial' => '34', 'ar' => 'إسبانيا', 'en' => 'Spain', 'min' => 9, 'max' => 9, 'trunk' => ''],
            ['iso' => 'TR', 'dial' => '90', 'ar' => 'تركيا', 'en' => 'Türkiye', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'RU', 'dial' => '7', 'ar' => 'روسيا', 'en' => 'Russia', 'min' => 10, 'max' => 10, 'trunk' => '8'],
            ['iso' => 'IN', 'dial' => '91', 'ar' => 'الهند', 'en' => 'India', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'PK', 'dial' => '92', 'ar' => 'باكستان', 'en' => 'Pakistan', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'BD', 'dial' => '880', 'ar' => 'بنغلاديش', 'en' => 'Bangladesh', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'PH', 'dial' => '63', 'ar' => 'الفلبين', 'en' => 'Philippines', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'MY', 'dial' => '60', 'ar' => 'ماليزيا', 'en' => 'Malaysia', 'min' => 9, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'ID', 'dial' => '62', 'ar' => 'إندونيسيا', 'en' => 'Indonesia', 'min' => 9, 'max' => 12, 'trunk' => '0'],
            ['iso' => 'SG', 'dial' => '65', 'ar' => 'سنغافورة', 'en' => 'Singapore', 'min' => 8, 'max' => 8, 'trunk' => ''],
            ['iso' => 'TH', 'dial' => '66', 'ar' => 'تايلاند', 'en' => 'Thailand', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'JP', 'dial' => '81', 'ar' => 'اليابان', 'en' => 'Japan', 'min' => 9, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'CN', 'dial' => '86', 'ar' => 'الصين', 'en' => 'China', 'min' => 11, 'max' => 11, 'trunk' => '0'],
            ['iso' => 'KR', 'dial' => '82', 'ar' => 'كوريا الجنوبية', 'en' => 'South Korea', 'min' => 9, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'AU', 'dial' => '61', 'ar' => 'أستراليا', 'en' => 'Australia', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'NZ', 'dial' => '64', 'ar' => 'نيوزيلندا', 'en' => 'New Zealand', 'min' => 8, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'ZA', 'dial' => '27', 'ar' => 'جنوب أفريقيا', 'en' => 'South Africa', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'NG', 'dial' => '234', 'ar' => 'نيجيريا', 'en' => 'Nigeria', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'KE', 'dial' => '254', 'ar' => 'كينيا', 'en' => 'Kenya', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'GH', 'dial' => '233', 'ar' => 'غانا', 'en' => 'Ghana', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'ET', 'dial' => '251', 'ar' => 'إثيوبيا', 'en' => 'Ethiopia', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'TZ', 'dial' => '255', 'ar' => 'تنزانيا', 'en' => 'Tanzania', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'UG', 'dial' => '256', 'ar' => 'أوغندا', 'en' => 'Uganda', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'BR', 'dial' => '55', 'ar' => 'البرازيل', 'en' => 'Brazil', 'min' => 10, 'max' => 11, 'trunk' => '0'],
            ['iso' => 'MX', 'dial' => '52', 'ar' => 'المكسيك', 'en' => 'Mexico', 'min' => 10, 'max' => 10, 'trunk' => ''],
            ['iso' => 'AR', 'dial' => '54', 'ar' => 'الأرجنتين', 'en' => 'Argentina', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'CL', 'dial' => '56', 'ar' => 'تشيلي', 'en' => 'Chile', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'CO', 'dial' => '57', 'ar' => 'كولومبيا', 'en' => 'Colombia', 'min' => 10, 'max' => 10, 'trunk' => ''],
            ['iso' => 'PE', 'dial' => '51', 'ar' => 'بيرو', 'en' => 'Peru', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'NL', 'dial' => '31', 'ar' => 'هولندا', 'en' => 'Netherlands', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'BE', 'dial' => '32', 'ar' => 'بلجيكا', 'en' => 'Belgium', 'min' => 8, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'CH', 'dial' => '41', 'ar' => 'سويسرا', 'en' => 'Switzerland', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'AT', 'dial' => '43', 'ar' => 'النمسا', 'en' => 'Austria', 'min' => 7, 'max' => 13, 'trunk' => '0'],
            ['iso' => 'IE', 'dial' => '353', 'ar' => 'أيرلندا', 'en' => 'Ireland', 'min' => 7, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'PT', 'dial' => '351', 'ar' => 'البرتغال', 'en' => 'Portugal', 'min' => 9, 'max' => 9, 'trunk' => ''],
            ['iso' => 'GR', 'dial' => '30', 'ar' => 'اليونان', 'en' => 'Greece', 'min' => 10, 'max' => 10, 'trunk' => ''],
            ['iso' => 'PL', 'dial' => '48', 'ar' => 'بولندا', 'en' => 'Poland', 'min' => 9, 'max' => 9, 'trunk' => ''],
            ['iso' => 'SE', 'dial' => '46', 'ar' => 'السويد', 'en' => 'Sweden', 'min' => 7, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'NO', 'dial' => '47', 'ar' => 'النرويج', 'en' => 'Norway', 'min' => 8, 'max' => 8, 'trunk' => ''],
            ['iso' => 'DK', 'dial' => '45', 'ar' => 'الدنمارك', 'en' => 'Denmark', 'min' => 8, 'max' => 8, 'trunk' => ''],
            ['iso' => 'FI', 'dial' => '358', 'ar' => 'فنلندا', 'en' => 'Finland', 'min' => 5, 'max' => 12, 'trunk' => '0'],
            ['iso' => 'UA', 'dial' => '380', 'ar' => 'أوكرانيا', 'en' => 'Ukraine', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'IL', 'dial' => '972', 'ar' => 'فلسطين المحتلة', 'en' => 'Israel', 'min' => 8, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'PS', 'dial' => '970', 'ar' => 'فلسطين', 'en' => 'Palestine', 'min' => 8, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'AF', 'dial' => '93', 'ar' => 'أفغانستان', 'en' => 'Afghanistan', 'min' => 9, 'max' => 9, 'trunk' => '0'],
            ['iso' => 'IR', 'dial' => '98', 'ar' => 'إيران', 'en' => 'Iran', 'min' => 10, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'VN', 'dial' => '84', 'ar' => 'فيتنام', 'en' => 'Vietnam', 'min' => 9, 'max' => 10, 'trunk' => '0'],
            ['iso' => 'HK', 'dial' => '852', 'ar' => 'هونغ كونغ', 'en' => 'Hong Kong', 'min' => 8, 'max' => 8, 'trunk' => ''],
            ['iso' => 'TW', 'dial' => '886', 'ar' => 'تايوان', 'en' => 'Taiwan', 'min' => 9, 'max' => 9, 'trunk' => '0'],
        ];

        $present = array_fill_keys(array_column($countries, 'iso'), true);
        foreach ($this->regionDialMap() as $iso => $dial) {
            if (isset($present[$iso])) {
                continue;
            }
            $countries[] = [
                'iso' => $iso,
                'dial' => $dial,
                // ISO region names are localized in the browser via Intl.DisplayNames.
                'ar' => $iso,
                'en' => $iso,
                'min' => 7,
                'max' => 12,
                'trunk' => '0',
            ];
        }

        return $countries;
    }

    /** Country calling-code map for all geographical regions supported by libphonenumber. */
    private function regionDialMap(): array
    {
        $groups = [
            '1' => 'US AG AI AS BB BM BS CA DM DO GD GU JM KN KY LC MP MS PR SX TC TT VC VG VI',
            '7' => 'RU KZ', '20' => 'EG', '27' => 'ZA', '30' => 'GR', '31' => 'NL',
            '32' => 'BE', '33' => 'FR', '34' => 'ES', '36' => 'HU', '39' => 'IT VA',
            '40' => 'RO', '41' => 'CH', '43' => 'AT', '44' => 'GB GG IM JE', '45' => 'DK',
            '46' => 'SE', '47' => 'NO SJ', '48' => 'PL', '49' => 'DE', '51' => 'PE',
            '52' => 'MX', '53' => 'CU', '54' => 'AR', '55' => 'BR', '56' => 'CL',
            '57' => 'CO', '58' => 'VE', '60' => 'MY', '61' => 'AU CC CX', '62' => 'ID',
            '63' => 'PH', '64' => 'NZ', '65' => 'SG', '66' => 'TH', '81' => 'JP',
            '82' => 'KR', '84' => 'VN', '86' => 'CN', '90' => 'TR', '91' => 'IN',
            '92' => 'PK', '93' => 'AF', '94' => 'LK', '95' => 'MM', '98' => 'IR',
            '211' => 'SS', '212' => 'MA EH', '213' => 'DZ', '216' => 'TN', '218' => 'LY',
            '220' => 'GM', '221' => 'SN', '222' => 'MR', '223' => 'ML', '224' => 'GN',
            '225' => 'CI', '226' => 'BF', '227' => 'NE', '228' => 'TG', '229' => 'BJ',
            '230' => 'MU', '231' => 'LR', '232' => 'SL', '233' => 'GH', '234' => 'NG',
            '235' => 'TD', '236' => 'CF', '237' => 'CM', '238' => 'CV', '239' => 'ST',
            '240' => 'GQ', '241' => 'GA', '242' => 'CG', '243' => 'CD', '244' => 'AO',
            '245' => 'GW', '246' => 'IO', '247' => 'AC', '248' => 'SC', '249' => 'SD',
            '250' => 'RW', '251' => 'ET', '252' => 'SO', '253' => 'DJ', '254' => 'KE',
            '255' => 'TZ', '256' => 'UG', '257' => 'BI', '258' => 'MZ', '260' => 'ZM',
            '261' => 'MG', '262' => 'RE YT', '263' => 'ZW', '264' => 'NA', '265' => 'MW',
            '266' => 'LS', '267' => 'BW', '268' => 'SZ', '269' => 'KM', '290' => 'SH TA',
            '291' => 'ER', '297' => 'AW', '298' => 'FO', '299' => 'GL', '350' => 'GI',
            '351' => 'PT', '352' => 'LU', '353' => 'IE', '354' => 'IS', '355' => 'AL',
            '356' => 'MT', '357' => 'CY', '358' => 'FI AX', '359' => 'BG', '370' => 'LT',
            '371' => 'LV', '372' => 'EE', '373' => 'MD', '374' => 'AM', '375' => 'BY',
            '376' => 'AD', '377' => 'MC', '378' => 'SM', '380' => 'UA', '381' => 'RS',
            '382' => 'ME', '383' => 'XK', '385' => 'HR', '386' => 'SI', '387' => 'BA',
            '389' => 'MK', '420' => 'CZ', '421' => 'SK', '423' => 'LI', '500' => 'FK',
            '501' => 'BZ', '502' => 'GT', '503' => 'SV', '504' => 'HN', '505' => 'NI',
            '506' => 'CR', '507' => 'PA', '508' => 'PM', '509' => 'HT', '590' => 'GP BL MF',
            '591' => 'BO', '592' => 'GY', '593' => 'EC', '594' => 'GF', '595' => 'PY',
            '596' => 'MQ', '597' => 'SR', '598' => 'UY', '599' => 'CW BQ', '670' => 'TL',
            '672' => 'NF', '673' => 'BN', '674' => 'NR', '675' => 'PG', '676' => 'TO',
            '677' => 'SB', '678' => 'VU', '679' => 'FJ', '680' => 'PW', '681' => 'WF',
            '682' => 'CK', '683' => 'NU', '685' => 'WS', '686' => 'KI', '687' => 'NC',
            '688' => 'TV', '689' => 'PF', '690' => 'TK', '691' => 'FM', '692' => 'MH',
            '850' => 'KP', '852' => 'HK', '853' => 'MO', '855' => 'KH', '856' => 'LA',
            '880' => 'BD', '886' => 'TW', '960' => 'MV', '961' => 'LB', '962' => 'JO',
            '963' => 'SY', '964' => 'IQ', '965' => 'KW', '966' => 'SA', '967' => 'YE',
            '968' => 'OM', '970' => 'PS', '971' => 'AE', '972' => 'IL', '973' => 'BH',
            '974' => 'QA', '975' => 'BT', '976' => 'MN', '977' => 'NP', '992' => 'TJ',
            '993' => 'TM', '994' => 'AZ', '995' => 'GE', '996' => 'KG', '998' => 'UZ',
        ];
        $map = [];
        foreach ($groups as $dial => $regions) {
            foreach (explode(' ', $regions) as $iso) {
                $map[$iso] = $dial;
            }
        }

        return $map;
    }

    public function normalize(string $iso, string $value): ?string
    {
        $country = null;
        foreach ($this->countries() as $candidate) {
            if ($candidate['iso'] === strtoupper($iso)) {
                $country = $candidate;
                break;
            }
        }
        if (! $country) {
            return null;
        }

        $digits = strtr(trim($value), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        if ($digits === '' || preg_match('/[^0-9+().\s-]/u', $digits)
            || substr_count($digits, '+') > 1
            || (str_contains($digits, '+') && ! str_starts_with($digits, '+'))) {
            return null;
        }
        $international = str_starts_with($digits, '+') || str_starts_with($digits, '00');
        $digits = preg_replace('/\D+/', '', $digits) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if ($international || strlen($digits) > $country['max']) {
            if (! str_starts_with($digits, $country['dial'])) {
                return null;
            }
            $digits = substr($digits, strlen($country['dial']));
        }
        if ($country['trunk'] !== '' && str_starts_with($digits, $country['trunk'])
            && strlen($digits) > $country['max']) {
            $digits = substr($digits, strlen($country['trunk']));
        }
        $length = strlen($digits);
        if ($length < $country['min'] || $length > $country['max']
            || strlen($country['dial'].$digits) > 15
            || preg_match('/^([0-9])\1+$/', $digits)) {
            return null;
        }

        return '+'.$country['dial'].$digits;
    }
}
