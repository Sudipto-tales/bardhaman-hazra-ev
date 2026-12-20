<?php

namespace Tests\Feature;

use App\Models\ExtendedWarranty;
use App\Models\Showroom;
use App\Models\WarrantyRegistration;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Step 16c-2: website OTP, warranty registration, extended warranty request and warranty lookup. */
class WarrantyOtpTest extends TestCase
{
    use RefreshDatabase;

    /** texts "sent" in this test, by mobile */
    private array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-21 11:00', 'Asia/Kolkata'));
        $this->withoutMiddleware(ThrottleRequests::class); // IP limits: SiteFormsTest; per-mobile OTP limits: below
        Storage::fake('local');
        $this->app->instance(SmsSender::class, new class($this->sms) implements SmsSender
        {
            public function __construct(private array &$box) {}

            public function send(string $mobile, string $message): void
            {
                $this->box[$mobile][] = $message;
            }
        });
        Showroom::create(['code' => 'hq', 'name' => 'Hazra Head Office', 'type' => 'showroom', 'city' => 'Bardhaman',
            'address' => 'Ghordourchati More', 'pin' => '713103', 'phone' => '+91 98290 16542']);
    }

    private function api(string $path, array $data)
    {
        return $this->postJson('http://'.config('app.web_domain')."/api/$path", $data);
    }

    /** Runs send + verify like the OTP widget and returns the code. */
    private function verified(string $mobile = '9829016542'): string
    {
        Carbon::setTestNow(now()->addSeconds(31)); // past the resend cool-down
        $this->api('otp/send', ['mobile' => $mobile])->assertOk()->assertExactJson([]);
        preg_match('/^(\d{6}) is your Hazra verification code/', end($this->sms[$mobile]), $m);
        $this->api('otp/verify', ['mobile' => $mobile, 'code' => $m[1]])->assertOk();

        return $m[1];
    }

    private function registration(array $over = []): array
    {
        return [
            'name' => 'Rahul Das', 'email' => 'Rahul@Example.com', 'mobile' => '+91 98290-16542', 'address' => '12 GT Road, Bardhaman',
            'pin' => '713101', 'model' => 'matic-s1', 'reg_no' => 'wb 02 ab 1234', 'vin' => 'mh1ab 2345cd', 'motor_no' => 'mt-778',
            'battery_type' => 'lithium', 'battery_serial' => 'bt1', 'charger_serial' => 'ch1', 'purchase_date' => '2026-12-21',
            'dealer' => 'hq', 'invoice' => UploadedFile::fake()->create('invoice.pdf', 300, 'application/pdf'), 'terms' => '1', 'page' => 'warranty-registration', ...$over,
        ];
    }

    public function test_otp_send_verify_and_limits(): void
    {
        $this->api('otp/send', ['mobile' => '12345'])->assertStatus(422)->assertJsonValidationErrors('mobile');
        $this->api('otp/send', ['mobile' => '+91 98290 16542'])->assertOk();
        $this->assertCount(1, $this->sms['9829016542']);
        $this->api('otp/send', ['mobile' => '9829016542'])->assertStatus(429); // 30 s cool-down

        preg_match('/^(\d{6})/', $this->sms['9829016542'][0], $m);
        $this->api('otp/verify', ['mobile' => '9829016542', 'code' => '000000'])->assertStatus(422)->assertJsonValidationErrors('code');
        $this->api('otp/verify', ['mobile' => '9829016542', 'code' => $m[1]])->assertOk();
        $this->api('otp/verify', ['mobile' => '9829016542', 'code' => $m[1]])->assertStatus(422); // used

        // 5 wrong tries lock the code
        Carbon::setTestNow(now()->addMinute());
        $this->api('otp/send', ['mobile' => '9829016542'])->assertOk();
        preg_match('/^(\d{6})/', end($this->sms['9829016542']), $m);
        foreach (range(1, 5) as $i) {
            $this->api('otp/verify', ['mobile' => '9829016542', 'code' => '111111'])->assertStatus(422);
        }
        $this->api('otp/verify', ['mobile' => '9829016542', 'code' => $m[1]])->assertStatus(422);

        // expired after 10 minutes
        Carbon::setTestNow(now()->addMinute());
        $this->api('otp/send', ['mobile' => '9829016542'])->assertOk();
        preg_match('/^(\d{6})/', end($this->sms['9829016542']), $m);
        Carbon::setTestNow(now()->addMinutes(11));
        $this->api('otp/verify', ['mobile' => '9829016542', 'code' => $m[1]])->assertStatus(422);

        // 5 sends an hour (3 so far)
        $this->api('otp/send', ['mobile' => '9829016542'])->assertOk();
        Carbon::setTestNow(now()->addSeconds(31));
        $this->api('otp/send', ['mobile' => '9829016542'])->assertOk();
        Carbon::setTestNow(now()->addSeconds(31));
        $this->api('otp/send', ['mobile' => '9829016542'])->assertStatus(429)->assertJsonPath('message', fn ($m) => str_contains($m, 'hour'));
        $this->assertCount(5, $this->sms['9829016542']);
    }

    public function test_registration_needs_otp_validates_and_stores(): void
    {
        $this->api('warranty/registrations', [])->assertStatus(422)->assertJsonValidationErrors(
            ['name', 'email', 'mobile', 'otp', 'address', 'pin', 'model', 'vin', 'motor_no', 'battery_type', 'purchase_date', 'dealer', 'invoice', 'terms']);
        $this->api('warranty/registrations', $this->registration([
            'vin' => 'IOQ123', 'reg_no' => 'XX', 'battery_type' => 'graphene', 'battery_serial' => '', 'purchase_date' => '2026-12-22',
            'dealer' => 'other', 'invoice' => UploadedFile::fake()->create('big.pdf', 600, 'application/pdf'), 'otp' => '123456',
        ]))->assertStatus(422)->assertJsonValidationErrors(['vin', 'reg_no', 'battery_voltage', 'battery_serial', 'purchase_date', 'dealer_other', 'invoice']);

        // not verified → otp error
        $this->api('warranty/registrations', $this->registration(['otp' => '123456']))->assertStatus(422)->assertJsonValidationErrors('otp');

        $code = $this->verified();
        $r = $this->api('warranty/registrations', $this->registration(['otp' => $code]))->assertOk()->assertJsonPath('status', 'pending');
        $this->assertMatchesRegularExpression('/^WR-261221-[A-Z0-9]{4}$/', $r->json('reference'));

        $w = WarrantyRegistration::sole();
        $this->assertSame(['9829016542', 'rahul@example.com', 'MH1AB2345CD', 'WB02AB1234', 'MT-778', true, 'hq', 'pending', null, 'warranty-registration'],
            [$w->phone, $w->email, $w->vin, $w->reg_no, $w->motor_no, $w->same_day, $w->showroom->code, $w->status, $w->battery_voltage, $w->page]);
        Storage::disk('local')->assertExists($w->invoice_path);

        // the verification is used up; a second registration of the same VIN is refused
        $this->api('warranty/registrations', $this->registration(['otp' => $code]))->assertStatus(422)->assertJsonValidationErrors('otp');
        $this->api('warranty/registrations', $this->registration(['otp' => $this->verified()]))->assertStatus(422)->assertJsonValidationErrors('vin');

        // other dealer, earlier purchase day, graphene → not same day
        $this->api('warranty/registrations', $this->registration(['otp' => $this->verified(), 'vin' => 'MH1AB2345CE', 'dealer' => 'other', 'dealer_other' => 'Das Motors',
            'battery_type' => 'graphene', 'battery_voltage' => '60V', 'purchase_date' => '2026-12-01', 'reg_no' => '']))->assertOk();
        $w = WarrantyRegistration::latest('id')->first();
        $this->assertSame([false, null, 'Das Motors', '60V', null], [$w->same_day, $w->showroom_id, $w->dealer_other, $w->battery_voltage, $w->reg_no]);
    }

    public function test_extended_request_reference_only_and_window(): void
    {
        $data = ['plan' => 'premium', 'name' => 'Rahul Das', 'email' => 'r@x.in', 'mobile' => '9829016542', 'model' => 'matic-s1',
            'vin' => 'MH1AB2345CD', 'motor_no' => 'MT1', 'controller_no' => 'CT1', 'terms' => 'on'];
        $this->api('warranty/extended', ['plan' => 'gold'])->assertStatus(422)->assertJsonValidationErrors(['plan', 'name', 'otp', 'vin', 'controller_no', 'terms']);
        $this->api('warranty/extended', [...$data, 'otp' => '123456'])->assertStatus(422)->assertJsonValidationErrors('otp');

        // no registration on record: accepted for staff to check
        $r = $this->api('warranty/extended', [...$data, 'otp' => $this->verified()])->assertOk();
        $this->assertSame(['reference'], array_keys($r->json()));
        $e = ExtendedWarranty::sole();
        $this->assertSame(['pending_payment', 2, '3500.00', null], [$e->status, $e->years, $e->price, $e->warranty_registration_id]);
        $this->api('warranty/extended', [...$data, 'otp' => $this->verified()])->assertStatus(422)->assertJsonValidationErrors('vin'); // already pending

        // registered more than 3 months ago → window closed
        $this->makeRegistration(['vin' => 'OLD123456', 'purchase_date' => '2026-09-20']);
        $this->api('warranty/extended', [...$data, 'vin' => 'OLD123456', 'otp' => $this->verified()])->assertStatus(422)->assertJsonValidationErrors('vin');
        $reg = $this->makeRegistration(['vin' => 'NEW123456', 'purchase_date' => '2026-09-21']);
        $this->api('warranty/extended', [...$data, 'vin' => 'NEW123456', 'plan' => 'basic', 'otp' => $this->verified()])->assertOk();
        $this->assertSame($reg->id, ExtendedWarranty::latest('id')->first()->warranty_registration_id);
    }

    private function makeRegistration(array $over = []): WarrantyRegistration
    {
        return WarrantyRegistration::create([
            'name' => 'Rahul Das', 'email' => 'r@x.in', 'phone' => '9829016542', 'address' => '12 GT Road', 'pin' => '713101', 'model' => 'matic-s1',
            'reg_no' => 'WB02AB1234', 'vin' => 'MH1AB2345CD', 'motor_no' => 'MT1', 'battery_type' => 'lithium', 'purchase_date' => '2026-01-10',
            'same_day' => true, 'showroom_id' => Showroom::value('id'), 'invoice_path' => 'x.pdf', 'status' => 'verified', ...$over,
        ]);
    }

    public function test_lookup_needs_otp_and_matching_mobile(): void
    {
        $this->makeRegistration();
        $q = ['by' => 'vin', 'id' => 'mh1ab2345cd', 'mobile' => '9829016542'];
        $this->api('warranty/lookup', ['by' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['by', 'id', 'mobile', 'otp']);
        $this->api('warranty/lookup', [...$q, 'otp' => '123456'])->assertStatus(422)->assertJsonValidationErrors('otp');

        $code = $this->verified();
        $r = $this->api('warranty/lookup', [...$q, 'otp' => $code])->assertOk();
        // lookups don't use up the verification
        $this->api('warranty/lookup', ['by' => 'reg', 'id' => 'WB 02 AB 1234', 'mobile' => '9829016542', 'otp' => $code])->assertOk()->assertJsonPath('vehicle.vin', 'MH1AB2345CD');

        // purchase 10 Jan 2026, same day: chassis/motor/controller 1 + 1 free yr, lithium 3 yr, charger/tyres 1 yr
        $this->assertSame([
            'status' => 'active',
            'vehicle' => ['model' => 'matic-s1', 'vin' => 'MH1AB2345CD', 'reg_no' => 'WB02AB1234', 'dealer' => 'Hazra Head Office'],
            'purchase_date' => '2026-01-10', 'warranty_start' => '2026-01-10', 'warranty_end' => '2028-01-09',
            'components' => [
                ['name' => 'Chassis', 'status' => 'active', 'ends' => '2028-01-09'], ['name' => 'Motor', 'status' => 'active', 'ends' => '2028-01-09'],
                ['name' => 'Controller', 'status' => 'active', 'ends' => '2028-01-09'], ['name' => 'Lithium battery', 'status' => 'active', 'ends' => '2029-01-09'],
                ['name' => 'Charger', 'status' => 'active', 'ends' => '2027-01-09'], ['name' => 'Tyres', 'status' => 'active', 'ends' => '2027-01-09'],
            ],
            'extended' => ['status' => 'none'], // window (3 months) passed
        ], $r->json());

        // wrong mobile or unknown VIN → 404 (the page shows "Record not found")
        $other = $this->verified('9000000001');
        $this->api('warranty/lookup', [...$q, 'mobile' => '9000000001', 'otp' => $other])->assertNotFound()->assertJsonPath('status', 'not_found');
        $this->api('warranty/lookup', [...$q, 'id' => 'ZZZ999999', 'otp' => $code])->assertNotFound();
    }

    public function test_coverage_states(): void
    {
        $look = fn (WarrantyRegistration $w) => $w->fresh()->coverage();

        $w = $this->makeRegistration(['status' => 'pending', 'purchase_date' => '2026-12-21']);
        $this->assertSame(['pending', null, 'pending'], [$look($w)['status'], $look($w)['warranty_end'], $look($w)['components'][0]['status']]);

        $w->update(['status' => 'verified']);
        $this->assertSame(['status' => 'eligible', 'window_ends' => '2027-03-21'], $look($w)['extended']);

        // active premium plan adds 2 years to chassis/motor/controller only
        $w->extendedWarranties()->create(['plan' => 'premium', 'years' => 2, 'price' => 3500, 'name' => 'R', 'email' => 'r@x.in', 'phone' => '9829016542',
            'model' => 'm', 'vin' => $w->vin, 'motor_no' => 'M', 'controller_no' => 'C', 'status' => 'active']);
        $c = collect($look($w)['components'])->pluck('ends', 'name');
        $this->assertSame(['2030-12-20', '2029-12-20', '2027-12-20'], [$c['Motor'], $c['Lithium battery'], $c['Tyres']]);
        $this->assertSame(['status' => 'active', 'plan' => 'Premium', 'ends' => '2030-12-20'], $look($w)['extended']);

        // not same day, graphene, long ago → expired, no free year
        $old = $this->makeRegistration(['vin' => 'OLD123456', 'same_day' => false, 'battery_type' => 'graphene', 'purchase_date' => '2024-06-01']);
        $this->assertSame('expired', $look($old)['status']);
        $this->assertSame(['Chassis', 'Motor', 'Controller', 'Graphene battery', 'Charger', 'Tyres'], array_column($look($old)['components'], 'name'));
        $this->assertSame('2025-05-31', $look($old)['warranty_end']);

        $old->update(['status' => 'rejected']);
        $this->assertSame(['status' => 'not_registered'], $look($old));
    }
}
