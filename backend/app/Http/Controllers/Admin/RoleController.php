<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * roles.html (replaces Shield's role resource). Matrix = config('admin.modules') × View/Create/Edit/Delete/Export,
 * each cell = the "<Action>:<Subject>" permissions that exist. Cells without permissions yet (later steps) are disabled.
 */
class RoleController extends Controller
{
    /** matrix column => permission actions it grants (first one decides "checked") */
    public const ACTIONS = [
        'view' => ['ViewAny', 'View'],
        'create' => ['Create'],
        'edit' => ['Update'],
        'delete' => ['Delete', 'DeleteAny'],
        'export' => ['Export'],
    ];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::where('guard_name', 'web')->withCount('users')->with('permissions')->orderBy('id')->get();
        $current = $roles->firstWhere('name', $request->query('role'))
            ?? $roles->firstWhere('name', '!=', 'super_admin') ?? $roles->first();

        return view('admin.roles.index', [
            'roles' => $roles,
            'current' => $current,
            'matrix' => $current ? $this->matrix($current) : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Role::class);
        $request->merge(['name' => str($request->input('name'))->squish()->snake()->toString()]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('roles')->where('guard_name', 'web')],
        ]);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);

        return redirect()->route('admin.roles.index', ['role' => $role->name])->with('toast', __('Role created'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('update', $role);
        abort_if($role->name === 'super_admin', 422, 'Super Admin always has every permission.');

        $checked = (array) $request->input('perms', []);
        $existing = Permission::where('guard_name', 'web')->pluck('name')->flip();

        DB::transaction(function () use ($role, $checked, $existing) {
            foreach (config('admin.modules') as $module => [, $subject]) {
                if ($subject === null) {
                    continue;
                }
                foreach (self::ACTIONS as $column => $actions) {
                    $names = collect($actions)->map(fn ($a) => "$a:$subject")->filter(fn ($p) => $existing->has($p));
                    if ($names->isEmpty()) {
                        continue;
                    }
                    ! empty($checked[$module][$column])
                        ? $role->givePermissionTo($names->all())
                        : $role->revokePermissionTo($names->all());
                }
            }
        });

        return redirect()->route('admin.roles.index', ['role' => $role->name])->with('toast', __('Permissions saved'));
    }

    /** module => [label, cells: column => [exists, checked]] */
    /** 18g: only custom roles (not in config admin.roles) that nobody holds. */
    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('delete', $role);

        if (array_key_exists($role->name, config('admin.roles'))) {
            return back()->with('toast', __('Built-in roles can’t be deleted.'))->with('toast_icon', 'error');
        }
        if ($role->users()->exists()) {
            return back()->with('toast', __('Move its staff to another role first.'))->with('toast_icon', 'error');
        }

        $role->delete();   // spatie clears role_has_permissions + its cache

        return redirect()->route('admin.roles.index')->with('toast', __('Role deleted'))->with('toast_icon', 'delete');
    }

    private function matrix(Role $role): array
    {
        $existing = Permission::where('guard_name', 'web')->pluck('name')->flip();
        $granted = $role->permissions->pluck('name')->flip();
        $all = $role->name === 'super_admin';

        return collect(config('admin.modules'))->map(function (array $m) use ($existing, $granted, $all) {
            [$label, $subject] = $m;
            $cells = collect(self::ACTIONS)->map(function (array $actions, string $column) use ($subject, $existing, $granted, $all) {
                $permission = $subject ? $actions[0].':'.$subject : null;
                $exists = $permission && $existing->has($permission);

                return ['exists' => $exists, 'checked' => $all || ($subject === null && $column === 'view') || ($exists && $granted->has($permission))];
            })->all();

            return ['label' => $label, 'cells' => $cells, 'fixed' => $subject === null];
        })->all();
    }
}
