<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\TestRideRequest;
use App\Models\Product;
use App\Models\Showroom;
use App\Models\TestRide;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Website showroom locator, test-ride slots and bookings (Step 16c). Contract: html/website/API-INTEGRATION.md.
 * Ranking mirrors public/scripts/locator.js: with a location → by km; with a PIN only → postal hierarchy
 * (same district / region / zone), since a PIN alone gives no coordinates.
 */
class ShowroomController extends Controller
{
    private const NEAR = [3 => 'Same postal district', 2 => 'Same postal region', 1 => 'Same postal zone'];

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pin' => ['nullable', 'regex:/^[1-9]\d{5}$/', 'required_without:lat'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'type' => ['nullable', 'in:showroom,service'],
        ]);
        $pin = $data['pin'] ?? '';
        $geo = isset($data['lat'], $data['lng']) ? [(float) $data['lat'], (float) $data['lng']] : null;

        // every showroom also services scooters → type=service lists all
        $list = Showroom::active()->when(($data['type'] ?? null) === 'showroom', fn ($q) => $q->where('type', 'showroom'))
            ->orderBy('sort_order')->get()
            ->map(fn (Showroom $s) => [
                ...$s->toSite(),
                'score' => $pin ? self::pinMatch($pin, $s->pin) : 0,
                'distance_km' => $geo && $s->lat !== null ? round(self::km($geo, [$s->lat, $s->lng]), 1) : null,
            ]);

        $list = $geo
            ? $list->filter(fn ($s) => $s['distance_km'] !== null)->sortBy('distance_km')
            : $list->filter(fn ($s) => $s['score'] > 0)->sortBy([['score', 'desc'], ['name', 'asc']]);

        return response()->json($list->take(20)->values()->map(fn ($s) => [
            ...collect($s)->except('score')->all(),
            'near' => $s['distance_km'] === null ? self::NEAR[$s['score']] : null,
        ]));
    }

    public function slots(Request $request, string $code): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $showroom = Showroom::active()->where('code', $code)->firstOrFail();

        return response()->json(['slots' => $showroom->slots($data['date'])]);
    }

    public function book(TestRideRequest $request): JsonResponse
    {
        $data = $request->validated();

        return DB::transaction(function () use ($data, $request) {
            // lock the showroom row so two bookings for the last place in a slot can't both pass
            $showroom = Showroom::where('code', $data['showroom_id'])->lockForUpdate()->firstOrFail();
            $slot = collect($showroom->slots($data['date']))->firstWhere('time', $data['time']);
            if (! $slot) {
                return response()->json([
                    'message' => 'Please choose an available date and time.',
                    'errors' => ['time' => ['Please choose an available date and time.']],
                ], 422);
            }
            if (! $slot['available']) {
                return response()->json(['message' => 'That time slot was just taken — please pick another time.'], 409);
            }

            $ride = TestRide::create([
                'showroom_id' => $showroom->id,
                'model' => $data['model_id'],
                'product_id' => Product::where('slug', $data['model_id'])->value('id'),
                'ride_date' => $data['date'],
                'ride_time' => $data['time'],
                'name' => $data['name'],
                'phone' => $data['mobile'],
                'email' => strtolower($data['email']),
                'city' => $data['city'],
                'pin' => $data['pin'],
                'contact_via' => $data['contact_via'],
                'message' => $data['message'] ?? null,
                'search_pin' => $data['search_pin'] ?? null,
                'status' => 'requested',
                ...$request->meta(),
            ]);

            return response()->json(['reference' => $ride->reference, 'status' => $ride->status]);
        });
    }

    /** 3 = same first 3 PIN digits (district), 2 = region, 1 = zone, 0 = none. */
    private static function pinMatch(string $a, ?string $b): int
    {
        $b = (string) $b;

        return match (true) {
            strncmp($a, $b, 3) === 0 && $b !== '' => 3,
            strncmp($a, $b, 2) === 0 && $b !== '' => 2,
            $b !== '' && $a[0] === $b[0] => 1,
            default => 0,
        };
    }

    private static function km(array $a, array $b): float
    {
        [$lat1, $lng1, $lat2, $lng2] = array_map('deg2rad', [$a[0], $a[1], $b[0], $b[1]]);
        $h = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lng2 - $lng1) / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($h)));
    }
}
