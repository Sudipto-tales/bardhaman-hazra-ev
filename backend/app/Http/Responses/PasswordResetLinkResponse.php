<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * Same "Check your email" answer whether or not the email is a staff account (no account probing).
 * Only the broker's throttle ("wait before retrying") is shown as an error.
 */
class PasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status) {}

    public function toResponse($request)
    {
        if ($this->status === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => [trans($this->status)]]);
        }

        if ($request->wantsJson()) {
            return response()->json(['message' => trans(Password::RESET_LINK_SENT)]);
        }

        return back()->with(['status' => trans(Password::RESET_LINK_SENT), 'reset_email' => (string) $request->input('email')]);
    }
}
