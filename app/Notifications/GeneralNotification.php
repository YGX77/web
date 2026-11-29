<?php

namespace App\Notifications;

use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Generic notification used by the platform (payments, enrollments, reminders,
 * campaigns). Delivered in-app, by e-mail and/or WhatsApp depending on $channels.
 */
class GeneralNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null,
        public array $channels = ['database'],
    ) {}

    public function via(object $notifiable): array
    {
        return collect($this->channels)->filter(fn ($c) => feature('notify_'.$c))->map(fn ($c) => match ($c) {
            'whatsapp' => WhatsAppChannel::class,
            default => $c,
        })->filter(function ($c) use ($notifiable) {
            if ($c === WhatsAppChannel::class) {
                return filled($notifiable->routeNotificationForWhatsapp());
            }
            if ($c === 'mail') {
                return filled($notifiable->email);
            }

            return true;
        })->values()->all();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->title)->greeting('مرحباً '.$notifiable->name)->line($this->body);
        if ($this->url) {
            $mail->action('عرض التفاصيل', $this->url);
        }

        return $mail->salutation('فريق '.config('app.name'));
    }

    public function toWhatsapp(object $notifiable): string
    {
        return "*{$this->title}*\n{$this->body}".($this->url ? "\n{$this->url}" : '');
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
