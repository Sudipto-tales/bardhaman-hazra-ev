<?php

use App\Http\Controllers\Admin\AccountSetupController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProfileController;
use Illuminate\Support\Facades\Route;

/*
 * Staff admin panel (Step 18), Blade pages copied from html/admin.
 * Sign-in, 2FA challenge, password reset and the profile/password/2FA form posts are Fortify's routes
 * (config/fortify.php, same domain).
 */
Route::domain(config('app.admin_domain'))->name('admin.')->middleware(['auth:web', 'active'])->group(function () {
    // First sign-in: own password first, then 2FA
    Route::get('password/new', [AccountSetupController::class, 'newPassword'])->name('password.new');
    Route::put('password/new', [AccountSetupController::class, 'saveNewPassword'])->name('password.new.save');
    Route::get('two-factor/setup', [AccountSetupController::class, 'twoFactor'])
        ->middleware('password.fresh')->name('two-factor.setup');

    Route::middleware(['password.fresh', '2fa'])->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('profile', [ProfileController::class, 'show'])->name('profile');
        Route::get('profile/recovery-codes', [ProfileController::class, 'recoveryCodes'])
            ->middleware('password.confirm')->name('profile.recovery-codes');
        Route::delete('profile/sessions', [ProfileController::class, 'destroyOtherSessions'])->name('profile.sessions.others');
        Route::delete('profile/sessions/{session}', [ProfileController::class, 'destroySession'])->name('profile.sessions.destroy');
    });
});
