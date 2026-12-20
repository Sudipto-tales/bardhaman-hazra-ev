<?php

namespace App\Http\Requests\Site;

use Illuminate\Validation\Rule;

/** contest page → POST /api/contest-entries (multipart). Contests are listed in the page script, so contest is kept as text. */
class ContestEntryRequest extends SiteFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        if (is_string($this->input('handle'))) {
            $this->merge(['handle' => '@'.ltrim(trim($this->input('handle')), '@')]);
        }
        if (is_string($this->input('post_url'))) {
            $this->merge(['post_url' => trim($this->input('post_url'))]);
        }
    }

    public function rules(): array
    {
        return [
            'contest' => ['required', 'string', 'max:60'],
            'name' => self::NAME,
            'mobile' => self::MOBILE,
            'email' => ['required', 'email', 'max:255'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'post_url' => ['required', 'url:http,https', 'max:500',
                Rule::unique('contest_entries')->where('contest', $this->input('contest'))],
            'handle' => ['required', 'regex:/^@[A-Za-z0-9._]{2,30}$/'],
            'owner' => ['nullable', Rule::in(['yes', 'no'])],
            'story' => ['nullable', 'string', 'max:600'],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return ['post_url.unique' => 'This post has already been entered in this contest.'];
    }
}
