<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A row of the stock history only. Use StockService when the balance matters.
 *
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => StockMovementType::Dried,
            'kg' => 40,
            'balance_kg' => 40,
            'recorded_at' => now(),
            'recorded_by' => User::factory(),
        ];
    }
}
