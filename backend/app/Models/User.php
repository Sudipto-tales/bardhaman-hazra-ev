<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable, TwoFactorAuthenticatable;

    /** Same as the DB defaults, so a freshly created model has them without refresh(). */
    protected $attributes = ['is_active' => true, 'must_change_password' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    /** "Arjun Mehra" → "AM" (demo avatars) */
    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))->filter()->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '?';
    }

    public function avatarColor(): string
    {
        $colors = config('admin.avatar_colors');

        return $this->hasRole('super_admin') ? '#121614' : $colors[($this->id ?? 0) % count($colors)];
    }

    /** First role as shown in the admin ("Super Admin", "HR", …). */
    public function roleLabel(): string
    {
        $role = $this->getRoleNames()->first();

        return $role ? (config("admin.roles.$role.0") ?? str($role)->headline()) : 'No role';
    }

    /** 2FA is required for all staff: set up and confirmed (Fortify). */
    public function hasTwoFactorSetUp(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * End every other sign-in of this user: database sessions except the current one, and
     * "remember me" cookies (new remember token).
     */
    public function signOutOtherSessions(?string $keepSessionId = null): void
    {
        $keepSessionId ??= session()->getId();

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $this->getKey())
            ->where('id', '!=', $keepSessionId)
            ->delete();

        $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }

    protected static function booted(): void
    {
        static::updating(function (User $user) {
            // Password changed by the user themselves → clear the flag.
            // Admin reset sets must_change_password = true in the same save, so it stays true.
            if ($user->isDirty('password') && ! $user->isDirty('must_change_password')) {
                $user->must_change_password = false;
            }

            if ($user->isDirty('is_active') && ! $user->is_active && $user->is(auth()->user())) {
                throw ValidationException::withMessages(['is_active' => 'You cannot deactivate your own account.']);
            }
        });

        static::deleting(function (User $user) {
            if ($user->is(auth()->user())) {
                throw ValidationException::withMessages(['user' => 'You cannot delete your own account.']);
            }
        });
    }
}
