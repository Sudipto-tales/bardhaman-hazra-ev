<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Brochure;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class BrochurePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Brochure');
    }

    public function view(AuthUser $authUser, Brochure $model): bool
    {
        return $authUser->can('View:Brochure');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Brochure');
    }

    public function update(AuthUser $authUser, ?Brochure $model = null): bool
    {
        return $authUser->can('Update:Brochure');
    }

    public function delete(AuthUser $authUser, ?Brochure $model = null): bool
    {
        return $authUser->can('Delete:Brochure');
    }
}
