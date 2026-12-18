<?php

namespace Database\Factories;

use App\Enums\Zone;
use App\Models\Shift;
use App\Models\ShiftAttendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShiftAttendance>
 */
class ShiftAttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'work_date' => today(),
            'shift_id' => fn () => Shift::query()->firstOrCreate(
                ['name' => 'เวรเช้า'],
                ['start_time' => '05:00', 'end_time' => '13:00'],
            )->id,
            'zone' => Zone::Dirty,
            'regular_hours' => 7,
            'ot_hours' => 0,
        ];
    }

    public function dirty(): static
    {
        return $this->state(['zone' => Zone::Dirty]);
    }

    public function clean(): static
    {
        return $this->state(['zone' => Zone::Clean]);
    }
}
