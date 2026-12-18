<?php

namespace App\Data;

/**
 * Soiled linen per linen type over time. Every value is an average per day, so that incomplete weeks and months stay
 * comparable with complete ones.
 */
readonly class LinenTrend
{
    /**
     * @param  'day'|'week'|'month'  $interval
     * @param  array<int, array{label: string, period: string, general: float, infectious: float}>  $points
     */
    public function __construct(public string $interval, public array $points) {}

    public function intervalLabel(): string
    {
        return match ($this->interval) {
            'day' => 'รายวัน',
            'week' => 'รายสัปดาห์ เฉลี่ยต่อวัน',
            'month' => 'รายเดือน เฉลี่ยต่อวัน',
        };
    }
}
