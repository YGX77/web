<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends text messages through the WhatsApp Cloud API. When credentials are not
 * configured the message is written to the log so nothing breaks in development.
 *
 * Note: Meta only allows free-form text inside a 24h customer service window; for
 * marketing / reminders outside it, configure an approved template and adapt
 * payload() accordingly.
 */
class WhatsAppChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $to = $notifiable->routeNotificationForWhatsapp();
        if (! $to || ! method_exists($notification, 'toWhatsapp')) {
            return;
        }
        $text = $notification->toWhatsapp($notifiable);
        $token = config('services.whatsapp.token');
        $phoneId = config('services.whatsapp.phone_number_id');

        if (! $token || ! $phoneId) {
            Log::info('[whatsapp:not-configured] to '.$to.': '.$text);

            return;
        }

        try {
            Http::withToken($token)->timeout(15)
                ->post('https://graph.facebook.com/'.config('services.whatsapp.api_version').'/'.$phoneId.'/messages', $this->payload($to, $text))
                ->throw();
        } catch (Throwable $e) {
            Log::warning('WhatsApp send failed: '.$e->getMessage());
        }
    }

    private function payload(string $to, string $text): array
    {
        return [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'text',
            'text' => ['preview_url' => true, 'body' => $text],
        ];
    }
}
