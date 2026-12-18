<?php

namespace App\Data;

readonly class StartDryData
{
    /**
     * @param  array<int, bool>  $washLoads  Whether each wash load, keyed by its ID, was moved out completely.
     */
    public function __construct(
        public int $machineId,
        public array $washLoads,
    ) {}
}
