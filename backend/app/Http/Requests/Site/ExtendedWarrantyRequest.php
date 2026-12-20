<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** extended-warranty page → POST /api/warranty/extended (multipart). OTP checked in the controller. */
class ExtendedWarrantyRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return [
            'plan' => ['required', Rule::in(array_keys(config('warranty.plans')))],
            'name' => self::NAME,
            'email' => ['required', 'email', 'max:255'],
            'mobile' => self::MOBILE,
            'otp' => self::OTP,
            'model' => ['required', 'string', 'max:60'],
            'vin' => self::VIN,
            'motor_no' => ['required', 'string', 'max:40'],
            'controller_no' => ['required', 'string', 'max:40'],
            'terms' => ['accepted'],
        ];
    }
}
