<?php

namespace Database\Factories;

use App\Enums\LinenType;
use App\Models\OrgUnit;
use App\Models\SoiledReceipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SoiledReceipt>
 */
class SoiledReceiptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'org_unit_id' => OrgUnit::factory(),
            'linen_type' => LinenType::General,
            'net_kg' => 50,
            'received_at' => now(),
            'recorded_by' => User::factory(),
        ];
    }
}
