<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\ExtendedWarrantyRequest;
use App\Http\Requests\Site\WarrantyLookupRequest;
use App\Http\Requests\Site\WarrantyRegistrationRequest;
use App\Models\ExtendedWarranty;
use App\Models\Product;
use App\Models\Showroom;
use App\Models\WarrantyRegistration;
use App\Services\Otp;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

/**
 * Website warranty: registration, paid extended plan request, lookup (Step 16c-2).
 * Contract: html/website/API-INTEGRATION.md. Each needs the mobile verified by OTP first.
 */
class WarrantyController extends Controller
{
    public function __construct(private Otp $otp) {}

    public function register(WarrantyRegistrationRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($error = $this->otpError($data)) {
            return $error;
        }
        if (WarrantyRegistration::where('vin', $data['vin'])->where('status', '!=', 'rejected')->exists()) {
            return $this->invalid('vin', 'This scooter is already registered. Check its warranty or call +91 98290 16542.');
        }

        $row = WarrantyRegistration::create([
            ...Arr::only($data, ['name', 'address', 'pin', 'model', 'vin', 'motor_no', 'battery_type', 'purchase_date']),
            ...Arr::only(array_filter($data, 'filled'), ['reg_no', 'controller_no', 'battery_serial', 'charger_serial']),
            'email' => strtolower($data['email']),
            'phone' => $data['mobile'],
            'product_id' => Product::where('slug', $data['model'])->value('id'),
            'battery_voltage' => $data['battery_type'] === 'graphene' ? $data['battery_voltage'] : null,
            'same_day' => $data['purchase_date'] === now(config('app.display_timezone'))->toDateString(),
            'showroom_id' => $data['dealer'] === 'other' ? null : Showroom::where('code', $data['dealer'])->value('id'),
            'dealer_other' => $data['dealer'] === 'other' ? $data['dealer_other'] : null,
            'invoice_path' => $request->file('invoice')->store('warranty-invoices', 'local'),
            'status' => 'pending',
            ...$request->meta(),
        ]);
        $this->otp->consume($data['mobile']);

        return response()->json(['reference' => $row->reference, 'status' => 'pending']);
    }

    public function extended(ExtendedWarrantyRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($error = $this->otpError($data)) {
            return $error;
        }
        $registration = WarrantyRegistration::where('vin', $data['vin'])->where('status', '!=', 'rejected')->latest('id')->first();
        // no registration on record yet: accepted, staff check the vehicle before sending the payment link
        if ($registration && now(config('app.display_timezone'))->startOfDay()->gt($registration->paidWindowEnds())) {
            return $this->invalid('vin', 'Extended warranty can only be bought within '.config('warranty.paid_window_months').' months of purchase.');
        }
        if (ExtendedWarranty::where('vin', $data['vin'])->whereIn('status', ['pending_payment', 'active'])->exists()) {
            return $this->invalid('vin', 'An extended warranty for this scooter is already active or awaiting payment.');
        }

        $plan = config("warranty.plans.{$data['plan']}");
        $row = ExtendedWarranty::create([
            ...Arr::only($data, ['plan', 'name', 'model', 'vin', 'motor_no', 'controller_no']),
            'warranty_registration_id' => $registration?->id,
            'years' => $plan['years'],
            'price' => $plan['price'],
            'email' => strtolower($data['email']),
            'phone' => $data['mobile'],
            'status' => 'pending_payment',
            ...$request->meta(),
        ]);
        $this->otp->consume($data['mobile']);

        // no payment_url: there is no gateway, the payment link is sent by staff
        return response()->json(['reference' => $row->reference]);
    }

    public function lookup(WarrantyLookupRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($error = $this->otpError($data)) {
            return $error;
        }
        // the verified mobile must be the one given at registration; non-rejected records first
        $row = WarrantyRegistration::with(['product', 'showroom'])
            ->where($data['by'] === 'reg' ? 'reg_no' : 'vin', $data['id'])
            ->where('phone', $data['mobile'])
            ->orderByRaw("status = 'rejected'")->latest('id')->first();

        return $row
            ? response()->json($row->coverage())
            : response()->json(['message' => 'No scooter found with these details.', 'status' => 'not_found'], 404);
    }

    private function otpError(array $data): ?JsonResponse
    {
        return $this->otp->passes($data['mobile'], $data['otp'])
            ? null
            : $this->invalid('otp', 'Please verify your mobile number with the OTP.');
    }

    private function invalid(string $field, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422);
    }
}
