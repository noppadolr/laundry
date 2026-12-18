<?php

namespace App\Data;

/**
 * Hospital-wide figures for the public landing page. It names no ward, machine or person.
 */
readonly class ExecutiveSummary
{
    /**
     * @param  float|null  $soiledChange  Change of soiled linen per day against the period before, as a fraction.
     * @param  array<int, string>  $attention
     */
    public function __construct(
        public string $from,
        public string $to,
        public DashboardMetrics $total,
        public LinenTrend $trend,
        public float $productivityTarget,
        public ?float $soiledChange,
        public int $activeMachines,
        public int $downMachines,
        public array $attention,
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
