<?php

namespace App\Services;

use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Website mobile OTP (Step 16c-2), used by warranty registration, extended warranty and warranty lookup.
 * Flow (public/scripts/site.js): send → verify → the form posts mobile + otp → passes() → consume().
 * Codes are kept hashed in the cache. Limits per mobile: one send per 30 s, 5 per hour, 5 wrong tries per code.
 */
class Otp
{
    public const TTL_MINUTES = 10;          // code valid

    public const VERIFIED_MINUTES = 30;     // after verify, the form must be sent within this

    public const RESEND_SECONDS = 30;

    public const SENDS_PER_HOUR = 5;

    public const MAX_TRIES = 5;

    public function __construct(private SmsSender $sms) {}

    /** @return string|null error message, null when sent */
    public function send(string $mobile): ?string
    {
        if (Cache::has("otp:cool:$mobile")) {
            return 'Please wait 30 seconds before asking for a new code.';
        }
        $sends = Cache::get("otp:sends:$mobile", 0);
        if ($sends >= self::SENDS_PER_HOUR) {
            return 'Too many codes sent to this number. Please try again in an hour.';
        }

        $code = (string) random_int(100000, 999999);
        Cache::put("otp:code:$mobile", ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(self::TTL_MINUTES));
        Cache::put("otp:cool:$mobile", true, now()->addSeconds(self::RESEND_SECONDS));
        Cache::put("otp:sends:$mobile", $sends + 1, now()->addHour());
        Cache::forget("otp:ok:$mobile");

        $this->sms->send($mobile, "$code is your Hazra verification code. It expires in ".self::TTL_MINUTES.' minutes. Do not share it.');

        return null;
    }

    public function verify(string $mobile, string $code): bool
    {
        $entry = Cache::get("otp:code:$mobile");
        if (! $entry || $entry['tries'] >= self::MAX_TRIES) {
            return false;
        }
        if (! Hash::check($code, $entry['hash'])) {
            $entry['tries']++;
            Cache::put("otp:code:$mobile", $entry, now()->addMinutes(self::TTL_MINUTES));

            return false;
        }
        Cache::forget("otp:code:$mobile");
        Cache::put("otp:ok:$mobile", $entry['hash'], now()->addMinutes(self::VERIFIED_MINUTES));

        return true;
    }

    /** The mobile was verified with this code and the verification hasn't been used or expired. */
    public function passes(string $mobile, ?string $code): bool
    {
        $hash = Cache::get("otp:ok:$mobile");

        return $hash && filled($code) && Hash::check($code, $hash);
    }

    /** One verification = one submission. */
    public function consume(string $mobile): void
    {
        Cache::forget("otp:ok:$mobile");
    }
}
