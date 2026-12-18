<?php

namespace App\Concerns;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }
}
