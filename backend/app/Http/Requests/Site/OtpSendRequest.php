<?php

namespace App\Http\Requests\Site;

/** OTP widget → POST /api/otp/send { mobile } */
class OtpSendRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return ['mobile' => self::MOBILE];
    }
}
