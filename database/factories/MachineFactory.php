<?php

namespace Database\Factories;

use App\Enums\MachineStatus;
use App\Enums\MachineType;
use App\Models\Machine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Machine>
 */
class MachineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->unique()->numerify('M####');

        return [
            'code' => $code,
            'name' => 'เครื่อง '.$code,
            'type' => MachineType::Washer,
            'capacity_lb' => 200,
            'capacity_kg' => 90,
            'default_load_pct' => 80,
            'capacity_verified' => true,
            'status' => MachineStatus::Active,
        ];
    }

    public function washer(): static
    {
        return $this->state(['type' => MachineType::Washer]);
    }

    public function dryer(): static
    {
        return $this->state(['type' => MachineType::Dryer]);
    }

    public function down(string $reason = 'มอเตอร์เสีย'): static
    {
        return $this->state(['status' => MachineStatus::Down, 'status_reason' => $reason]);
    }
}
