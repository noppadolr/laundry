<?php

namespace App\Data;

use App\Enums\LinenType;

readonly class WashCorrectionData
{
    public function __construct(
        public LinenType $linenType,
        public float $loadKg,
        public float $holdTempC,
        public int $holdMinutes,
    ) {}
}
