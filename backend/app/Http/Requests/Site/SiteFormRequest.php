<?php

namespace App\Http\Requests\Site;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for the public website forms (Step 16b). Rules mirror the page validators in public/scripts/site.js.
 * Mobile: "+91 98290-16542" → "9829016542".
 */
abstract class SiteFormRequest extends FormRequest
{
    protected const NAME = ['required', 'string', 'regex:/^[\p{L} .\'-]{2,60}$/u'];

    protected const MOBILE = ['required', 'regex:/^[6-9]\d{9}$/'];

    protected const PIN = ['regex:/^[1-9]\d{5}$/'];

    /** Chassis / VIN as on the frame: 6–17 letters/numbers, no I, O, Q (stored upper case). */
    protected const VIN = ['required', 'string', 'regex:/^[A-HJ-NPR-Z0-9]{6,17}$/'];

    /** Registration number without spaces: WB02AB1234 or BH series 22BH1234AB. */
    protected const REG_NO = ['regex:/^([A-Z]{2}\d{1,2}[A-Z]{0,3}\d{1,4}|\d{2}BH\d{4}[A-Z]{1,2})$/'];

    protected const OTP = ['required', 'string', 'regex:/^\d{4,6}$/'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('mobile'))) {
            $mobile = preg_replace('/\D/', '', preg_replace('/^(\+?91)?[\s-]*/', '', trim($this->input('mobile'))));
            $this->merge(['mobile' => $mobile]);
        }
        foreach (['name', 'city', 'email'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
        foreach (['vin', 'reg_no', 'motor_no', 'controller_no', 'battery_serial', 'charger_serial'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => strtoupper(preg_replace('/\s+/', '', $this->input($field)))]);
            }
        }
    }

    /** Columns every form stores besides its own fields. */
    public function meta(): array
    {
        return [
            'page' => substr((string) $this->input('page'), 0, 100) ?: null,
            'ip' => $this->ip(),
        ];
    }
}
