<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** Development / until a provider is chosen: the message goes to the Laravel log. */
class LogSmsSender implements SmsSender
{
    public function send(string $mobile, string $message): void
    {
        Log::info("SMS to $mobile: $message");
    }
}
