<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** warranty-registration page → POST /api/warranty/registrations (multipart). OTP checked in the controller. */
class WarrantyRegistrationRequest extends SiteFormRequest
{
    public function rules(): array
    {
        $today = now(config('app.display_timezone'))->toDateString();

        return [
            'name' => self::NAME,
            'email' => ['required', 'email', 'max:255'],
            'mobile' => self::MOBILE,
            'otp' => self::OTP,
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'pin' => ['required', ...self::PIN],
            'model' => ['required', 'string', 'max:60'],
            'reg_no' => ['nullable', ...self::REG_NO],
            'vin' => self::VIN,
            'motor_no' => ['required', 'string', 'max:40'],
            'controller_no' => ['nullable', 'string', 'max:40'],
            'battery_type' => ['required', Rule::in(['lithium', 'graphene', 'na'])],
            'battery_voltage' => ['nullable', 'required_if:battery_type,graphene', Rule::in(['48V', '60V', '72V'])],
            'battery_serial' => ['nullable', 'required_if:battery_type,lithium,graphene', 'string', 'max:40'],
            'charger_serial' => ['nullable', 'required_if:battery_type,lithium,graphene', 'string', 'max:40'],
            'purchase_date' => ['required', 'date_format:Y-m-d', "before_or_equal:$today", 'after:2015-01-01'],
            'dealer' => ['required', 'string', Rule::when($this->input('dealer') !== 'other', Rule::exists('showrooms', 'code')->where('type', 'showroom'))],
            'dealer_other' => ['nullable', 'required_if:dealer,other', 'string', 'max:120'],
            'invoice' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:500'],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return ['invoice.max' => 'The invoice must be 500 KB or smaller.'];
    }
}
