<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Visit;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 18c: Visits + Customers admin pages (Blade, replaces the Filament resources from Step 8). */
class AdminVisitPagesTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private Customer $store;

    private Visit $clean;

    private Visit $flagged;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->actingAs($this->staff('super_admin'));

        $employee = Employee::create(['name' => 'Ravi', 'phone' => '9000000001', 'password' => 'x']);
        $this->store = Customer::create(['name' => 'Sharma Traders', 'phone' => '9811111111', 'area' => 'Kothrud', 'lat' => 22.57, 'lng' => 88.36]);
        $product = Product::create([
            'product_category_id' => ProductCategory::create(['name' => 'G', 'slug' => 'g'])->id, 'name' => 'Widget',
        ]);

        $visit = fn (array $attrs) => Visit::create($attrs + [
            'uuid' => (string) Str::uuid(), 'employee_id' => $employee->id, 'customer_id' => $this->store->id,
            'outcome' => 'order', 'rating' => 4, 'total_amount' => 1000, 'paid_amount' => 400, 'payment_mode' => 'cash',
            'started_at' => now()->subMinutes(30), 'submitted_at' => now(), 'lat' => 22.57, 'lng' => 88.36,
            'distance_from_store_m' => 10,
        ]);
        $this->clean = $visit([]);
        $this->clean->items()->create(['product_id' => $product->id, 'product_name' => 'Widget', 'deal_amount' => 1000, 'paid_amount' => 400]);
        $this->clean->photos()->create(['path' => 'visits/p.jpg', 'source' => 'camera']);
        $this->flagged = $visit(['distance_from_store_m' => 2500, 'outcome' => 'follow_up', 'total_amount' => 0, 'paid_amount' => 0]); // far (> 100 m)
    }

    private function row(Visit|Customer $model): string
    {
        return 'data-href="'.route($model instanceof Visit ? 'admin.visits.show' : 'admin.customers.show', $model).'"';
    }

    public function test_visits_list_filters_and_totals(): void
    {
        $this->get($this->adminUrl('visits'))->assertOk()
            ->assertSee($this->row($this->clean), false)->assertSee($this->row($this->flagged), false)
            ->assertSee('Total · 2 visits')->assertSee('₹1,000');

        $this->get($this->adminUrl('visits?flag=1'))->assertSee($this->row($this->flagged), false)->assertDontSee($this->row($this->clean), false);
        $this->get($this->adminUrl('visits?outcome=order'))->assertSee($this->row($this->clean), false)->assertDontSee($this->row($this->flagged), false);
        $this->get($this->adminUrl('visits?q=%23'.$this->flagged->id))->assertSee($this->row($this->flagged), false)->assertDontSee($this->row($this->clean), false);
        $this->get($this->adminUrl('visits?q=nobody'))->assertSee('Nothing matches these filters.');
        $this->get($this->adminUrl('visits?group=emp'))->assertOk()->assertSee('<tr class="group"><td colspan="10">Ravi</td></tr>', false);
        $this->get($this->adminUrl('visits?period=yesterday'))->assertDontSee($this->row($this->clean), false);

        $this->assertSame(['far'], $this->flagged->flags());
        $this->assertSame([], $this->clean->flags());
    }

    public function test_visit_view_page_renders(): void
    {
        $this->get($this->adminUrl("visits/{$this->clean->id}"))->assertOk()
            ->assertSee('Visit #'.$this->clean->id)->assertSee('Sharma Traders')->assertSee('Widget')
            ->assertSee('₹600')                                         // pending
            ->assertSee('google.com/maps/search/?api=1&amp;query=22.57', false)
            ->assertSee('storage/visits/p.jpg', false);

        $this->get($this->adminUrl("visits/{$this->flagged->id}"))->assertSee('Sent 2500 m from the store');
    }

    public function test_customer_list_and_page(): void
    {
        Customer::create(['name' => 'Ganesh Hardware', 'phone' => '9822222222', 'area' => 'Baner']);

        $this->get($this->adminUrl('customers'))->assertOk()->assertSee('Sharma Traders')->assertSee('Ganesh Hardware');
        $this->get($this->adminUrl('customers?area=Kothrud'))->assertSee('Sharma Traders')->assertDontSee('Ganesh Hardware');
        $this->get($this->adminUrl('customers?q=ganesh'))->assertSee('Ganesh Hardware')->assertDontSee('Sharma Traders');

        $this->get($this->adminUrl("customers/{$this->store->id}"))->assertOk()
            ->assertSee('₹1,000')->assertSee('2 visits')->assertSee($this->row($this->clean), false);
    }

    public function test_customer_create_edit_and_contacts(): void
    {
        $this->post($this->adminUrl('customers'), ['name' => 'Dup', 'phone' => '+91 98111 11111'])->assertSessionHasErrors('phone');
        $this->post($this->adminUrl('customers'), ['name' => 'New India Hardware', 'phone' => '9833333333', 'area' => 'Aundh'])->assertRedirect();
        $new = Customer::where('phone', '9833333333')->sole();

        $this->put($this->adminUrl("customers/{$new->id}"), ['name' => 'New India Hardware', 'phone' => '9833333333', 'radius_m' => 10])
            ->assertSessionHasErrors('radius_m');
        $this->put($this->adminUrl("customers/{$new->id}"), ['name' => 'New India Hardware', 'phone' => '9833333333', 'radius_m' => 150,
            'store_type' => 'retail', 'lat' => 18.5, 'lng' => 73.8, 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame([150, 'retail'], [$new->fresh()->radius_m, $new->fresh()->store_type]);

        $this->post($this->adminUrl("customers/{$new->id}/contacts"), ['name' => 'Raj', 'phone' => '9844444444', 'designation' => 'owner'])->assertSessionHasNoErrors();
        $this->post($this->adminUrl("customers/{$new->id}/contacts"), ['name' => 'Raj 2', 'phone' => '9844444444'])->assertSessionHasErrorsIn('contact', 'phone');
        $contact = $new->contacts()->sole();
        $this->put($this->adminUrl("customers/{$new->id}/contacts/{$contact->id}"), ['name' => 'Raj Shah', 'phone' => '9844444444'])->assertSessionHasNoErrors();
        $this->assertSame('Raj Shah', $contact->fresh()->name);
        $this->delete($this->adminUrl("customers/{$this->store->id}/contacts/{$contact->id}"))->assertNotFound();   // other store's contact
        $this->delete($this->adminUrl("customers/{$new->id}/contacts/{$contact->id}"))->assertRedirect();
        $this->assertSame(0, $new->contacts()->count());
    }

    public function test_access_follows_the_role(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->get($this->adminUrl('visits'))->assertForbidden();
        $this->get($this->adminUrl('customers'))->assertForbidden();

        $this->actingAs($this->staff('manager'));                  // visits view, customers view only
        $this->get($this->adminUrl('visits'))->assertOk();
        $this->get($this->adminUrl("customers/{$this->store->id}"))->assertOk()->assertDontSee('id="editBtn"', false);
        $this->put($this->adminUrl("customers/{$this->store->id}"), ['name' => 'X', 'phone' => '9811111111', 'radius_m' => 100])->assertForbidden();

        $this->actingAs($this->staff('sales_coordinator'));        // customers: full
        $this->get($this->adminUrl('customers'))->assertOk()->assertSee('id="newBtn"', false);
    }
}
