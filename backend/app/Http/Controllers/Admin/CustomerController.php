<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Support\ListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * customers.html (replaces Filament CustomerResource + relation managers). The demo opens a drawer per row;
 * here the same blocks (deal value, contacts, recent visits) are a customer page, with contacts editable.
 * No delete: visits reference the store.
 */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);

        $query = Customer::query()->withCount('visits')->withSum('visits', 'total_amount')->withSum('visits', 'paid_amount')
            ->withAvg('visits', 'rating')->withMax('visits', 'submitted_at');
        ListQuery::search($query, $request->query('q'), ['name', 'owner_name', 'phone', 'area']);
        $query->when($request->query('area'), fn ($q, $area) => $q->where('area', $area))
            ->when($request->query('type'), fn ($q, $type) => $q->where('store_type', $type));
        ListQuery::sort($query, $request, [
            'name' => 'name', 'owner' => 'owner_name', 'visits' => 'visits_count',
            'deal' => 'visits_sum_total_amount', 'rating' => 'visits_avg_rating', 'last' => 'visits_max_submitted_at',
        ], 'name');

        return view('admin.customers.index', [
            'customers' => $query->paginate(ListQuery::perPage(gridable: true))->withQueryString(),
            'areas' => Customer::whereNotNull('area')->distinct()->orderBy('area')->pluck('area'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Customer::class);
        $customer = Customer::create($this->validated($request) + ['is_active' => true]);

        return redirect()->route('admin.customers.show', $customer)->with('toast', __('Customer created'));
    }

    public function show(Customer $customer): View
    {
        $this->authorize('view', $customer);
        $customer->loadCount('visits')->loadSum('visits', 'total_amount')->loadSum('visits', 'paid_amount')->load('contacts', 'createdBy');

        return view('admin.customers.show', [
            'customer' => $customer,
            'visits' => $customer->visits()->with('employee')->latest('submitted_at')->paginate(ListQuery::perPage())->withQueryString(),
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('update', $customer);
        $data = $this->validated($request, $customer, full: true);

        if ($request->hasFile('photo')) {
            $old = $customer->photo_path;
            $data['photo_path'] = $request->file('photo')->store('customers', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $customer->update($data);

        return back()->with('toast', __('Saved'));
    }

    /** 18g: only a customer with no visit reports can be deleted (contacts go with it; stops keep, unlinked). */
    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('delete', $customer);

        if ($customer->visits()->exists()) {
            return back()->with('toast', __('Has visit reports — it can’t be deleted.'))->with('toast_icon', 'error');
        }

        if ($customer->photo_path) {
            Storage::disk('public')->delete($customer->photo_path);
        }
        $customer->delete();

        return redirect()->route('admin.customers.index')->with('toast', __('Customer deleted'))->with('toast_icon', 'delete');
    }

    public function storeContact(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('update', $customer);
        $customer->contacts()->create($this->validatedContact($request, $customer));

        return back()->with('toast', __('Contact added'));
    }

    public function updateContact(Request $request, Customer $customer, CustomerContact $contact): RedirectResponse
    {
        $this->authorize('update', $customer);
        abort_unless($contact->customer_id === $customer->id, 404);
        $contact->update($this->validatedContact($request, $customer, $contact));

        return back()->with('toast', __('Contact saved'));
    }

    public function destroyContact(Customer $customer, CustomerContact $contact): RedirectResponse
    {
        $this->authorize('update', $customer);
        abort_unless($contact->customer_id === $customer->id, 404);
        $contact->delete();   // visits keep working: contact_id is nullOnDelete

        return back()->with('toast', __('Contact removed'))->with('toast_icon', 'delete');
    }

    /** Create (demo drawer: name, owner, phone, area, city, address); edit adds the rest of the Filament form. */
    private function validated(Request $request, ?Customer $customer = null, bool $full = false): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^\+?[\d\s-]{10,15}$/', $this->uniquePhone(Customer::query(), $customer?->id)],
            'area' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
        if ($full) {
            $rules += [
                'email' => ['nullable', 'email', 'max:255'],
                'store_type' => ['nullable', Rule::in(array_keys(config('visits.store_types')))],
                'gst_number' => ['nullable', 'string', 'size:15'],
                'pincode' => ['nullable', 'string', 'max:10'],
                'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
                'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
                'radius_m' => ['required', 'integer', 'between:20,5000'],
                'photo' => ['nullable', 'image', 'max:4096'],
            ];
        }

        $data = $request->validate($rules);
        unset($data['photo']);
        if ($full) {
            $data['is_active'] = $request->boolean('is_active');
        }

        return $data;
    }

    private function validatedContact(Request $request, Customer $customer, ?CustomerContact $contact = null): array
    {
        return $request->validateWithBag('contact', [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^\+?[\d\s-]{10,15}$/', $this->uniquePhone($customer->contacts()->getQuery(), $contact?->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'designation' => ['nullable', Rule::in(array_keys(config('visits.designations')))],
        ]);
    }

    /** Phones are stored as the last 10 digits (model mutator): check uniqueness on that form. */
    private function uniquePhone($query, ?int $ignoreId): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($query, $ignoreId) {
            $digits = substr(preg_replace('/\D/', '', (string) $value), -10);
            if ((clone $query)->where('phone', $digits)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
                $fail(__('This phone number is already used.'));
            }
        };
    }
}
