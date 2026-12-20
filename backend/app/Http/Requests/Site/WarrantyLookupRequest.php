<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** warranty-policy page "Check your warranty" → POST /api/warranty/lookup { by, id, mobile, otp } (JSON). */
class WarrantyLookupRequest extends SiteFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        if (is_string($this->input('id'))) {
            $this->merge(['id' => strtoupper(preg_replace('/\s+/', '', $this->input('id')))]);
        }
    }

    public function rules(): array
    {
        return [
            'by' => ['required', Rule::in(['vin', 'reg'])],
            'id' => $this->input('by') === 'reg' ? ['required', 'string', ...self::REG_NO] : self::VIN,
            'mobile' => self::MOBILE,
            'otp' => self::OTP,
        ];
    }
}
