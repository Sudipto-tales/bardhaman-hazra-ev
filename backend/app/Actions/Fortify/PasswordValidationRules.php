<?php

namespace App\Actions\Fortify;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array<int, Rule|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        // Same rules the admin pages show: 10+ characters, a number, upper and lower case
        return ['required', 'string', Password::min(10)->numbers()->mixedCase(), 'confirmed'];
    }
}
