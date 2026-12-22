<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * One bell notification (stored in the `notifications` table, read per staff member).
 * Carries a prebuilt payload (title / body / icon / colour / url) from AlertNotifier, so the
 * digest from one alerts:check run is a single row per staff member. No mail channel here:
 * critical e-mail is sent separately (afterResponse) so the phone's API call never waits for SMTP.
 */
class AlertNotification extends Notification
{
    /** @param array{title:string,body:string,icon:string,color:string,url:string} $payload */
    public function __construct(public array $payload) {}

    /** @return array<int,string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string,string> */
    public function toArray(object $notifiable): array
    {
        return $this->payload;
    }
}
