<?php

namespace Database\Factories;

use App\Enums\LinenRequestStatus;
use App\Models\LinenRequest;
use App\Models\OrgUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LinenRequest>
 */
class LinenRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'org_unit_id' => OrgUnit::factory(),
            'status' => LinenRequestStatus::Pending,
            'requested_kg' => 20,
            'requested_at' => now(),
            'requested_by' => User::factory(),
        ];
    }

    public function issued(float $issuedKg = 20): static
    {
        return $this->state(fn () => [
            'status' => LinenRequestStatus::Issued,
            'issued_kg' => $issuedKg,
            'issued_at' => now(),
            'issued_by' => User::factory(),
        ]);
    }
}
