<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Showroom;
use App\Models\TestRide;
use Database\Seeders\ShowroomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Step 16c-1: GET /api/showrooms, GET /api/showrooms/{id}/slots, POST /api/test-rides (web domain). */
class ShowroomTestRideTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Monday 21 Dec 2026, 09:30 IST. Form rate limit is covered in SiteFormsTest.
        Carbon::setTestNow(Carbon::parse('2026-12-21 09:30', 'Asia/Kolkata'));
        $this->withoutMiddleware(ThrottleRequests::class);

        $week = array_fill_keys(['1', '2', '3', '4', '5', '6'], ['10:00', '14:00']); // closed Sunday
        $this->room('hq', 'showroom', '713103', 23.2324, 87.8615, ['schedule' => $week, 'hours' => 'Mon–Sat 10:00–14:00']);
        $this->room('bwn', 'service', '713101', 23.25, 87.86);
        $this->room('dgp', 'showroom', '713201', 23.52, 87.31);       // standard slots (no schedule)
        $this->room('kol', 'showroom', '700001', 22.57, 88.36);
        $this->room('del', 'showroom', '110001', 28.63, 77.21);
        $this->room('off', 'showroom', '713104', 23.2, 87.8, ['is_active' => false]);
    }

    private function room(string $code, string $type, string $pin, float $lat, float $lng, array $extra = []): Showroom
    {
        return Showroom::create([
            'code' => $code, 'name' => "Hazra $code", 'type' => $type, 'city' => 'X', 'address' => "Road, $pin",
            'pin' => $pin, 'phone' => '+91 98290 16542', 'lat' => $lat, 'lng' => $lng, ...$extra,
        ]);
    }

    private function url(string $path): string
    {
        return 'http://'.config('app.web_domain')."/api/$path";
    }

    private function book(array $over = [])
    {
        return $this->postJson($this->url('test-rides'), [
            'showroom_id' => 'hq', 'model_id' => 'matic-s1', 'date' => '2026-12-22', 'time' => '11:00',
            'name' => 'Rahul Das', 'mobile' => '+91 98290-16542', 'email' => 'Rahul@Example.com', 'city' => 'Bardhaman',
            'pin' => '713101', 'contact_via' => 'whatsapp', 'message' => 'Evening call please', 'consent' => true,
            'search_pin' => '713101', ...$over,
        ]);
    }

    public function test_showrooms_by_pin_rank_by_postal_hierarchy(): void
    {
        $r = $this->getJson($this->url('showrooms?pin=713105'))->assertOk();
        // district (713) first by name, then zone (7xx): kol; inactive + other zones left out
        $this->assertSame(['bwn', 'dgp', 'hq', 'kol'], array_column($r->json(), 'id'));
        $this->assertSame(['Same postal district', 'Same postal district', 'Same postal district', 'Same postal zone'], array_column($r->json(), 'near'));
        $this->assertSame(['id', 'name', 'type', 'city', 'state', 'address', 'pin', 'phone', 'lat', 'lng', 'hours', 'schedule', 'maps', 'distance_km', 'near'], array_keys($r->json(0)));

        // test rides: showrooms only
        $this->assertSame(['dgp', 'hq', 'kol'], array_column($this->getJson($this->url('showrooms?pin=713105&type=showroom'))->json(), 'id'));

        $this->getJson($this->url('showrooms'))->assertStatus(422)->assertJsonValidationErrors('pin');
        $this->getJson($this->url('showrooms?pin=012345'))->assertStatus(422);
        $this->getJson($this->url('showrooms?pin=713105&type=dealer'))->assertStatus(422);
    }

    public function test_showrooms_by_location_sort_by_distance(): void
    {
        $r = $this->getJson($this->url('showrooms?lat=23.24&lng=87.86&type=showroom'))->assertOk();
        $this->assertSame(['hq', 'dgp', 'kol', 'del'], array_column($r->json(), 'id'));
        $this->assertEqualsWithDelta(0.9, $r->json('0.distance_km'), 0.2);
        $this->assertNull($r->json('0.near'));
        $this->getJson($this->url('showrooms?lat=23.24'))->assertStatus(422)->assertJsonValidationErrors('lng');
    }

    public function test_slots_follow_schedule_window_and_bookings(): void
    {
        $times = fn ($r) => collect($r->json('slots'))->mapWithKeys(fn ($s) => [$s['time'] => $s['available']])->all();

        // today 09:30: published hours 10–14, slots from two hours ahead (10:00 too soon)
        $this->assertSame(['10:00' => false, '11:00' => true, '12:00' => true, '13:00' => true],
            $times($this->getJson($this->url('showrooms/hq/slots?date=2026-12-21'))->assertOk()));
        // no schedule → standard 10–18
        $this->assertCount(8, $this->getJson($this->url('showrooms/dgp/slots?date=2026-12-27'))->json('slots'));
        // closed Sunday, past, beyond 14 days, service centre → no slots
        foreach (['hq?date=2026-12-27', 'hq?date=2026-12-20', 'hq?date=2027-01-04', 'bwn?date=2026-12-22'] as $q) {
            $this->assertSame([], $this->getJson($this->url('showrooms/'.str_replace('?', '/slots?', $q)))->assertOk()->json('slots'), $q);
        }
        $this->assertNotEmpty($this->getJson($this->url('showrooms/hq/slots?date=2027-01-02'))->json('slots')); // Sat, day 12 (day 13 = Sunday, closed)
        $this->getJson($this->url('showrooms/hq/slots?date=22-12-2026'))->assertStatus(422);
        $this->getJson($this->url('showrooms/off/slots?date=2026-12-22'))->assertNotFound();
        $this->getJson($this->url('showrooms/nope/slots?date=2026-12-22'))->assertNotFound();

        $this->book()->assertOk();
        $this->assertFalse($times($this->getJson($this->url('showrooms/hq/slots?date=2026-12-22')))['11:00']);
    }

    public function test_test_ride_validates_books_and_blocks_taken_slot(): void
    {
        $this->postJson($this->url('test-rides'), [])->assertStatus(422)->assertJsonValidationErrors(
            ['showroom_id', 'model_id', 'date', 'time', 'name', 'mobile', 'email', 'city', 'pin', 'contact_via', 'consent']);
        $this->book(['showroom_id' => 'bwn'])->assertStatus(422)->assertJsonValidationErrors('showroom_id'); // service only
        $this->book(['showroom_id' => 'off'])->assertStatus(422)->assertJsonValidationErrors('showroom_id');
        $this->book(['contact_via' => 'sms', 'time' => '11:30', 'search_pin' => '1'])->assertStatus(422)
            ->assertJsonValidationErrors(['contact_via', 'time', 'search_pin']);
        $this->book(['date' => '2026-12-27'])->assertStatus(422)->assertJsonValidationErrors('time');  // closed day
        $this->book(['time' => '15:00'])->assertStatus(422)->assertJsonValidationErrors('time');       // after hours

        $product = Product::create(['product_category_id' => ProductCategory::create(['name' => 'Scooters', 'slug' => 'scooters'])->id, 'name' => 'Matic S1']);
        $r = $this->book(['page' => 'test-ride'])->assertOk()->assertJsonPath('status', 'requested');
        $this->assertMatchesRegularExpression('/^TR-261221-[A-Z0-9]{4}$/', $r->json('reference'));

        $ride = TestRide::sole();
        $this->assertSame([$r->json('reference'), 'hq', 'matic-s1', $product->id, '2026-12-22', '11:00', '9829016542', 'rahul@example.com', 'whatsapp', 'test-ride'],
            [$ride->reference, $ride->showroom->code, $ride->model, $ride->product_id, $ride->ride_date->format('Y-m-d'), $ride->ride_time, $ride->phone, $ride->email, $ride->contact_via, $ride->page]);
        $this->assertNotNull($ride->ip);

        // same slot again → 409 (page sends the visitor back to pick another time); cancelled frees it
        $this->book(['mobile' => '9000000001'])->assertStatus(409)->assertJsonStructure(['message']);
        $ride->update(['status' => 'cancelled']);
        $this->book(['mobile' => '9000000001'])->assertOk();
        // too soon today
        $this->book(['date' => '2026-12-21', 'time' => '10:00'])->assertStatus(409);
    }

    public function test_seeder_loads_design_showrooms_and_is_rerunnable(): void
    {
        Showroom::query()->delete();
        $this->seed(ShowroomSeeder::class);
        $this->seed(ShowroomSeeder::class);
        $this->assertSame(17, Showroom::count());
        $ghz = Showroom::where('code', 'ghz')->sole();
        $this->assertSame(['11:00', '18:00'], $ghz->schedule['0']);
        $this->assertSame('https://maps.app.goo.gl/c5sXVm5k3UXsruF26', Showroom::where('code', 'hq')->value('maps_url'));
    }
}
