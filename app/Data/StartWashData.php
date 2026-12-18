<?php

namespace App\Data;

use App\Enums\LinenType;

/**
 * The linen type and load are ignored for a rewash, because they come from the original load.
 */
readonly class StartWashData
{
    public function __construct(
        public int $machineId,
        public int $programId,
        public ?LinenType $linenType = null,
        public ?float $loadKg = null,
    ) {}
}
