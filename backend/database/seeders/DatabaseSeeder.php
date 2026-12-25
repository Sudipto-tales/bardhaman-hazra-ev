<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin account: php artisan tracker:create-admin (Step 7). RoleSeeder creates the permissions and role grants.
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

        $this->call(ProductSeeder::class); // Dynamo scooter catalogue (replaces the old sample product)
        $this->call(BlogSeeder::class);    // public blog content (Step 19.3)
        $this->call(NewsSeeder::class);    // public newsroom content (Step 19.4)
        $this->call(JobOpeningSeeder::class); // public career openings (Step 19.5)
    }
}
