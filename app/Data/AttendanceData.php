<?php

namespace App\Data;

use App\Enums\Zone;

readonly class AttendanceData
{
    public function __construct(
        public int $userId,
        public string $workDate,
        public int $shiftId,
        public Zone $zone,
        public float $regularHours,
        public float $otHours,
    ) {}
}
