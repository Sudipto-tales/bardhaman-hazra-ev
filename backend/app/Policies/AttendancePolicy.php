<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Attendance;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AttendancePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Attendance');
    }

    public function view(AuthUser $authUser, Attendance $attendance): bool
    {
        return $authUser->can('View:Attendance');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Attendance');
    }

    public function update(AuthUser $authUser, Attendance $attendance): bool
    {
        return $authUser->can('Update:Attendance');
    }

    public function delete(AuthUser $authUser, Attendance $attendance): bool
    {
        return $authUser->can('Delete:Attendance');
    }
}
