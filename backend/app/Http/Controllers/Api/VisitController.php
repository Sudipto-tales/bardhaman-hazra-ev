<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Visit;
use App\Tracking\DayAnalyzer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class VisitController extends Controller
{
    public function store(Request $request)
    {
        $payload = json_decode((string) $request->input('data'), true);
        abort_unless(is_array($payload), 422, 'Field "data" must be a JSON object.');

        $employee = $request->user();

        // Retry of an already saved report → same answer, nothing duplicated
        if ($existing = Visit::where('uuid', $payload['uuid'] ?? '')->where('employee_id', $employee->id)->first()) {
            return response()->json($this->result($existing));
        }

        $opt = config('visits');
        $files = $request->file('photo_files', []);

        // Too large → 413, not 422: the app re-compresses and retries (employee can't fix it).
        // Body over post_max_size never gets here: Laravel's ValidatePostSize middleware already answers 413.
        foreach ($files as $file) {
            if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                || $file->getSize() > $opt['max_photo_kb'] * 1024) {
                return response()->json(['message' => 'Photo too large', 'max_photo_kb' => $opt['max_photo_kb']], 413);
            }
        }

        $validator = Validator::make($payload + ['photo_files' => $files], [
            'uuid' => ['required', 'uuid', 'unique:visits,uuid'],
            'review_token' => ['nullable', 'regex:/^[a-f0-9]{32}$/', 'unique:visits,review_token'], // Step 16

            'customer_id' => ['nullable', 'integer', 'required_without:customer', 'exists:customers,id'], // inactive allowed
            'customer' => ['nullable', 'array', 'required_without:customer_id'],
            'customer.name' => ['required_with:customer', 'string', 'max:255'],
            'customer.phone' => ['required_with:customer', 'digits_between:10,15'],
            'customer.email' => ['nullable', 'email', 'max:255'],
            'customer.address' => ['nullable', 'string', 'max:255'],
            'customer.city' => ['nullable', 'string', 'max:100'],
            'customer.area' => ['nullable', 'string', 'max:100'],
            'customer.pincode' => ['nullable', 'string', 'max:10'],
            'customer.store_type' => ['nullable', Rule::in(array_keys($opt['store_types']))],
            'customer.owner_name' => ['nullable', 'string', 'max:255'],
            'customer.gst_number' => ['nullable', 'string', 'size:15'],
            'store_remarks' => ['nullable', 'string', 'max:2000'],

            'outcome' => ['required', Rule::in(array_keys($opt['outcomes']))],
            'not_interested_reason' => ['required_if:outcome,not_interested', 'nullable', Rule::in(array_keys($opt['not_interested_reasons']))],
            'follow_up_on' => ['required_if:outcome,follow_up', 'nullable', 'date_format:Y-m-d'],

            'contact_id' => ['nullable', 'integer',
                Rule::prohibitedIf(empty($payload['customer_id'])),           // new store → send `contact`
                Rule::exists('customer_contacts', 'id')->where('customer_id', $payload['customer_id'] ?? 0)],
            'enquiry_id' => ['nullable', 'integer', 'exists:enquiries,id'],      // Step 16
            'contact' => ['nullable', 'array'],
            'contact.name' => ['required_with:contact', 'string', 'max:255'],
            'contact.phone' => ['required_with:contact', 'digits_between:10,15'],
            'contact.email' => ['nullable', 'email', 'max:255'],
            'contact.designation' => ['nullable', Rule::in(array_keys($opt['designations']))],

            'items' => ['nullable', 'array', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'], // inactive allowed
            'items.*.quantity' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'items.*.deal_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'items.*.paid_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'payment_mode' => ['nullable', Rule::in(array_keys($opt['payment_modes']))],

            'notes' => ['nullable', 'string', 'max:2000'],
            'rating' => ['required_unless:outcome,closed', 'nullable', 'integer', 'between:1,5'],

            'started_at' => ['required', 'integer'],
            'start.lat' => ['nullable', 'numeric', 'between:-90,90'],
            'start.lng' => ['nullable', 'numeric', 'between:-180,180'],
            'start.accuracy' => ['nullable', 'numeric', 'min:0'],
            'submitted_at' => ['required', 'integer', 'gte:started_at'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'is_mock' => ['nullable', 'boolean'],
            'location_at' => ['nullable', 'integer'],
            'start.location_at' => ['nullable', 'integer'],
            'clock_suspect' => ['nullable', 'boolean'],

            'photos' => ['required', 'array', 'min:1', 'max:'.$opt['max_photos']],
            'photos.*.source' => ['required', 'in:camera,gallery'],
            'photos.*.taken_at' => ['nullable', 'integer'],
            'photos.*.lat' => ['nullable', 'numeric'],
            'photos.*.lng' => ['nullable', 'numeric'],
            'store_photo' => ['nullable', 'integer', 'min:0'],   // index in photos = storefront (new store)
            'photo_files' => ['required', 'array', 'max:'.$opt['max_photos']],
            'photo_files.*' => ['image', 'mimes:jpeg,png,webp', 'max:'.$opt['max_photo_kb']],
        ]);

        $validator->after(function ($v) use ($payload, $files) {
            $outcome = $payload['outcome'] ?? null;
            $items = $payload['items'] ?? [];

            if ($outcome === 'order') {
                if (! $items) {
                    $v->errors()->add('items', 'Add at least one product.');
                }
                foreach ($items as $i => $item) {
                    if (($item['deal_amount'] ?? 0) <= 0) {
                        $v->errors()->add("items.$i.deal_amount", 'Deal amount is required.');
                    }
                    if (($item['paid_amount'] ?? 0) > ($item['deal_amount'] ?? 0)) {
                        $v->errors()->add("items.$i.paid_amount", 'Paid amount cannot be more than the deal amount.');
                    }
                }
                if (collect($items)->sum('paid_amount') > 0 && empty($payload['payment_mode'])) {
                    $v->errors()->add('payment_mode', 'Select cash or online.');
                }
            }

            $hasContact = ! empty($payload['contact']) || (! empty($payload['contact_id']) && ! empty($payload['customer_id']));
            if (in_array($outcome, ['order', 'follow_up'], true) && ! $hasContact) {
                $v->errors()->add('contact', 'Contact person is required.');
            }

            if (! collect($payload['photos'] ?? [])->contains('source', 'camera')) {
                $v->errors()->add('photos', 'Take at least one photo with the camera.');
            }

            if (count($files) !== count($payload['photos'] ?? [])) {
                $v->errors()->add('photo_files', 'Photo files and photo details do not match.');
            }
        });

        $data = $validator->validate();

        try {
            $visit = DB::transaction(fn () => $this->create($data, $employee));
        } catch (UniqueConstraintViolationException $e) {
            // Twin request with the same uuid committed between our check and insert
            $existing = Visit::where('uuid', $data['uuid'])->where('employee_id', $employee->id)->first();
            throw_unless($existing, $e);

            return response()->json($this->result($existing));
        }

        // Event time = submit time; dedupe per visit (a late upload never merges with another visit's alert)
        $key = 'visit:'.$visit->id;
        if ($visit->is_mock) {
            $employee->raiseAlert('mock_location', 'Fake GPS during visit to '.$visit->customer->name,
                at: $visit->submitted_at, key: $key);
        }

        $limit = max($visit->customer->radius_m, $opt['far_from_store_m']);
        if ($visit->distance_from_store_m !== null && $visit->distance_from_store_m > $limit) {
            $employee->raiseAlert('visit_far_from_store',
                "Visit report for {$visit->customer->name} submitted {$visit->distance_from_store_m} m from the store",
                ['visit_id' => $visit->id], $visit->submitted_at, $key);
        }

        if ($visit->clock_suspect) {
            $employee->raiseAlert('clock_changed', "Phone clock changed (visit to {$visit->customer->name})",
                at: $visit->submitted_at, dedupeMinutes: Alert::PER_DAY);
        }

        return response()->json($this->result($visit), 201);
    }

    private function create(array $data, $employee): Visit
    {
        $ms = fn (int $v) => Carbon::createFromTimestampMs($v)->utc();
        $outcome = $data['outcome'];
        $isMock = (bool) ($data['is_mock'] ?? false);

        // Store: existing, or new (reuse if the phone already exists)
        $customer = isset($data['customer_id'])
            ? Customer::findOrFail($data['customer_id'])
            : Customer::createOrFirst( // unique phone: concurrent uploads of the same new store → one row
                ['phone' => Employee::normalizePhone($data['customer']['phone'])],
                Arr::except($data['customer'], 'phone') + ['created_by_employee_id' => $employee->id],
            );

        // Location check against the store's saved location; first good fix becomes the store location
        $distance = null;
        if ($customer->lat !== null) {
            $distance = (int) round(DayAnalyzer::distance(
                ['lat' => (float) $customer->lat, 'lng' => (float) $customer->lng],
                ['lat' => (float) $data['lat'], 'lng' => (float) $data['lng']],
            ));
        } elseif (! $isMock && ($data['accuracy'] ?? PHP_INT_MAX) <= 50) {
            $customer->update(['lat' => $data['lat'], 'lng' => $data['lng']]);
        }

        // Contact: existing, or upsert by phone on this store
        $contactId = $data['contact_id'] ?? null;
        if (! empty($data['contact'])) {
            $contactId = $customer->contacts()->updateOrCreate(
                ['phone' => Employee::normalizePhone($data['contact']['phone'])],
                Arr::except($data['contact'], 'phone'),
            )->id;
        }

        // Deal lines (order: amounts; follow-up: products of interest only)
        $isOrder = $outcome === 'order';
        $rawItems = in_array($outcome, ['order', 'follow_up'], true) ? ($data['items'] ?? []) : [];
        $names = Product::whereIn('id', array_column($rawItems, 'product_id'))->pluck('name', 'id');
        $items = collect($rawItems)->map(fn ($i) => [
            'product_id' => $i['product_id'],
            'product_name' => $names[$i['product_id']],
            'quantity' => $i['quantity'] ?? null,
            'deal_amount' => $isOrder ? $i['deal_amount'] : null,
            'paid_amount' => $isOrder ? ($i['paid_amount'] ?? 0) : 0,
        ]);
        $paid = $items->sum('paid_amount');

        $visit = Visit::create([
            'uuid' => $data['uuid'],
            'review_token' => $data['review_token'] ?? null,
            'employee_id' => $employee->id,
            'customer_id' => $customer->id,
            'contact_id' => $contactId,
            'enquiry_id' => $data['enquiry_id'] ?? null,
            'outcome' => $outcome,
            'not_interested_reason' => $outcome === 'not_interested' ? $data['not_interested_reason'] : null,
            'follow_up_on' => $outcome === 'follow_up' ? $data['follow_up_on'] : null,
            'store_remarks' => $data['store_remarks'] ?? null,
            'notes' => $data['notes'] ?? null,
            'rating' => $outcome === 'closed' ? null : $data['rating'],
            'payment_mode' => $paid > 0 ? $data['payment_mode'] : null,
            'total_amount' => $items->sum('deal_amount'),
            'paid_amount' => $paid,
            'started_at' => $ms($data['started_at']),
            'start_lat' => $data['start']['lat'] ?? null,
            'start_lng' => $data['start']['lng'] ?? null,
            'start_accuracy' => $data['start']['accuracy'] ?? null,
            'submitted_at' => $ms($data['submitted_at']),
            'lat' => $data['lat'],
            'lng' => $data['lng'],
            'accuracy' => $data['accuracy'] ?? null,
            'is_mock' => $isMock,
            'start_location_at' => isset($data['start']['location_at']) ? $ms($data['start']['location_at']) : null,
            'location_at' => isset($data['location_at']) ? $ms($data['location_at']) : null,
            'clock_suspect' => (bool) ($data['clock_suspect'] ?? false)
                || $data['submitted_at'] > now()->addMinutes(5)->getTimestampMs(),
            'distance_from_store_m' => $distance,
        ]);

        $visit->items()->createMany($items->all());

        foreach ($data['photos'] as $i => $meta) {
            $path = $data['photo_files'][$i]->store('visits/'.now()->format('Y/m'), 'public');

            if ($i === ($data['store_photo'] ?? null) && ! $customer->photo_path) {
                $customer->update(['photo_path' => $path]); // storefront photo, first one wins
            }

            $visit->photos()->create([
                'path' => $path,
                'source' => $meta['source'],
                'taken_at' => isset($meta['taken_at']) ? $ms($meta['taken_at']) : null,
                'lat' => $meta['lat'] ?? null,
                'lng' => $meta['lng'] ?? null,
            ]);
        }

        return $visit;
    }

    private function result(Visit $visit): array
    {
        return ['id' => $visit->id];
    }
}
