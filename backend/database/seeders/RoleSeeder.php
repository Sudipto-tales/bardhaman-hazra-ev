<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * role => [resource => [actions]]
     * Matching ignores case and separators, so it works with any Shield naming format
     * ("view_any_sales::report", "ViewAny:SalesReport", ...).
     */
    private const MATRIX = [
        'manager' => [
            'employee' => ['view', 'create', 'update'],
            'customer' => ['view'],
            'attendance' => ['view'],
            'holiday' => ['view'],
            'visit' => ['view'],
            'alert' => ['view'],
            'dailysummary' => ['view'],
            'enquiry' => ['view', 'update'],
        ],
        'hr' => [
            'employee' => ['view', 'create', 'update'],
            'attendance' => ['view', 'create', 'update'],
            'holiday' => ['view', 'create', 'update', 'delete'],
            'dailysummary' => ['view'],
            'enquiry' => ['view'],
        ],
        'sales_coordinator' => [
            'employee' => ['view'],
            'customer' => ['view', 'create', 'update', 'delete'],
            'visit' => ['view'],
            'product' => ['view'],
            'enquiry' => ['view', 'create', 'update', 'delete'],
        ],
        'website_editor' => [
            'product' => ['view', 'create', 'update', 'delete'],
            'productcategory' => ['view', 'create', 'update', 'delete'],
        ],
    ];

    public function run(): void
    {
        Role::findOrCreate('super_admin', 'web');

        $permissions = Permission::where('guard_name', 'web')->get();

        foreach (self::MATRIX as $roleName => $resources) {
            $granted = $permissions->filter(function ($permission) use ($resources) {
                $name = strtolower(preg_replace('/[^a-z]/i', '', $permission->name));

                foreach ($resources as $resource => $actions) {
                    foreach ($actions as $action) {
                        if (str_starts_with($name, $action) && str_ends_with($name, $resource)) {
                            return true;
                        }
                    }
                }

                return false;
            });

            Role::findOrCreate($roleName, 'web')->syncPermissions($granted);
        }
    }
}
