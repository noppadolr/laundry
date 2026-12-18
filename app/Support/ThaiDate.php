<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Shows dates with the Buddhist year. Stored and submitted dates keep the Gregorian year.
 */
class ThaiDate
{
    private const YEAR_OFFSET = 543;

    private const SHORT_MONTHS = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

    public static function date(\DateTimeInterface|string|null $date): string
    {
        if ($date === null) {
            return '-';
        }

        $date = Carbon::parse($date);

        return $date->format('d/m/').($date->year + self::YEAR_OFFSET);
    }

    public static function dateTime(\DateTimeInterface|string|null $date): string
    {
        return $date === null ? '-' : self::date($date).' '.Carbon::parse($date)->format('H:i');
    }

    /**
     * Short month and year for chart axes, such as "ธ.ค. 69".
     */
    public static function shortMonth(\DateTimeInterface|string $date): string
    {
        $date = Carbon::parse($date);

        return self::SHORT_MONTHS[$date->month - 1].' '.substr((string) ($date->year + self::YEAR_OFFSET), -2);
    }

    /**
     * Show a stored value of the audit log, in which dates are text.
     */
    public static function auditValue(mixed $value): string
    {
        if (! is_scalar($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T](\d{2}:\d{2}:\d{2})\S*)?$/', $value, $matches) !== 1) {
            return (string) $value;
        }

        $date = Carbon::parse($value)->setTimezone((string) config('app.timezone'));

        return in_array($matches[1] ?? '00:00:00', ['', '00:00:00'], true) ? self::date($date) : self::dateTime($date);
    }
}
