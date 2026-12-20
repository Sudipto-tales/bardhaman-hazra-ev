<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VisitApiTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Sanctum::actingAs(Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'x']));
        $category = ProductCategory::create(['name' => 'General', 'slug' => 'general']);
        $this->product = Product::create(['product_category_id' => $category->id, 'name' => 'Widget']);
    }

    private function payload(array $override = []): array
    {
        return array_replace_recursive([
            'uuid' => (string) Str::uuid(),
            'customer' => ['name' => 'Sharma Traders', 'phone' => '9811111111', 'address' => 'Park Street'],
            'store_remarks' => 'Busy corner shop',
            'outcome' => 'order',
            'contact' => ['name' => 'Ravi Sharma', 'phone' => '9822222222', 'designation' => 'owner'],
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 10, 'deal_amount' => 10000, 'paid_amount' => 4000],
                ['product_id' => $this->product->id, 'quantity' => 2, 'deal_amount' => 2400, 'paid_amount' => 400],
            ],
            'payment_mode' => 'online',
            'rating' => 4,
            'started_at' => now()->subMinutes(30)->getTimestampMs(),
            'start' => ['lat' => 22.5726, 'lng' => 88.3639, 'accuracy' => 10],
            'submitted_at' => now()->getTimestampMs(),
            'lat' => 22.5726, 'lng' => 88.3639, 'accuracy' => 8, 'is_mock' => false,
            'location_at' => now()->subMinute()->getTimestampMs(),
            'photos' => [['source' => 'camera', 'taken_at' => now()->getTimestampMs(), 'lat' => 22.5726, 'lng' => 88.3639]],
        ], $override);
    }

    private function send(array $payload, int $files = 1, int $kb = 0)
    {
        return $this->post('http://'.config('app.api_domain').'/visits', [
            'data' => json_encode($payload),
            'photo_files' => array_map(fn ($i) => UploadedFile::fake()->image("p$i.jpg")->size($kb ?: 100), range(1, $files)),
        ], ['Accept' => 'application/json']);
    }

    private function existingStore(array $override = []): array
    {
        $store = Customer::create(['name' => 'City Mart', 'phone' => '9833333333']);
        $payload = $this->payload(['customer_id' => $store->id] + $override);
        unset($payload['customer']);

        return [$store, $payload];
    }

    public function test_order_visit_creates_store_contact_deal_and_photo(): void
    {
        $payload = $this->payload();

        $this->send($payload)->assertCreated()->assertJsonStructure(['id']);

        $visit = Visit::sole();
        $this->assertSame('Sharma Traders', $visit->customer->name);
        $this->assertSame(1, $visit->customer->contacts()->count());
        $this->assertEquals(12400, (float) $visit->total_amount);
        $this->assertEquals(4400, (float) $visit->paid_amount);
        $this->assertCount(2, $visit->items);
        Storage::disk('public')->assertExists($visit->photos()->sole()->path);
        $this->assertNotNull($visit->customer->lat); // first visit sets the store location
    }

    public function test_retry_with_same_uuid_does_not_duplicate(): void
    {
        $payload = $this->payload();

        $id = $this->send($payload)->assertCreated()->json('id');
        $this->send($payload)->assertOk()->assertJsonPath('id', $id);

        $this->assertSame(1, Visit::count());
    }

    public function test_requires_a_camera_photo(): void
    {
        $this->send($this->payload(['photos' => [['source' => 'gallery']]]))
            ->assertUnprocessable()->assertJsonValidationErrors('photos');
    }

    public function test_paid_cannot_exceed_deal(): void
    {
        $this->send($this->payload(['items' => [['paid_amount' => 20000]]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.paid_amount');
    }

    public function test_visit_far_from_saved_store_is_flagged(): void
    {
        $store = Customer::create(['name' => 'City Mart', 'phone' => '9833333333', 'lat' => 22.60, 'lng' => 88.3639]);
        $payload = $this->payload(['customer_id' => $store->id]);
        unset($payload['customer']);

        $this->send($payload)->assertCreated();

        $this->assertGreaterThan(2500, Visit::sole()->distance_from_store_m);
        $this->assertTrue(Alert::where('type', 'visit_far_from_store')->exists());
    }

    public function test_outcome_rules(): void
    {
        $this->send($this->payload(['outcome' => 'not_interested']))
            ->assertUnprocessable()->assertJsonValidationErrors('not_interested_reason');

        $closed = $this->payload(['outcome' => 'closed']);
        unset($closed['contact'], $closed['items'], $closed['rating'], $closed['payment_mode']);
        $this->send($closed)->assertCreated();
    }

    public function test_future_time_marks_clock_suspect(): void
    {
        $this->send($this->payload([
            'started_at' => now()->addHour()->getTimestampMs(),
            'submitted_at' => now()->addHours(2)->getTimestampMs(),
        ]))->assertCreated();

        $this->assertTrue(Visit::sole()->clock_suspect);
    }

    public function test_inactive_store_and_product_still_accepted(): void
    {
        [$store, $payload] = $this->existingStore();
        $store->update(['is_active' => false]);
        $this->product->update(['is_active' => false]);

        $this->send($payload)->assertCreated();
    }

    public function test_visit_can_link_a_website_enquiry(): void
    {
        $this->send($this->payload(['enquiry_id' => 999]))->assertUnprocessable()->assertJsonValidationErrors('enquiry_id');

        $enquiry = Enquiry::create(['name' => 'Lead', 'phone' => '9000000009']);
        $this->send($this->payload(['enquiry_id' => $enquiry->id]))->assertCreated();
        $this->assertTrue(Visit::sole()->enquiry->is($enquiry));
        $this->assertSame(1, $enquiry->visits()->count());
    }

    public function test_contact_id_must_belong_to_the_store(): void
    {
        $other = Customer::create(['name' => 'Other', 'phone' => '9866666666']);
        $foreign = $other->contacts()->create(['name' => 'X', 'phone' => '9877777777']);

        [, $payload] = $this->existingStore(['contact_id' => $foreign->id]);
        unset($payload['contact']);
        $this->send($payload)->assertUnprocessable()->assertJsonValidationErrors('contact_id');

        // New store: contact_id rejected, contact required
        $new = $this->payload(['contact_id' => $foreign->id]);
        unset($new['contact']);
        $this->send($new)->assertUnprocessable()->assertJsonValidationErrors(['contact_id', 'contact']);
    }

    public function test_amount_bounds_and_follow_up_date_format(): void
    {
        $this->send($this->payload(['items' => [['deal_amount' => 1e11, 'paid_amount' => 0]]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.deal_amount');
        $this->send($this->payload(['items' => [['quantity' => 1e9]]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');
        $this->send($this->payload(['outcome' => 'follow_up', 'follow_up_on' => '05/12/2026']))
            ->assertUnprocessable()->assertJsonValidationErrors('follow_up_on');
    }

    public function test_oversized_photo_returns_413_not_422(): void
    {
        $this->send($this->payload(), kb: 1025)->assertStatus(413);
        $this->assertSame(0, Visit::count());
    }

    public function test_new_store_phone_matches_existing_store_after_normalizing(): void
    {
        Customer::create(['name' => 'Sharma Traders', 'phone' => '9811111111']);

        $this->send($this->payload(['customer' => ['phone' => '919811111111']]))->assertCreated(); // +91 prefix

        $this->assertSame(1, Customer::count());
    }

    public function test_visit_alerts_dedupe_per_visit_not_per_hour(): void
    {
        [, $payload] = $this->existingStore(['is_mock' => true]);
        $this->send($payload)->assertCreated();
        $this->send($payload)->assertOk();                                       // retry: no new alert
        $this->send(['uuid' => (string) Str::uuid()] + $payload)->assertCreated(); // 2nd visit, same hour

        $this->assertEquals(
            Visit::orderBy('id')->pluck('id')->map(fn ($id) => "visit:$id")->all(),
            Alert::where('type', 'mock_location')->orderBy('id')->get()->pluck('data.key')->all(),
        );
    }

    // uuid race (UniqueConstraintViolationException → 200 existing) needs two DB connections; checked manually, not in SQLite tests.

    public function test_store_sync_returns_changes_since_last_sync(): void
    {
        $api = 'http://'.config('app.api_domain');
        $store = Customer::create(['name' => 'City Mart', 'phone' => '9833333333']);

        $first = $this->getJson("$api/customers/sync")->assertOk();
        $this->assertCount(1, $first->json('customers'));

        $this->travel(5)->minutes();
        $store->contacts()->create(['name' => 'Asha', 'phone' => '9844444444']); // touches the store
        Customer::create(['name' => 'Old Shop', 'phone' => '9855555555', 'is_active' => false])
            ->forceFill(['updated_at' => now()->subDay()])->saveQuietly();

        $this->travel(5)->minutes();
        $changes = $this->getJson("$api/customers/sync?since=".now()->subMinutes(7)->getTimestampMs())->assertOk();

        $this->assertSame(['City Mart'], collect($changes->json('customers'))->pluck('name')->all());
        $this->assertSame('Asha', $changes->json('customers.0.contacts.0.name'));
    }
}
