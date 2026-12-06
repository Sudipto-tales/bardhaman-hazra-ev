<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Stop;
use App\Models\VisitPhoto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PurgeEmployee extends Command
{
    protected $signature = 'tracker:purge-employee';

    protected $description = 'Anonymise employees deactivated more than tracker.purge_after_months ago';

    public function handle(): void
    {
        $due = Employee::where('is_active', false)
            ->where('deactivated_at', '<', now()->subMonths(config('tracker.purge_after_months')))
            ->get();

        foreach ($due as $e) {
            $photos = VisitPhoto::whereIn('visit_id', $e->visits()->select('id'))->pluck('path');
            $selfies = $e->attendances()->whereNotNull('selfie_path')->pluck('selfie_path');
            $avatar = $e->photo_path;

            DB::transaction(function () use ($e) {
                Location::where('employee_id', $e->id)->delete();
                Stop::where('employee_id', $e->id)->delete();
                VisitPhoto::whereIn('visit_id', $e->visits()->select('id'))->delete();
                Attendance::where('employee_id', $e->id)->update(['selfie_path' => null]);
                $e->tokens()->delete();
                $e->forceFill([
                    'name' => "Former employee #{$e->id}",
                    'phone' => (string) $e->id,          // unique, never a 10-digit login
                    'email' => null, 'employee_code' => null, 'photo_path' => null, 'fcm_token' => null,
                    'password' => Str::random(40),
                    'last_lat' => null, 'last_lng' => null, 'last_bearing' => null, 'last_speed' => null,
                    'last_battery' => null, 'last_seen_at' => null,
                    'deactivated_at' => null,            // done → never picked again
                ])->saveQuietly();
            });

            // Files after commit (a failed transaction keeps them). Storefront copies on customers stay.
            Storage::disk('public')->delete($photos->diff(Customer::pluck('photo_path'))->all());
            Storage::disk('local')->delete($selfies->all());
            $avatar && Storage::disk('public')->delete($avatar);
        }

        $this->info("Purged {$due->count()} employees");
    }
}
