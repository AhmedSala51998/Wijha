<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

final class FlightScheduleService
{
    private const BOOKING_CUTOFF_HOURS = 4;

    /** @var array<int, array|null> Request-local schedule metadata, never one entry per date. */
    private array $scheduleCache = [];

    public function __construct(private readonly FlightAirportService $flightAirportService) {}

    /**
     * Offers without an explicit schedule are kept out of search results until
     * an administrator assigns an operating date or period.
     */
    public function isAvailable(array $offer, string $date): bool
    {
        $id = (int) ($offer['id'] ?? 0);
        if (! array_key_exists($id, $this->scheduleCache)) {
            $meta = json_decode((string) ($offer['flight_details'] ?? ''), true) ?: [];
            $schedule = $meta['schedule'] ?? null;
            if (! is_array($schedule)) {
                $this->scheduleCache[$id] = null;

                return false;
            }
            $origin = is_array($meta['from_airport'] ?? null)
                ? $meta['from_airport']
                : $this->flightAirportService->flightAirport((string) ($offer['city_from'] ?? ''));
            $departure = (string) ($meta['departure'] ?? ['08:35', '06:25', '09:00', '10:15', '12:40', '22:10'][max(0, $id - 1) % 6]);
            $timezone = (string) ($origin[2] ?? 'Asia/Riyadh');
            try {
                new DateTimeZone($timezone);
            } catch (\Throwable) {
                $timezone = 'Asia/Riyadh';
            }
            $this->scheduleCache[$id] = [
                'type' => (string) ($schedule['type'] ?? ''),
                'date' => (string) ($schedule['date'] ?? ''),
                'start_date' => (string) ($schedule['start_date'] ?? ''),
                'end_date' => (string) ($schedule['end_date'] ?? ''),
                'weekdays' => is_array($schedule['weekdays'] ?? null)
                    ? array_map('intval', $schedule['weekdays']) : [],
                'departure' => $departure,
                'timezone' => $timezone,
            ];
        }
        $schedule = $this->scheduleCache[$id];
        if (! is_array($schedule)) {
            return false;
        }
        $type = $schedule['type'];
        if ($type === 'single') {
            if ($schedule['date'] !== $date) {
                return false;
            }
        } elseif ($type === 'recurring') {
            $startDate = $schedule['start_date'];
            $endDate = $schedule['end_date'];
            if ($startDate === '' || $endDate === '' || $date < $startDate || $date > $endDate) {
                return false;
            }
            $weekdays = $schedule['weekdays'];
            $weekday = (int) (new DateTimeImmutable($date))->format('N');
            if (! in_array($weekday, $weekdays, true)) {
                return false;
            }
        } else {
            return false;
        }

        $departure = new DateTimeImmutable(
            $date.' '.$schedule['departure'],
            new DateTimeZone($schedule['timezone']),
        );
        $now = new DateTimeImmutable('now', $departure->getTimezone());

        // Close booking four hours before departure, using the origin airport's timezone.
        return $departure->modify('-'.self::BOOKING_CUTOFF_HOURS.' hours') > $now;
    }
}
