<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Fortify\PasswordValidationRules;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/** First sign-in: forced new password (login.html step 3), then 2FA setup. */
class AccountSetupController extends Controller
{
    use PasswordValidationRules;

    public function newPassword(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.new-password');
    }

    public function saveNewPassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'password' => [...$this->passwordRules(), function (string $attribute, mixed $value, \Closure $fail) use ($user) {
                if (Hash::check((string) $value, $user->password)) {
                    $fail(__('Choose a new password, not the temporary one.'));
                }
            }],
        ]);

        $user->update(['password' => $request->input('password')]);   // clears must_change_password (User::booted)
        $user->signOutOtherSessions();

        return redirect()->route('admin.dashboard');
    }

    /** Required 2FA: enable → scan QR + confirm code → recovery codes. Posts go to Fortify's routes. */
    public function twoFactor(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $justConfirmed = session('status') === 'two-factor-authentication-confirmed';

        if ($user->hasTwoFactorSetUp() && ! $justConfirmed) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.two-factor-setup', [
            'user' => $user,
            'step' => $justConfirmed ? 'codes' : ($user->two_factor_secret ? 'scan' : 'start'),
        ]);
    }
}
