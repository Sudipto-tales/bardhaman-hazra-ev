<?php

namespace Tests\Concerns;

use App\Models\User;
use Spatie\Permission\Models\Role;

/** Staff ready for the admin: own password set, 2FA confirmed (passes password.fresh + 2fa). */
trait CreatesStaff
{
    protected function staff(string $role, array $attrs = []): User
    {
        $user = User::create($attrs + [
            'name' => str($role)->headline()->toString(), 'email' => $role.'@test.local', 'password' => 'password-123456',
            'must_change_password' => false,
        ]);
        $user->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now()])->save();
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    protected function adminUrl(string $path = ''): string
    {
        return 'http://'.config('app.admin_domain').'/'.ltrim($path, '/');
    }
}
