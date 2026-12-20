<?php

namespace App\Http\Requests\Site;

/** footer / blog newsletter → POST /api/newsletter (JSON) */
class NewsletterRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'source' => ['nullable', 'string', 'max:100'],
        ];
    }
}
