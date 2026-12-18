<?php

namespace App\Data;

/**
 * Hospital-wide figures for the public landing page. It names wards, but no machine or person.
 */
readonly class ExecutiveSummary
{
    /**
     * @param  float|null  $soiledChange  Change of soiled linen per day against the period before, as a fraction.
     * @param  array<int, string>  $attention
     * @param  array<int, array{code: string, name: string, general: float, infectious: float, total: float, share: float|null}>  $orgUnits  Wards with soiled linen, highest first.
     */
    public function __construct(
        public string $from,
        public string $to,
        public DashboardMetrics $total,
        public LinenTrend $trend,
        public float $productivityTarget,
        public ?float $soiledChange,
        public MachineAvailability $washers,
        public MachineAvailability $dryers,
        public array $attention,
        public array $orgUnits,
    ) {}

    public function infectiousShare(): ?float
    {
        return DashboardMetrics::divide($this->total->infectiousKg, $this->total->soiledKg);
    }

    public function isBelowProductivityTarget(): bool
    {
        return $this->total->productivity() !== null && $this->total->productivity() < $this->productivityTarget;
    }
}
