<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** contact page → POST /api/contact */
class ContactRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return [
            'name' => self::NAME,
            'email' => ['required', 'email', 'max:255'],
            'mobile' => self::MOBILE,
            'department' => ['required', Rule::in(['sales', 'service', 'dealers', 'general'])],
            'subject' => ['required', 'string', 'min:3', 'max:120'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'consent' => ['accepted'],
        ];
    }
}
