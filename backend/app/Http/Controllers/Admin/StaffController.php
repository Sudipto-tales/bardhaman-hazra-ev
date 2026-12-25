<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ListQuery;
use App\Support\TempPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/** staff.html (replaces Filament UserResource). Staff are invited with a temporary password; deactivate or delete (18g). */
class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->with('roles');
        ListQuery::search($query, $request->query('q'), ['name', 'email']);
        if ($role = $request->query('role')) {
            $query->role($role);
        }
        ListQuery::sort($query, $request, ['name' => 'name', 'last' => 'last_login_at'], 'name');

        return view('admin.staff.index', [
            'staff' => $query->paginate(ListQuery::perPage(gridable: true))->withQueryString(),
            'roles' => Role::where('guard_name', 'web')->orderBy('id')->get(),
            'assignable' => $this->assignableRoles($request->user()),
            'stats' => [
                'active' => User::where('is_active', true)->count(),
                'roles' => Role::where('guard_name', 'web')->count(),
                'mustChange' => User::where('must_change_password', true)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);
        $data = $this->validated($request);
        $password = TempPassword::make();

        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'is_active' => $data['is_active'],
            'password' => $password, 'must_change_password' => true,
        ]);
        $user->syncRoles([$data['role']]);

        return back()->with('temp_password', [$user->name, $user->email, $password])
            ->with('toast', __('Invite created · share the temporary password'));
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $this->authorize('update', $staff);
        $data = $this->validated($request, $staff);
        $self = $staff->is($request->user());

        if ($self && ($data['role'] !== $staff->getRoleNames()->first() || ! $data['is_active'])) {
            throw ValidationException::withMessages(['role' => __("You can't change your own role or deactivate yourself.")]);
        }

        DB::transaction(function () use ($staff, $data) {
            $staff->update(['name' => $data['name'], 'email' => $data['email'], 'is_active' => $data['is_active']]);
            $staff->syncRoles([$data['role']]);
            if (! $data['is_active']) {
                $staff->signOutOtherSessions('');   // deactivated: end all their sign-ins
            }
        });

        return back()->with('toast', __('Saved'));
    }

    /**
     * 18g: delete a staff account. Not yourself, not the last Super Admin. Records they made
     * (attendance edits, holidays, warranty checks, setting changes) keep, with the user link nulled.
     */
    public function destroy(Request $request, User $staff): RedirectResponse
    {
        $this->authorize('delete', $staff);

        if ($staff->is($request->user())) {
            return back()->with('toast', __("You can't delete your own account."))->with('toast_icon', 'error');
        }
        if ($staff->hasRole('super_admin') && User::role('super_admin')->count() <= 1) {
            return back()->with('toast', __("Can't delete the last Super Admin."))->with('toast_icon', 'error');
        }

        DB::transaction(function () use ($staff) {
            $staff->signOutOtherSessions('');
            $staff->notifications()->delete();
            $staff->syncRoles([]);
            $staff->delete();
        });

        return back()->with('toast', __('Staff member deleted'))->with('toast_icon', 'delete');
    }

    /** "Reset password & 2FA": new temporary password, 2FA set up again, signed out everywhere. */
    public function reset(Request $request, User $staff): RedirectResponse
    {
        $this->authorize('update', $staff);
        abort_if($staff->is($request->user()), 422, 'Use My profile to change your own password.');
        $password = TempPassword::make();

        $staff->forceFill([
            'password' => $password, 'must_change_password' => true,
            'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
        ])->save();
        $staff->signOutOtherSessions('');

        return back()->with('temp_password', [$staff->name, $staff->email, $password])
            ->with('toast', __('Reset done'))->with('toast_icon', 'lock_reset');
    }

    private function validated(Request $request, ?User $staff = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($staff)],
            'role' => ['required', Rule::in($this->assignableRoles($request->user())->pluck('name'))],
            'is_active' => ['boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /** Only a Super Admin can make someone a Super Admin. */
    private function assignableRoles(User $user)
    {
        return Role::where('guard_name', 'web')->orderBy('id')
            ->when(! $user->hasRole('super_admin'), fn ($q) => $q->where('name', '!=', 'super_admin'))->get();
    }
}
