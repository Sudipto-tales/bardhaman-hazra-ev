<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CustomerController extends Controller
{
    /**
     * Offline store copy for the phone.
     * First call (no `since`): all active stores. Next calls: everything changed since `since`
     * (inactive ones included so the phone can remove them). Phone stores `server_time` as next `since`.
     */
    public function sync(Request $request)
    {
        $data = $request->validate(['since' => ['nullable', 'integer', 'min:0']]);
        $now = now();

        $query = Customer::with('contacts:id,customer_id,name,phone,email,designation')
            ->select(['id', 'name', 'phone', 'email', 'address', 'city', 'area', 'pincode',
                'store_type', 'lat', 'lng', 'is_active', 'updated_at']);

        empty($data['since'])
            ? $query->where('is_active', true)
            : $query->where('updated_at', '>=', Carbon::createFromTimestampMs($data['since'])->subMinute()); // 1 min overlap

        return [
            'server_time' => $now->getTimestampMs(),
            'customers' => $query->get(),
        ];
    }

    public function show(Customer $customer)
    {
        return ['customer' => $customer->load([
            'contacts:id,customer_id,name,phone,email,designation',
            'visits' => fn ($q) => $q->latest('started_at')->limit(3)
                ->select(['id', 'customer_id', 'employee_id', 'outcome', 'started_at', 'total_amount', 'paid_amount'])
                ->with('employee:id,name'),
        ])];
    }
}
