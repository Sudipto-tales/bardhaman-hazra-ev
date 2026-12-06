<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Stop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GeocodeStops extends Command
{
    protected $signature = 'tracker:geocode {--limit=50}';

    protected $description = 'Fill stop addresses (customer name or reverse geocode) and empty store addresses';

    public function handle(): void
    {
        $budget = (int) $this->option('limit'); // max Nominatim calls per run

        // 1. Stops
        $stops = Stop::whereNull('address')->with('customer')->orderBy('start_at')->limit($budget)->get();

        foreach ($stops as $stop) {
            if ($stop->customer) {
                $stop->update(['address' => Str::limit(
                    trim($stop->customer->name.', '.$stop->customer->address, ', '), 250, '')]);

                continue;
            }

            if ($budget-- <= 0) {
                return; // out of budget → rest next run
            }
            $json = $this->reverse($stop->lat, $stop->lng);
            if ($json === null) {
                return; // failed → retry next run
            }
            $stop->update(['address' => Str::limit($json['display_name'] ?? 'Unknown location', 250, '')]);
        }

        // 2. Stores created offline without an address (phone couldn't look it up)
        $customers = Customer::whereNull('address')->whereNotNull('lat')->limit(max($budget, 0))->get();

        foreach ($customers as $customer) {
            $json = $this->reverse($customer->lat, $customer->lng);
            if ($json === null) {
                return;
            }
            $parts = $json['address'] ?? [];
            $customer->update([
                'address' => Str::limit($json['display_name'] ?? '', 250, ''),   // '' = looked up, nothing found
                'city' => $customer->city ?? ($parts['city'] ?? $parts['town'] ?? $parts['village'] ?? null),
                'pincode' => $customer->pincode ?? ($parts['postcode'] ?? null),
            ]);
        }
    }

    /** Nominatim reverse geocode; null on failure. Sleeps 1 s (usage policy: max 1 request/second). */
    private function reverse($lat, $lng): ?array
    {
        $response = Http::timeout(10)
            ->withHeaders(['User-Agent' => config('app.name').' ('.config('mail.from.address').')'])
            ->get('https://nominatim.openstreetmap.org/reverse', [
                'lat' => $lat,
                'lon' => $lng,
                'format' => 'jsonv2',
                'zoom' => 18,
                'addressdetails' => 1,
                'accept-language' => 'en',
            ]);

        sleep(1);

        if ($response->failed()) {
            $this->warn("Nominatim HTTP {$response->status()}, retry next run");

            return null;
        }

        return $response->json() ?? [];
    }
}
