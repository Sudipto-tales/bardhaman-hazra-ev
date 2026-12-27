<?php

use App\Models\Attendance;
use App\Models\Brochure;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\JobOpening;
use App\Models\Media;
use App\Models\NewsArticle;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use Spatie\Permission\Models\Role;

/*
 * Admin panel (Step 18), from html/admin/assets/admin.js (NAV, ROLES, MODULES).
 * Menu items show only when their route exists and the user passes 'can' ([ability, model] or a permission).
 * Later steps add their route (same name as below) and the item appears.
 */
return [
    // Staff sign-in: wrong passwords per minute before Fortify makes them wait (Settings → Security)
    'login_limit' => 5,

    'nav' => [
        ['label' => 'Overview', 'items' => [
            ['route' => 'admin.dashboard', 'icon' => 'space_dashboard', 'label' => 'Dashboard'],
            ['route' => 'admin.live-map', 'icon' => 'map', 'label' => 'Live map', 'can' => 'ViewAny:LiveMap'],                       // 14
        ]],
        ['label' => 'People', 'items' => [
            ['route' => 'admin.employees.index', 'icon' => 'badge', 'label' => 'Field employees', 'can' => ['viewAny', Employee::class], 'count' => 'requests'],
            ['route' => 'admin.staff.index', 'icon' => 'manage_accounts', 'label' => 'Staff', 'can' => ['viewAny', User::class]],
            ['route' => 'admin.roles.index', 'icon' => 'shield_person', 'label' => 'Roles', 'can' => ['viewAny', Role::class]],
        ]],
        ['label' => 'Attendance', 'items' => [                                                            // 11, 15
            ['route' => 'admin.attendance.daily', 'icon' => 'how_to_reg', 'label' => 'Daily'],
            ['route' => 'admin.attendance.index', 'icon' => 'fact_check', 'label' => 'All records'],
            ['route' => 'admin.attendance.sheet', 'icon' => 'calendar_month', 'label' => 'Monthly sheet', 'can' => ['viewAny', Attendance::class]],
            ['route' => 'admin.holidays.index', 'icon' => 'beach_access', 'label' => 'Holidays & leave'],
        ]],
        ['label' => 'Sales', 'items' => [
            ['route' => 'admin.visits.index', 'icon' => 'storefront', 'label' => 'Visit reports', 'can' => ['viewAny', Visit::class]],
            ['route' => 'admin.customers.index', 'icon' => 'store', 'label' => 'Customers', 'can' => ['viewAny', Customer::class]],
            ['route' => 'admin.products.index', 'icon' => 'inventory_2', 'label' => 'Products', 'can' => ['viewAny', Product::class]],
        ]],
        ['label' => 'Content', 'items' => [                                                               // 19 website content
            ['route' => 'admin.posts.index', 'icon' => 'article', 'label' => 'Blog', 'can' => ['viewAny', Post::class]],
            ['route' => 'admin.news.index', 'icon' => 'newspaper', 'label' => 'News', 'can' => ['viewAny', NewsArticle::class]],
            ['route' => 'admin.jobs.index', 'icon' => 'work', 'label' => 'Careers', 'can' => ['viewAny', JobOpening::class]],
        ]],
        ['label' => 'Resources', 'items' => [                                                             // 18h
            ['route' => 'admin.media.index', 'icon' => 'photo_library', 'label' => 'Media', 'can' => ['viewAny', Media::class]],
            ['route' => 'admin.brochures.index', 'icon' => 'picture_as_pdf', 'label' => 'Brochures', 'can' => ['viewAny', Brochure::class]],
        ]],
        ['label' => 'Monitoring', 'items' => [                                                            // 12, 15
            ['route' => 'admin.alerts.index', 'icon' => 'notifications_active', 'label' => 'Alerts', 'count' => 'alerts'],
            ['route' => 'admin.reports.distance', 'icon' => 'route', 'label' => 'Distance & time', 'can' => 'ViewAny:DistanceReport'],
            ['route' => 'admin.reports.products', 'icon' => 'bar_chart', 'label' => 'Sales by product', 'can' => 'ViewAny:SalesReport'],
        ]],
        ['label' => 'System', 'items' => [                                                                // 17, settings
            ['route' => 'admin.app-releases.index', 'icon' => 'system_update', 'label' => 'App releases'],
            ['route' => 'admin.settings', 'icon' => 'settings', 'label' => 'Settings', 'can' => 'View:Settings'],
        ]],
    ],

    // role name => label + one-line note (profile "My access")
    'roles' => [
        'super_admin' => ['Super Admin', 'Everything. Only a Super Admin can edit other Super Admins.'],
        'manager' => ['Manager', 'Runs the field team day to day: map, people, visits, alerts.'],
        'hr' => ['HR', 'People and attendance. No sales, no live map.'],
        'sales_coordinator' => ['Sales Coordinator', "Customers and visit reports. Sees products, can't change them."],
        'website_editor' => ['Website Editor', 'Product catalogue, the website blog, news, careers, media and brochures.'],
    ],

    // "My access" grid: module => [label, permission subject]. Permissions are "<Action>:<Subject>".
    'modules' => [
        'dashboard' => ['Dashboard', null],
        'map' => ['Live map', 'LiveMap'],
        'employee' => ['Field employees', 'Employee'],
        'staff' => ['Staff', 'User'],
        'role' => ['Roles', 'Role'],
        'attendance' => ['Attendance', 'Attendance'],
        'holiday' => ['Holidays & leave', 'Holiday'],
        'visit' => ['Visit reports', 'Visit'],
        'customer' => ['Customers', 'Customer'],
        'product' => ['Products & categories', 'Product'],
        'post' => ['Blog', 'Post'],
        'news' => ['News', 'NewsArticle'],
        'job' => ['Careers', 'JobOpening'],
        'media' => ['Media library', 'Media'],
        'brochure' => ['Brochures', 'Brochure'],
        'alert' => ['Alerts', 'Alert'],
        'report_dist' => ['Distance & time report', 'DistanceReport'],
        'report_sales' => ['Sales report', 'SalesReport'],
        'app_release' => ['App releases', 'AppRelease'],
        'settings' => ['Settings', 'Settings'],
    ],

    // visit outcome => [label, badge kind, icon] (data.js outcomes)
    'outcomes' => [
        'order' => ['Order', 'success', 'shopping_bag'],
        'follow_up' => ['Follow-up', 'info', 'event_repeat'],
        'not_interested' => ['Not interested', 'neutral', 'do_not_disturb_on'],
        'closed' => ['Shop closed', 'warn', 'storefront'],
    ],

    // avatar colours (from the demo data)
    'avatar_colors' => ['#2f7a4d', '#5b4fb0', '#b4632a', '#2563a8', '#9a3d6b', '#3a7d7a', '#7a6a2a', '#4a5568'],
];
