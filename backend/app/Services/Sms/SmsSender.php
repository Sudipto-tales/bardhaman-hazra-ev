<?php

namespace App\Services\Sms;

/** Sends a text message to an Indian mobile ("9829016542"). Driver: config('services.sms.driver'). */
interface SmsSender
{
    public function send(string $mobile, string $message): void;
}
