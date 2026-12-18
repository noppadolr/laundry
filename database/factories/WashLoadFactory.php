<?php

namespace Database\Factories;

use App\Enums\LinenType;
use App\Enums\WashLoadStatus;
use App\Models\Machine;
use App\Models\User;
use App\Models\WashLoad;
use App\Models\WashProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WashLoad>
 */
class WashLoadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'machine_id' => Machine::factory()->washer(),
            'wash_program_id' => WashProgram::factory()->approved(),
            'linen_type' => LinenType::General,
            'load_kg' => 72,
            'load_is_default' => false,
            'required_temp_c' => 71,
            'required_minutes' => 25,
            'status' => WashLoadStatus::Running,
            'started_at' => now()->subMinutes(60),
            'started_by' => User::factory(),
        ];
    }

    public function passed(): static
    {
        return $this->finished(WashLoadStatus::Passed, 71, 25);
    }

    public function hold(): static
    {
        return $this->finished(WashLoadStatus::Hold, 70, 25);
    }

    public function dried(): static
    {
        return $this->finished(WashLoadStatus::Dried, 71, 25);
    }

    private function finished(WashLoadStatus $status, float $temperature, int $minutes): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'hold_temp_c' => $temperature,
            'hold_minutes' => $minutes,
            'ended_at' => now(),
            'ended_by' => User::factory(),
        ]);
    }
}
