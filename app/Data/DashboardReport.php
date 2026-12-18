<?php

namespace App\Data;

readonly class DashboardReport
{
    /**
     * @param  array<string, DashboardMetrics>  $days  Metrics keyed by date, for every day of the range.
     * @param  array<int, string>  $daysWithoutAttendance
     * @param  array<int, array{code: string, name: string, type: string, loads: int, average_kg: float|null, capacity_pct: float|null}>  $machines
     */
    public function __construct(
        public DashboardMetrics $total,
        public array $days,
        public array $daysWithoutAttendance,
        public array $machines,
        public int $openReviews,
    ) {}
}
