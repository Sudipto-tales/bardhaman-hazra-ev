<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** test-ride page → POST /api/test-rides (JSON body). Slot availability is checked in the controller (409). */
class TestRideRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return [
            'showroom_id' => ['required', 'string', Rule::exists('showrooms', 'code')->where('is_active', true)->where('type', 'showroom')],
            'model_id' => ['required', 'string', 'max:60'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'regex:/^([01]\d|2[0-3]):00$/'],
            'name' => self::NAME,
            'mobile' => self::MOBILE,
            'email' => ['required', 'email', 'max:255'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'pin' => ['required', ...self::PIN],
            'contact_via' => ['required', Rule::in(['call', 'whatsapp', 'email'])],
            'message' => ['nullable', 'string', 'max:500'],
            'consent' => ['accepted'],
            'search_pin' => ['nullable', ...self::PIN],
        ];
    }

    public function messages(): array
    {
        return ['showroom_id.exists' => 'Please choose a showroom that offers test rides.'];
    }
}
