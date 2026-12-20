<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** Lead popup on every page (scripts/chrome.js) → POST /api/leads */
class LeadRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return [
            'name' => self::NAME,
            'mobile' => self::MOBILE,
            'city' => ['required', 'string', 'regex:/^[\p{L} .\'-]{2,60}$/u'],
            'interest' => ['nullable', Rule::in(['buy', 'test_ride', 'dealership', 'service'])],
            'consent' => ['accepted'],
        ];
    }
}
