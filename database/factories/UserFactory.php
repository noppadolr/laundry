<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\OrgUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->numerify('user######'),
            'role' => UserRole::Staff,
            'org_unit_id' => null,
            'is_active' => true,
            'must_change_password' => false,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function role(UserRole $role): static
    {
        return $this->state(['role' => $role]);
    }

    public function staff(): static
    {
        return $this->role(UserRole::Staff);
    }

    public function supervisor(): static
    {
        return $this->role(UserRole::Supervisor);
    }

    public function infectionControl(): static
    {
        return $this->role(UserRole::InfectionControl);
    }

    public function executive(): static
    {
        return $this->role(UserRole::Executive);
    }

    public function admin(): static
    {
        return $this->role(UserRole::Admin);
    }

    public function ward(?OrgUnit $orgUnit = null): static
    {
        return $this->role(UserRole::Ward)->state(['org_unit_id' => $orgUnit->id ?? OrgUnit::factory()]);
    }

    /**
     * Indicate that the account has been deactivated.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * Indicate that the user must choose a new password before continuing.
     */
    public function mustChangePassword(): static
    {
        return $this->state(['must_change_password' => true]);
    }
}
