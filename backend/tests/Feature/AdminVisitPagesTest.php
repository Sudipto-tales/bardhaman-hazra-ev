<?php

namespace Tests\Feature;

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\VisitsRelationManager;
use App\Filament\Resources\Visits\Pages\ListVisits;
use App\Filament\Resources\Visits\Pages\ViewVisit;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\Visit;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Smoke tests for the Step 8 admin pages (render + filters); looks are checked by hand. */
class AdminVisitPagesTest extends TestCase
{
    use RefreshDatabase;

    private Customer $store;

    private Visit $clean;

    private Visit $flagged;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = User::create(['name' => 'Admin', 'email' => 'a@test.local', 'password' => 'password-123456']);
        $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
        $this->actingAs($admin);

        $employee = Employee::create(['name' => 'Ravi', 'phone' => '9000000001', 'password' => 'x']);
        $this->store = Customer::create(['name' => 'Sharma Traders', 'phone' => '9811111111', 'lat' => 22.57, 'lng' => 88.36]);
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
        $this->flagged = $visit(['distance_from_store_m' => 2500]); // far from store (> 100 m)
    }

    public function test_visits_list_and_flagged_filter(): void
    {
        Livewire::test(ListVisits::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$this->clean, $this->flagged])
            ->filterTable('flagged')
            ->assertCanSeeTableRecords([$this->flagged])
            ->assertCanNotSeeTableRecords([$this->clean]);

        $this->assertSame(['far'], $this->flagged->flags());
        $this->assertSame([], $this->clean->flags());
    }

    public function test_visit_view_page_renders(): void
    {
        Livewire::test(ViewVisit::class, ['record' => $this->clean->getRouteKey()])
            ->assertOk()
            ->assertSee('Sharma Traders')
            ->assertSee('Widget')
            ->assertSee('₹600.00'); // pending
    }

    public function test_customer_pages_render(): void
    {
        Livewire::test(ListCustomers::class)->assertOk()->assertCanSeeTableRecords([$this->store]);
        Livewire::test(ViewCustomer::class, ['record' => $this->store->getRouteKey()])->assertOk();
        Livewire::test(VisitsRelationManager::class, ['ownerRecord' => $this->store, 'pageClass' => ViewCustomer::class])
            ->assertOk()->assertCanSeeTableRecords([$this->clean, $this->flagged]);
    }
}
