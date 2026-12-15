<?php

namespace App\Notifications;

use App\Models\Customer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pretends to be an SMS provider: every message becomes a text file in dev/sms.
 * To really send messages, only this class has to be replaced.
 */
class SmsFileChannel
{
    public function send(Customer $customer, TicketNotification $notification): void
    {
        $number = $customer->mobileNumber();
        if ($number === null) {
            return;
        }

        $text = $notification->smsText();
        $sentAt = now();
        $fileName = implode('_', [$sentAt->format('Y-m-d_His'), $notification->ticket->number, $notification->kind(), Str::lower(Str::random(4))]);

        Storage::disk('sms')->put("{$fileName}.txt", implode("\n", [
            "An:      {$number}",
            "Zeit:    {$sentAt->format('d.m.Y H:i:s')}",
            "Ticket:  {$notification->ticket->number}",
            "Anlass:  {$notification->kind()}",
            'Zeichen: '.mb_strlen($text),
            '',
            $text,
            '',
        ]));
    }
}
