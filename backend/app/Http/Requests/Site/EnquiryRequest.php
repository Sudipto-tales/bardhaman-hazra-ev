<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** ev-details page enquiry → POST /api/enquiries */
class EnquiryRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return [
            'model_id' => ['nullable', 'string', 'max:60'],
            'variant' => ['nullable', Rule::in(['gr', 'li'])],
            'name' => self::NAME,
            'mobile' => self::MOBILE,
            'city' => ['required', 'string', 'max:60'],
            'pin' => ['nullable', ...self::PIN],
            'interest' => ['nullable', Rule::in(['price', 'finance', 'exchange', 'dealer'])],
            'consent' => ['accepted'],
        ];
    }
}
