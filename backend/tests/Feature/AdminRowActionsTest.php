<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\BlogSeeder;
use Database\Seeders\JobOpeningSeeder;
use Database\Seeders\NewsSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 18g: View / Edit / Delete row actions + List/Grid view on the admin lists. */
class AdminRowActionsTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function visitFor(Customer $customer): Visit
    {
        $e = Employee::create(['name' => 'Priya', 'phone' => '9000000001', 'password' => 'x']);

        return Visit::create(['uuid' => (string) Str::uuid(), 'employee_id' => $e->id, 'customer_id' => $customer->id, 'outcome' => 'order',
            'started_at' => now()->subMinutes(10), 'submitted_at' => now(), 'lat' => 18.5, 'lng' => 73.8, 'total_amount' => 100, 'paid_amount' => 0]);
    }

    // ---------- Grid view ----------

    public function test_every_gridable_list_renders_toggle_cards_and_actions(): void
    {
        $this->seed([BlogSeeder::class, NewsSeeder::class, JobOpeningSeeder::class]);
        Product::factory()->create(['name' => 'Storm']);
        Customer::create(['name' => 'Laxmi Stores', 'phone' => '9800000001']);
        Employee::create(['name' => 'Priya Patil', 'phone' => '9000000001', 'password' => 'x']);
        $this->actingAs($this->staff('super_admin'));

        foreach (['products', 'posts', 'news', 'jobs', 'customers', 'employees', 'staff'] as $page) {
            // Grid is the default (18h); ?view=table switches to rows.
            $this->get($this->adminUrl($page))->assertOk()
                ->assertSee('data-view-key="', false)->assertSee('class="card-grid"', false)->assertSee('ent-card', false)
                ->assertSee('row-acts', false)->assertDontSee('class="tbl"', false);

            $this->get($this->adminUrl("$page?view=table"))->assertOk()
                ->assertSee('class="tbl"', false)->assertSee('row-acts', false)
                ->assertDontSee('class="card-grid"', false);
        }
    }

    public function test_lists_without_grid_have_no_toggle(): void
    {
        $this->actingAs($this->staff('super_admin'));

        foreach (['visits', 'holidays'] as $page) {
            $this->get($this->adminUrl("$page?view=grid"))->assertOk()
                ->assertDontSee('data-view-key="', false)->assertDontSee('class="card-grid"', false);
        }
    }

    public function test_grid_keeps_filters_pages_by_24_and_offers_a_sort_select(): void
    {
        foreach (range(1, 30) as $i) {
            Customer::create(['name' => sprintf('Store %02d', $i), 'phone' => '98000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'area' => 'Kothrud']);
        }
        $this->actingAs($this->staff('super_admin'));

        $this->get($this->adminUrl('customers?view=grid&area=Kothrud&sort=name'))->assertOk()
            ->assertSee('Showing 1–24 of 30')
            ->assertSee('<input type="hidden" name="view" value="grid">', false)   // search/filter form keeps grid
            ->assertSee('aria-label="Sort"', false)
            ->assertSee('<option value="name" selected', false);

        $this->get($this->adminUrl('customers?area=Kothrud'))->assertSee('Showing 1–24 of 30');          // grid by default
        $this->get($this->adminUrl('customers?view=table&area=Kothrud'))->assertSee('Showing 1–10 of 30');
    }

    // ---------- Actions follow permissions ----------

    public function test_view_only_role_sees_no_edit_or_delete(): void
    {
        $c = Customer::create(['name' => 'Laxmi Stores', 'phone' => '9800000001']);
        $this->actingAs($this->staff('manager'));   // customer: view only

        $this->get($this->adminUrl('customers'))->assertOk()
            ->assertSee('aria-label="View Laxmi Stores"', false)
            ->assertDontSee('aria-label="Edit Laxmi Stores"', false)
            ->assertDontSee('aria-label="Delete Laxmi Stores"', false);

        $this->delete($this->adminUrl("customers/{$c->id}"))->assertForbidden();
        $this->assertModelExists($c);
    }

    public function test_posts_and_news_have_edit_and_delete_icons(): void
    {
        $this->seed([BlogSeeder::class, NewsSeeder::class]);
        $post = Post::first();
        $this->actingAs($this->staff('website_editor'));

        $this->get($this->adminUrl('posts'))->assertSee('aria-label="Edit '.e($post->title).'"', false)
            ->assertSee(route('admin.posts.destroy', $post), false);
        $this->get($this->adminUrl('news'))->assertSee('class="row-del"', false);
    }

    // ---------- Customers ----------

    public function test_customer_without_visits_can_be_deleted(): void
    {
        $c = Customer::create(['name' => 'Laxmi Stores', 'phone' => '9800000001']);
        $c->contacts()->create(['name' => 'Ramesh', 'phone' => '9800000002']);
        $this->actingAs($this->staff('sales_coordinator'));

        $this->delete($this->adminUrl("customers/{$c->id}"))->assertRedirect($this->adminUrl('customers'));
        $this->assertModelMissing($c);
        $this->assertDatabaseCount('customer_contacts', 0);
    }

    public function test_customer_with_visits_is_kept(): void
    {
        $c = Customer::create(['name' => 'Laxmi Stores', 'phone' => '9800000001']);
        $this->visitFor($c);
        $this->actingAs($this->staff('sales_coordinator'));

        $this->get($this->adminUrl('customers'))->assertSee('Has visit reports', false)
            ->assertDontSee('action="'.route('admin.customers.destroy', $c).'"', false);
        $this->delete($this->adminUrl("customers/{$c->id}"))->assertRedirect()->assertSessionHas('toast_icon', 'error');
        $this->assertModelExists($c);
    }

    // ---------- Employees: no delete ----------

    public function test_employee_rows_offer_deactivate_not_delete(): void
    {
        $e = Employee::create(['name' => 'Priya Patil', 'phone' => '9000000001', 'password' => 'x']);
        $this->actingAs($this->staff('super_admin'));

        $this->get($this->adminUrl('employees'))->assertOk()
            ->assertSee('aria-label="Deactivate Priya Patil"', false)
            ->assertSee(route('admin.employees.show', [$e, 'edit' => 1]), false)
            ->assertDontSee('aria-label="Delete Priya Patil"', false);

        $this->put($this->adminUrl("employees/{$e->id}/active"), ['is_active' => '0'])->assertRedirect();
        $this->assertFalse($e->fresh()->is_active);
        $this->get($this->adminUrl('employees'))->assertSee('aria-label="Activate Priya Patil"', false);
    }

    // ---------- Staff ----------

    public function test_staff_can_be_deleted_but_not_yourself_or_the_last_super_admin(): void
    {
        $admin = $this->staff('super_admin');
        $hr = $this->staff('hr');
        $this->actingAs($admin);

        $this->get($this->adminUrl('staff'))->assertSee('aria-label="Delete Hr"', false)
            ->assertDontSee('aria-label="Delete Super Admin"', false);

        $this->delete($this->adminUrl("staff/{$hr->id}"))->assertRedirect()->assertSessionHas('toast', 'Staff member deleted');
        $this->assertModelMissing($hr);

        $this->delete($this->adminUrl("staff/{$admin->id}"))->assertSessionHas('toast_icon', 'error');
        $this->assertModelExists($admin);

        // another super admin can't remove the only one left either
        $other = $this->staff('super_admin', ['email' => 'other@test.local']);
        $other->removeRole('super_admin');
        $other->assignRole(Role::findOrCreate('super_admin', 'web'));
        $this->assertSame(2, User::role('super_admin')->count());
        $this->actingAs($other)->delete($this->adminUrl("staff/{$admin->id}"))->assertSessionHas('toast', 'Staff member deleted');
        $this->assertModelMissing($admin);
    }

    public function test_only_super_admin_deletes_super_admins(): void
    {
        $sa = $this->staff('super_admin');
        $role = Role::findOrCreate('people_admin', 'web');
        $role->givePermissionTo(['ViewAny:User', 'Delete:User']);
        $pa = $this->staff('people_admin');

        $this->actingAs($pa)->delete($this->adminUrl("staff/{$sa->id}"))->assertForbidden();
        $this->assertModelExists($sa);
    }

    // ---------- Roles ----------

    public function test_only_unused_custom_roles_can_be_deleted(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $custom = Role::findOrCreate('area_manager', 'web');

        $this->get($this->adminUrl('roles?role=area_manager'))->assertSee('Delete role');
        $this->get($this->adminUrl('roles?role=manager'))->assertDontSee('Delete role');

        $this->delete($this->adminUrl('roles/'.Role::findByName('manager', 'web')->id))->assertSessionHas('toast_icon', 'error');
        $this->assertNotNull(Role::where('name', 'manager')->first());

        $user = $this->staff('area_manager', ['email' => 'am@test.local']);
        $this->delete($this->adminUrl("roles/{$custom->id}"))->assertSessionHas('toast_icon', 'error');

        $user->syncRoles([]);
        $this->delete($this->adminUrl("roles/{$custom->id}"))->assertRedirect($this->adminUrl('roles'));
        $this->assertNull(Role::where('name', 'area_manager')->first());
    }

    // ---------- Visits: view only ----------

    public function test_visits_rows_have_view_only(): void
    {
        $v = $this->visitFor(Customer::create(['name' => 'Laxmi Stores', 'phone' => '9800000001']));
        $this->actingAs($this->staff('super_admin'));

        $this->get($this->adminUrl('visits'))->assertOk()
            ->assertSee('aria-label="View visit #'.$v->id.'"', false)
            ->assertDontSee('class="row-del"', false);
    }
}
