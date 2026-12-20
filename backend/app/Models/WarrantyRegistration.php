<?php

namespace App\Models;

use App\Models\Concerns\HasReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Website warranty registration (Step 16c-2). Starts "pending"; staff check the invoice and verify it (Step 18).
 * coverage() builds the warranty lookup answer from config/warranty.php.
 */
class WarrantyRegistration extends Model
{
    use HasReference;

    protected function referencePrefix(): string
    {
        return 'WR';
    }

    protected function casts(): array
    {
        return [
            'purchase_date' => 'immutable_date',
            'same_day' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function showroom()
    {
        return $this->belongsTo(Showroom::class);
    }

    public function extendedWarranties()
    {
        return $this->hasMany(ExtendedWarranty::class);
    }

    /** Last day a paid extended plan can be requested. */
    public function paidWindowEnds(): CarbonImmutable
    {
        return $this->purchase_date->addMonthsNoOverflow(config('warranty.paid_window_months'));
    }

    /** Response of POST /api/warranty/lookup (html/website/API-INTEGRATION.md). */
    public function coverage(): array
    {
        if ($this->status === 'rejected') {
            return ['status' => 'not_registered'];
        }
        $vehicle = [
            'model' => $this->product?->name ?? $this->model,
            'vin' => $this->vin,
            'reg_no' => $this->reg_no,
            'dealer' => $this->showroom?->name ?? $this->dealer_other,
        ];
        if ($this->status !== 'verified') {
            return [
                'status' => 'pending', 'vehicle' => $vehicle, 'purchase_date' => $this->purchase_date->toDateString(),
                'warranty_start' => null, 'warranty_end' => null,
                'components' => [['name' => 'All components', 'status' => 'pending', 'ends' => null]],
                'extended' => ['status' => 'none'],
            ];
        }

        $today = CarbonImmutable::now(config('app.display_timezone'))->startOfDay();
        $start = $this->purchase_date;
        $ends = fn (int $years) => $start->addYears($years)->subDay();
        $plan = $this->extendedWarranties()->where('status', 'active')->latest('id')->first();

        $components = [];
        foreach (config('warranty.components') as $key => $c) {
            if (isset($c['battery']) && $c['battery'] !== $this->battery_type) {
                continue;
            }
            $years = $c['std'] + ($this->same_day ? $c['free'] : 0) + ($plan && $c['paid'] ? $plan->years : 0);
            $end = $ends($years);
            $components[$key] = ['name' => $c['name'], 'status' => $end->gte($today) ? 'active' : 'expired', 'ends' => $end->toDateString()];
        }

        $main = config('warranty.components.'.config('warranty.main_component'));
        $baseEnd = $ends($main['std'] + ($this->same_day ? $main['free'] : 0));
        if ($plan) {
            $planEnd = $plan->ends_on ? CarbonImmutable::parse($plan->ends_on) : $baseEnd->addYears($plan->years);
            $extended = ['status' => $planEnd->gte($today) ? 'active' : 'expired', 'plan' => config("warranty.plans.$plan->plan.name", $plan->plan), 'ends' => $planEnd->toDateString()];
        } elseif ($today->lte($this->paidWindowEnds())) {
            $extended = ['status' => 'eligible', 'window_ends' => $this->paidWindowEnds()->toDateString()];
        } else {
            $extended = ['status' => 'none'];
        }

        return [
            'status' => collect($components)->contains('status', 'active') ? 'active' : 'expired',
            'vehicle' => $vehicle,
            'purchase_date' => $start->toDateString(),
            'warranty_start' => $start->toDateString(),
            'warranty_end' => $baseEnd->toDateString(),
            'components' => array_values($components),
            'extended' => $extended,
        ];
    }
}
