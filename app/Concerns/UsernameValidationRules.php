<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait UsernameValidationRules
{
    /**
     * @return array<int, Unique|ValidationRule|string>
     */
    protected function usernameRules(?int $ignoreUserId = null): array
    {
        return [
            'required',
            'string',
            'min:3',
            'max:50',
            'regex:/^[a-z0-9._-]+$/',
            Rule::unique(User::class, 'username')->ignore($ignoreUserId),
        ];
    }
}
