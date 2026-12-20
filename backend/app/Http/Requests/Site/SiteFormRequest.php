<?php

namespace App\Http\Requests\Site;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for the public website forms (Step 16b). Rules mirror the page validators in public/scripts/site.js.
 * Mobile: "+91 98290-16542" → "9829016542".
 */
abstract class SiteFormRequest extends FormRequest
{
    protected const NAME = ['required', 'string', 'regex:/^[\p{L} .\'-]{2,60}$/u'];

    protected const MOBILE = ['required', 'regex:/^[6-9]\d{9}$/'];

    protected const PIN = ['regex:/^[1-9]\d{5}$/'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('mobile'))) {
            $mobile = preg_replace('/\D/', '', preg_replace('/^(\+?91)?[\s-]*/', '', trim($this->input('mobile'))));
            $this->merge(['mobile' => $mobile]);
        }
        foreach (['name', 'city', 'email'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    /** Columns every form stores besides its own fields. */
    public function meta(): array
    {
        return [
            'page' => substr((string) $this->input('page'), 0, 100) ?: null,
            'ip' => $this->ip(),
        ];
    }
}
