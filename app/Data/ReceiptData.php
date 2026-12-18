<?php

namespace App\Data;

use App\Enums\LinenType;

readonly class ReceiptData
{
    public function __construct(
        public int $orgUnitId,
        public LinenType $linenType,
        public float $netKg,
    ) {}
}
