<?php

namespace App\Data;

/**
 * Sums of one period and the figures derived from them. A figure without a denominator is null, not 0.
 */
class DashboardMetrics
{
    public float $soiledKg = 0;

    public float $generalKg = 0;

    public float $infectiousKg = 0;

    public float $dryKg = 0;

    public float $hours = 0;

    public float $targetKg = 0;

    public int $finishedWashes = 0;

    public int $passedWashes = 0;

    public int $defaultWeightWashes = 0;

    public float $washKg = 0;

    public float $rewashKg = 0;

    public float $washMinutes = 0;

    public int $finishedDries = 0;

    public float $dryMinutes = 0;

    public float $dryMinutesLimit = 0;

    public int $soiledDays = 0;

    public int $dryDays = 0;

    public function add(self $other): void
    {
        foreach (get_object_vars($other) as $property => $value) {
            $this->{$property} += $value;
        }
    }

    public function hasLinen(): bool
    {
        return $this->soiledKg > 0 || $this->finishedWashes > 0 || $this->finishedDries > 0;
    }

    public function dryRatio(): ?float
    {
        return self::divide($this->dryKg, $this->soiledKg);
    }

    public function productivity(): ?float
    {
        return self::divide($this->dryKg, $this->hours);
    }

    public function productivityTarget(): ?float
    {
        return self::divide($this->targetKg, $this->hours);
    }

    public function passRate(): ?float
    {
        return self::divide($this->passedWashes, $this->finishedWashes);
    }

    public function rewashRate(): ?float
    {
        return self::divide($this->rewashKg, $this->washKg);
    }

    public function defaultWeightRate(): ?float
    {
        return self::divide($this->defaultWeightWashes, $this->finishedWashes);
    }

    public function averageWashMinutes(): ?float
    {
        return self::divide($this->washMinutes, $this->finishedWashes);
    }

    public function averageDryMinutes(): ?float
    {
        return self::divide($this->dryMinutes, $this->finishedDries);
    }

    public function averageDryLimit(): ?float
    {
        return self::divide($this->dryMinutesLimit, $this->finishedDries);
    }

    public function isDryingTooLong(): bool
    {
        return $this->averageDryMinutes() !== null && $this->averageDryMinutes() > $this->averageDryLimit();
    }

    public function averageSoiledPerDay(): ?float
    {
        return self::divide($this->soiledKg, $this->soiledDays);
    }

    public function averageDryPerDay(): ?float
    {
        return self::divide($this->dryKg, $this->dryDays);
    }

    public static function divide(float $numerator, float $denominator): ?float
    {
        return $denominator > 0 ? $numerator / $denominator : null;
    }
}
