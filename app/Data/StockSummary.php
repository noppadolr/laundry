<?php

namespace App\Data;

/**
 * What came into and went out of the linen stock in a range, in kilograms. Values in baht are null without a known cost.
 */
readonly class StockSummary
{
    /**
     * @param  array<int, array{id: int, code: string, name: string, par: float|null, issued: float, dailyAverage: float, ofPar: float|null}>  $orgUnits
     */
    public function __construct(
        public float $driedKg,
        public float $purchasedKg,
        public float $issuedKg,
        public float $disposedKg,
        public float $countDifferenceKg,
        public ?float $purchaseCost,
        public ?float $disposalCost,
        public array $orgUnits,
    ) {}
}
