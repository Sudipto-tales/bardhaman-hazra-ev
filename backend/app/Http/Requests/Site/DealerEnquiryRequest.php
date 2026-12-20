<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** become-a-dealer page → POST /api/dealer-enquiries */
class DealerEnquiryRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return [
            'name' => self::NAME,
            'mobile' => self::MOBILE,
            'email' => ['required', 'email', 'max:255'],
            'state' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:60'],
            'pin' => ['required', ...self::PIN],
            'property' => ['required', Rule::in(['owned', 'rented', 'not_yet'])],
            'format' => ['required', Rule::in(['showroom', 'sub_dealer', 'service_point', 'not_sure'])],
            'business' => ['required', Rule::in(['auto_dealer', 'ev_dealer', 'electronics', 'retail', 'new', 'other'])],
            'area' => ['nullable', 'integer', 'min:100', 'max:20000'],
            'experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'investment' => ['required', Rule::in(['lt10', '10-25', '25-50', 'gt50'])],
            'message' => ['nullable', 'string', 'max:1500'],
            'consent' => ['accepted'],
        ];
    }
}
