<?php

namespace Database\Factories;

use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DryLoad>
 */
class DryLoadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'machine_id' => Machine::factory()->dryer(),
            'started_at' => now()->subMinutes(45),
            'started_by' => User::factory(),
        ];
    }

    public function finished(float $dryKg = 40): static
    {
        return $this->state(fn () => ['dry_kg' => $dryKg, 'ended_at' => now(), 'ended_by' => User::factory()]);
    }
}
