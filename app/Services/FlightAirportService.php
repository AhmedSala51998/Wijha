<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class FlightAirportService
{
    public function flightAirport(string $city): array
    {
        static $map = null;
        if ($map === null) {
            $map = [
            'الرياض' => ['RUH', 'مطار الملك خالد الدولي', 'Asia/Riyadh'],
            'جدة' => ['JED', 'مطار الملك عبد العزيز الدولي', 'Asia/Riyadh'],
            'الدمام' => ['DMM', 'مطار الملك فهد الدولي', 'Asia/Riyadh'],
            'القاهرة' => ['CAI', 'مطار القاهرة الدولي', 'Africa/Cairo'],
            'دبي' => ['DXB', 'مطار دبي الدولي', 'Asia/Dubai'],
            'أبوظبي' => ['AUH', 'مطار زايد الدولي', 'Asia/Dubai'],
            'إسطنبول' => ['IST', 'مطار إسطنبول', 'Europe/Istanbul'],
            'لندن' => ['LHR', 'مطار هيثرو', 'Europe/London'],
            'باريس' => ['CDG', 'مطار شارل ديغول', 'Europe/Paris'],
            'روما' => ['FCO', 'مطار ليوناردو دا فينشي', 'Europe/Rome'],
            'بانكوك' => ['BKK', 'مطار سوفارنابومي', 'Asia/Bangkok'],
            'كوالالمبور' => ['KUL', 'مطار كوالالمبور الدولي', 'Asia/Kuala_Lumpur'],
            'الدوحة' => ['DOH', 'مطار حمد الدولي', 'Asia/Qatar'],
            'الكويت' => ['KWI', 'مطار الكويت الدولي', 'Asia/Kuwait'],
            'البحرين' => ['BAH', 'مطار البحرين الدولي', 'Asia/Bahrain'],
            'مسقط' => ['MCT', 'مطار مسقط الدولي', 'Asia/Muscat'],
            'سنغافورة' => ['SIN', 'مطار شانغي', 'Asia/Singapore'],
            'جاكرتا' => ['CGK', 'مطار سوكارنو هاتا', 'Asia/Jakarta'],
            'الدار البيضاء' => ['CMN', 'مطار محمد الخامس', 'Africa/Casablanca'],
            'مراكش' => ['RAK', 'مطار مراكش المنارة', 'Africa/Casablanca'],
            'باكو' => ['GYD', 'مطار حيدر علييف', 'Asia/Baku'],
            'تبليسي' => ['TBS', 'مطار تبليسي', 'Asia/Tbilisi'],
            'فيينا' => ['VIE', 'مطار فيينا', 'Europe/Vienna'],
            'مدريد' => ['MAD', 'مطار مدريد', 'Europe/Madrid'],
            'أثينا' => ['ATH', 'مطار أثينا', 'Europe/Athens'],
            'زيورخ' => ['ZRH', 'مطار زيورخ', 'Europe/Zurich'],
            'أمستردام' => ['AMS', 'مطار سخيبول', 'Europe/Amsterdam'],
            'مانيلا' => ['MNL', 'مطار نينوي أكينو', 'Asia/Manila'],
            'طوكيو' => ['NRT', 'مطار ناريتا', 'Asia/Tokyo'],
            'نيويورك' => ['JFK', 'مطار جون إف كينيدي', 'America/New_York'],
            'المدينة' => ['MED', 'مطار الأمير محمد بن عبد العزيز', 'Asia/Riyadh'],
            'أبها' => ['AHB', 'مطار أبها', 'Asia/Riyadh'],
            'الطائف' => ['TIF', 'مطار الطائف', 'Asia/Riyadh'],
            'بيروت' => ['BEY', 'مطار رفيق الحريري', 'Asia/Beirut'],
            'بالي' => ['DPS', 'مطار نغوراه راي', 'Asia/Makassar'],
            'الشارقة' => ['SHJ', 'مطار الشارقة', 'Asia/Dubai'],
            'أنطاليا' => ['AYT', 'مطار أنطاليا', 'Europe/Istanbul'],
            'عمّان' => ['AMM', 'مطار الملكة علياء الدولي', 'Asia/Amman'],
            'عمان' => ['AMM', 'مطار الملكة علياء الدولي', 'Asia/Amman'],
            ];
        }

        return $map[$city] ?? ['—', 'مطار '.$city, 'Asia/Riyadh'];
    }
}
