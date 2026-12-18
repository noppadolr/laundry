<?php

namespace App\Data;

readonly class DashboardReport
{
    /**
     * @param  array<string, DashboardMetrics>  $days  Metrics keyed by date, for every day of the range.
     * @param  array<int, string>  $daysWithoutAttendance
     * @param  array<int, array{code: string, name: string, type: string, loads: int, average_kg: float|null, capacity_pct: float|null}>  $machines
     * @param  array<int, array{code: string, name: string, general: float, infectious: float, total: float, share: float|null}>  $orgUnits  Wards with soiled linen, highest first.
     */
    public function __construct(
        public DashboardMetrics $total,
        public array $days,
        public array $daysWithoutAttendance,
        public array $machines,
        public int $openReviews,
        public LinenTrend $trend,
        public array $orgUnits,
        public MachineAvailability $washers,
        public MachineAvailability $dryers,
    ) {}
}
