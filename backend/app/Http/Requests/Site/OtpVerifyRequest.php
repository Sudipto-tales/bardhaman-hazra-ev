<?php

namespace App\Http\Requests\Site;

/** OTP widget → POST /api/otp/verify { mobile, code } */
class OtpVerifyRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return ['mobile' => self::MOBILE, 'code' => self::OTP];
    }
}
