<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin account: php artisan tracker:create-admin (Step 7). Run shield:generate --all first so roles get permissions.
        $this->call(RoleSeeder::class);
        $this->call(ShowroomSeeder::class);

        $colors = ['#2563EB', '#DB2777', '#0E7490', '#4338CA', '#A21CAF']; // identity palette (design/02-foundations §4.2), never status colours
        foreach ($colors as $i => $color) {
            Employee::create([
                'name' => 'Employee '.($i + 1),
                'phone' => '900000000'.$i,
                'password' => 'password',
                'color' => $color,
            ]);
        }

        Customer::create(['name' => 'Demo Store', 'phone' => '9800000000', 'lat' => 22.5726, 'lng' => 88.3639, 'address' => 'Kolkata']);

        $cat = ProductCategory::create(['name' => 'General', 'slug' => 'general']);
        Product::create([
            'product_category_id' => $cat->id,
            'name' => 'Sample Product',
            'specs' => ['Weight' => '2 kg'],
        ]);
    }
}
