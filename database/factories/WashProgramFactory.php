<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WashProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WashProgram>
 */
class WashProgramFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'โปรแกรม '.fake()->unique()->numerify('####'),
            'min_temp_c' => 71,
            'min_hold_minutes' => 25,
            'allow_infectious' => false,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'approved_by' => User::factory()->infectionControl(),
            'approved_at' => now(),
        ]);
    }

    public function infectious(): static
    {
        return $this->state(['allow_infectious' => true]);
    }
}
