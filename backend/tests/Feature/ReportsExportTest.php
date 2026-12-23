<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailySummary;
use App\Models\Employee;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Visit;
use App\Reports\Export;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 15: Excel helper + download route, Sales by product page, Visits export. */
class ReportsExportTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private Employee $rahul;

    private ?Customer $store = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-10 12:00', 'Asia/Kolkata'));
        $this->rahul = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x']);
    }

    /** Reads a downloaded .xlsx back: list of rows (first = headings). */
    private function sheet(string $bytes): array
    {
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, $bytes);
        $reader = new Reader;
        $reader->open($file);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            break;
        }
        $reader->close();
        unlink($file);

        return $rows;
    }

    private function body(StreamedResponse $response): string
    {
        ob_start();
        $response->sendContent();

        return ob_get_clean();
    }

    private function visit(array $attrs, array $items): Visit
    {
        $store = $this->store ??= Customer::create(['name' => 'Sharma Traders', 'phone' => '9811111111', 'city' => 'Pune', 'lat' => 22.57, 'lng' => 88.36]);
        $v = Visit::create($attrs + [
            'uuid' => (string) Str::uuid(), 'employee_id' => $this->rahul->id, 'customer_id' => $store->id,
            'outcome' => 'order', 'total_amount' => 0, 'paid_amount' => 0, 'payment_mode' => 'cash',
            'started_at' => now()->subMinutes(30), 'submitted_at' => now(), 'lat' => 22.57, 'lng' => 88.36, 'distance_from_store_m' => 10,
        ]);
        foreach ($items as $i) {
            $v->items()->create($i);
        }

        return $v;
    }

    public function test_xlsx_is_a_real_spreadsheet(): void
    {
        $response = Export::xlsx('t.xlsx', ['Name', 'Km'], (function () {
            yield ['Rahul', 12.5];
            yield ['Priya', 3];
        })());

        $this->assertStringContainsString('attachment; filename=t.xlsx', $response->headers->get('Content-Disposition'));
        $this->assertSame([['Name', 'Km'], ['Rahul', 12.5], ['Priya', 3]], $this->sheet($this->body($response)));
    }

    public function test_distance_download_carries_the_page_filters(): void
    {
        $asha = Employee::create(['name' => 'Asha', 'phone' => '9000000002', 'password' => 'x']);
        DailySummary::create(['employee_id' => $this->rahul->id, 'date' => '2026-12-08', 'distance_m' => 12500, 'moving_sec' => 5400]);
        DailySummary::create(['employee_id' => $asha->id, 'date' => '2026-12-09', 'distance_m' => 3000]);
        DailySummary::create(['employee_id' => $this->rahul->id, 'date' => '2026-11-01', 'distance_m' => 99000]);   // outside range
        $url = $this->adminUrl('export/distance?from=2026-12-01&to=2026-12-10&employee='.$this->rahul->id);

        $this->get($url)->assertRedirect();                                                // not logged in → login
        $this->actingAs($this->staff('website_editor'))->get($url)->assertForbidden();      // no Distance & time permission

        $this->actingAs($this->staff('manager'));
        $res = $this->get($url)->assertOk();
        $this->assertStringContainsString('attachment; filename=distance-2026-12-01-to-2026-12-10.xlsx', $res->headers->get('Content-Disposition'));
        $rows = $this->sheet($res->streamedContent());
        $this->assertCount(2, $rows);                       // heading + Rahul's Dec 8 only
        $this->assertSame(['2026-12-08', 'Rahul', 12.5, 1.5], array_slice($rows[1], 0, 4));
    }

    public function test_attendance_and_unknown_downloads(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $res = $this->get($this->adminUrl('export/attendance?month=2026-12'))->assertOk();
        $rows = $this->sheet($res->streamedContent());
        $this->assertSame(['Employee', 'Phone', 1], array_slice($rows[0], 0, 3));
        $this->assertSame('Rahul', $rows[1][0]);
        $this->get($this->adminUrl('export/attendance?month=2026-13'))->assertNotFound();
        $this->get($this->adminUrl('export/nope'))->assertNotFound();
    }

    public function test_sales_by_product_page_and_download(): void
    {
        $cat = ProductCategory::create(['name' => 'Scooters', 'slug' => 'scooters']);
        $p = Product::create(['product_category_id' => $cat->id, 'name' => 'Volt S1', 'sku' => 'VS-1']);
        $this->visit(['total_amount' => 150000, 'paid_amount' => 50000], [
            ['product_id' => $p->id, 'product_name' => 'Volt S1', 'quantity' => 2, 'deal_amount' => 150000, 'paid_amount' => 50000],
        ]);
        $this->visit([], [['product_id' => $p->id, 'product_name' => 'Volt S1', 'quantity' => 1, 'deal_amount' => 70000, 'paid_amount' => 70000]]);
        $this->visit(['outcome' => 'follow_up'], [['product_name' => 'Helmet', 'quantity' => 5]]);   // interest, not sold
        $this->visit(['started_at' => now()->subMonths(2), 'submitted_at' => now()->subMonths(2)],
            [['product_name' => 'Old Model', 'quantity' => 1, 'deal_amount' => 10000]]);             // outside this month

        $this->actingAs($this->staff('sales_coordinator'));
        $this->get($this->adminUrl('reports/products'))->assertOk()
            ->assertSee('Volt S1')->assertSee('VS-1')->assertSee('Scooters')
            ->assertSee('₹2,20,000')->assertSee('₹1,00,000')      // deal total, pending
            ->assertDontSee('Helmet')->assertDontSee('Old Model');
        $this->get($this->adminUrl('reports/products?outcome=follow_up'))->assertSee('Helmet')->assertDontSee('VS-1</div>', false);
        $this->get($this->adminUrl('reports/products?period=all'))->assertSee('Old Model');

        $rows = $this->sheet($this->get($this->adminUrl('export/products'))->assertOk()->streamedContent());
        $this->assertSame([['Product', 'SKU', 'Category', 'Visits', 'Quantity', 'Deal (₹)', 'Paid (₹)', 'Pending (₹)'],
            ['Volt S1', 'VS-1', 'Scooters', 2, 3, 220000, 120000, 100000]], $rows);

        $this->actingAs($this->staff('hr'));
        $this->get($this->adminUrl('reports/products'))->assertForbidden();
        $this->get($this->adminUrl('export/products'))->assertForbidden();
    }

    public function test_visits_download_uses_the_visits_page_filters(): void
    {
        $this->visit(['total_amount' => 1000, 'paid_amount' => 400], [['product_name' => 'Widget', 'quantity' => 2, 'deal_amount' => 1000]]);
        $this->visit(['outcome' => 'not_interested', 'distance_from_store_m' => 5000], []);

        $this->actingAs($this->staff('manager'));
        $this->get($this->adminUrl('visits'))->assertSee(route('admin.export', ['report' => 'visits']), false);

        $rows = $this->sheet($this->get($this->adminUrl('export/visits?outcome=order'))->assertOk()->streamedContent());
        $this->assertCount(2, $rows);
        $this->assertSame(['Rahul', 'Sharma Traders', '9811111111', 'Pune', 'Order / deal', 'Widget × 2', 1000, 400, 600],
            array_slice($rows[1], 2, 9));

        $all = $this->sheet($this->get($this->adminUrl('export/visits'))->streamedContent());
        $this->assertCount(3, $all);
        $this->assertStringContainsString('Far', collect($all)->firstWhere(6, 'Not interested')[15]);
    }
}
