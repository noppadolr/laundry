<?php

namespace App\Data;

readonly class WashProgramData
{
    public function __construct(
        public string $name,
        public float $minTempC,
        public int $minHoldMinutes,
        public bool $allowInfectious,
    ) {}
}
