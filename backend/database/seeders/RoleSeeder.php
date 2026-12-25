<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * role => [resource => [actions]]
     * Matching ignores case and separators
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
            'livemap' => ['view'],
            'distancereport' => ['view'],
            'enquiry' => ['view', 'update'],
            'salesreport' => ['view'],
        ],
        'hr' => [
            'employee' => ['view', 'create', 'update'],
            'attendance' => ['view', 'create', 'update'],
            'holiday' => ['view', 'create', 'update', 'delete'],
            'livemap' => ['view'],
            'distancereport' => ['view'],
            'enquiry' => ['view'],
        ],
        'sales_coordinator' => [
            'employee' => ['view'],
            'customer' => ['view', 'create', 'update', 'delete'],
            'visit' => ['view'],
            'product' => ['view'],
            'enquiry' => ['view', 'create', 'update', 'delete'],
            'salesreport' => ['view'],
        ],
        'website_editor' => [
            'product' => ['view', 'create', 'update', 'delete'],
            'productcategory' => ['view', 'create', 'update', 'delete'],
            'post' => ['view', 'create', 'update', 'delete'],
            'newsarticle' => ['view', 'create', 'update', 'delete'],
            'jobopening' => ['view', 'create', 'update', 'delete'],
            'media' => ['view', 'create', 'update', 'delete'],
            'brochure' => ['view', 'create', 'update', 'delete'],
        ],
    ];

    /**
     * Permissions are "<Action>:<Subject>" (the names Filament Shield used to generate, kept so policies don't change).
     * A new admin page adds its subject here (Step 18: no generator any more).
     */
    public const SUBJECTS = ['Employee', 'User', 'Role', 'Customer', 'Visit', 'Product', 'ProductCategory', 'Post', 'NewsArticle', 'JobOpening', 'Media', 'Brochure', 'Attendance', 'Holiday', 'Alert', 'Settings', 'LiveMap', 'DistanceReport', 'SalesReport'];  // Settings: super_admin only (Gate::before), no MATRIX row

    public const ACTIONS = ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny',
        'Restore', 'RestoreAny', 'ForceDelete', 'ForceDeleteAny', 'Replicate', 'Reorder'];

    public function run(): void
    {
        foreach (self::SUBJECTS as $subject) {
            foreach (self::ACTIONS as $action) {
                Permission::findOrCreate("$action:$subject", 'web');
            }
        }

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
