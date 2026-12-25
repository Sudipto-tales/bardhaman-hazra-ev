<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\JobOpening;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class JobOpeningPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:JobOpening');
    }

    public function view(AuthUser $authUser, JobOpening $model): bool
    {
        return $authUser->can('View:JobOpening');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:JobOpening');
    }

    public function update(AuthUser $authUser, ?JobOpening $model = null): bool
    {
        return $authUser->can('Update:JobOpening');
    }

    public function delete(AuthUser $authUser, ?JobOpening $model = null): bool
    {
        return $authUser->can('Delete:JobOpening');
    }
}
