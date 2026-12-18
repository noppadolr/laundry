<?php

namespace App\Data;

/**
 * Machines of one type right now. Machines that are not in use yet are not counted.
 */
readonly class MachineAvailability
{
    public function __construct(public int $active, public int $down) {}
}
