<?php

namespace Database\Seeders;

use App\Models\Showroom;
use Illuminate\Database\Seeder;

/**
 * Showroom list from the website design (html/website/scripts/data.js HZ.SHOWROOMS, prototype dealer list —
 * confirm before launch). Re-runnable: updates by code.
 */
class ShowroomSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(database_path('seeders/data/showrooms.json')), true);
        foreach ($rows as $i => $s) {
            Showroom::updateOrCreate(['code' => $s['id']], [
                'name' => $s['name'],
                'type' => $s['type'],
                'city' => $s['city'],
                'state' => $s['state'] ?? null,
                'address' => $s['address'],
                'pin' => $s['pin'],
                'phone' => $s['phone'],
                'lat' => $s['lat'] ?? null,
                'lng' => $s['lng'] ?? null,
                'hours' => $s['hours'] ?? null,
                'schedule' => $s['schedule'] ?? null,
                'maps_url' => $s['maps'] ?? null,
                'sort_order' => $i,
            ]);
        }
    }
}
