<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** service-support page, callback → POST /api/callbacks */
class CallbackRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return [
            'name' => self::NAME,
            'mobile' => self::MOBILE,
            'topic' => ['nullable', Rule::in(['service', 'warranty', 'battery', 'other'])],
            'when' => ['nullable', Rule::in(['Any time', 'Morning', 'Afternoon', 'Evening'])],
            'consent' => ['accepted'],
        ];
    }
}
