<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Alert;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AlertPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Alert');
    }

    public function view(AuthUser $authUser, Alert $alert): bool
    {
        return $authUser->can('View:Alert');
    }
}
