<?php

namespace App\Http\Requests\Site;

/** service-support page, service request → POST /api/service-requests */
class ServiceRequestRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return [
            'name' => self::NAME,
            'mobile' => self::MOBILE,
            'model' => ['required', 'string', 'max:60'],
            'vin' => ['required', 'regex:/^[A-HJ-NPR-Z0-9]{6,17}$/i'],
            'category' => ['required', 'string', 'max:30'],
            'centre' => ['required', 'string', 'max:60'],
            'issue' => ['required', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'consent' => ['accepted'],
        ];
    }
}
