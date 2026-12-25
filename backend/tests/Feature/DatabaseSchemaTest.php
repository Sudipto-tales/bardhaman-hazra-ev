<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StoreReview;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function employee(string $phone = '9000000000'): Employee
    {
        return Employee::create(['name' => 'E', 'phone' => $phone, 'password' => 'password']);
    }

    private function locationRow(Employee $e, string $recordedAt, $receivedAt = null): array
    {
        return [
            'employee_id' => $e->id, 'lat' => 22.57, 'lng' => 88.36, 'accuracy' => 5,
            'recorded_at' => $recordedAt, 'received_at' => $receivedAt ?? now(),
        ];
    }

    public function test_seeder_creates_demo_data(): void
    {
        $this->seed();

        $this->assertSame(5, Employee::count());
        $this->assertSame(1, Customer::count());
        $this->assertSame(17, Product::count()); // Dynamo scooter catalogue (ProductSeeder)
        $this->assertSame('Up to 180 km', Product::where('slug', 'storm')->firstOrFail()->specs['Range']);
    }

    public function test_duplicate_location_insert_is_ignored(): void
    {
        $e = $this->employee();
        $row = $this->locationRow($e, '2026-01-01 10:00:00');

        Location::insertOrIgnore([$row]);
        Location::insertOrIgnore([$row]);

        $this->assertSame(1, Location::count());
    }

    public function test_old_locations_are_prunable(): void
    {
        $e = $this->employee();
        Location::insert([
            $this->locationRow($e, '2026-01-01 10:00:00', now()->subDays(91)),
            $this->locationRow($e, '2026-01-02 10:00:00', now()->subDays(1)),
        ]);

        $this->artisan('model:prune', ['--model' => [Location::class]])->assertSuccessful();

        $this->assertSame(1, Location::count());
    }

    public function test_phones_are_normalized_to_last_ten_digits(): void
    {
        $e = $this->employee('+91 98300-12345');
        $c = Customer::create(['name' => 'S', 'phone' => '091-98300 54321']);
        $contact = $c->contacts()->create(['name' => 'C', 'phone' => '+91 (98300) 11111']);

        $this->assertSame('9830012345', $e->phone);
        $this->assertSame('9830054321', $c->phone);
        $this->assertSame('9830011111', $contact->phone);
    }

    public function test_employee_password_is_hashed_and_hidden(): void
    {
        $e = $this->employee();

        $this->assertNotSame('password', $e->getRawOriginal('password'));
        $this->assertArrayNotHasKey('password', $e->toArray());
    }

    public function test_customer_coordinates_are_json_numbers(): void
    {
        $c = Customer::create(['name' => 'S', 'phone' => '9800000000', 'lat' => 22.5726, 'lng' => 88.3639]);

        $this->assertIsFloat($c->fresh()->lat);
        $this->assertIsFloat($c->fresh()->lng);
    }

    public function test_contact_change_touches_customer(): void
    {
        $c = Customer::create(['name' => 'S', 'phone' => '9800000000']);
        $c->timestamps = false;
        $c->forceFill(['updated_at' => now()->subDay()])->save();

        $c->contacts()->create(['name' => 'C', 'phone' => '9811111111']);

        $this->assertTrue($c->fresh()->updated_at->gt(now()->subMinute()));
    }

    public function test_visit_relations_work(): void
    {
        $e = $this->employee();
        $c = Customer::create(['name' => 'S', 'phone' => '9800000000']);
        $contact = $c->contacts()->create(['name' => 'C', 'phone' => '9811111111']);
        $p = Product::create([
            'product_category_id' => ProductCategory::create(['name' => 'G', 'slug' => 'g'])->id,
            'name' => 'P',
        ]);

        $v = Visit::create([
            'uuid' => (string) Str::uuid(), 'employee_id' => $e->id, 'customer_id' => $c->id,
            'contact_id' => $contact->id, 'outcome' => 'order',
            'started_at' => now(), 'submitted_at' => now(), 'lat' => 22.57, 'lng' => 88.36,
            'review_token' => 'tok123',
        ]);
        $v->items()->create(['product_id' => $p->id, 'product_name' => 'P', 'deal_amount' => 100]);
        $v->photos()->create(['path' => 'x.jpg', 'source' => 'camera']);
        StoreReview::create(['review_token' => 'tok123', 'rating' => 5]);

        $v = $v->fresh();
        $this->assertTrue($v->employee->is($e));
        $this->assertTrue($v->contact->is($contact));
        $this->assertSame('100.00', $v->items->first()->deal_amount);
        $this->assertSame('P', $v->items->first()->product->name);
        $this->assertCount(1, $v->photos);
        $this->assertSame(5, $v->review->rating);
        $this->assertTrue($v->review->visit->is($v));
        $this->assertCount(1, $e->visits);
    }
}
