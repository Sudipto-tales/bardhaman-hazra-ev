<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** career page → POST /api/applications (multipart). Jobs are listed in the page script, so position is kept as text. */
class JobApplicationRequest extends SiteFormRequest
{
    public function rules(): array
    {
        return [
            'position' => ['required', 'string', 'max:60'],
            'name' => self::NAME,
            'mobile' => self::MOBILE,
            'email' => ['required', 'email', 'max:255'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'experience' => ['required', Rule::in(['0', '1-2', '3-5', '6-10', '10+'])],
            'notice' => ['required', Rule::in(['now', '15', '30', '60', '90'])],
            'profile_url' => ['nullable', 'url:http,https', 'max:500'],
            'resume' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:2048'],
            'note' => ['nullable', 'string', 'max:1500'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return ['resume.max' => 'The CV must be 2 MB or smaller.'];
    }
}
