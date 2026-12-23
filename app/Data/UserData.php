<?php

namespace App\Data;

use App\Enums\UserRole;

readonly class UserData
{
    public function __construct(
        public string $name,
        public string $username,
        public UserRole $role,
        public ?int $orgUnitId = null,
    ) {}
}
