<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use App\Models\Event;
use App\Models\Lesson;
use App\Models\Payment;
use App\Notifications\GeneralNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/** Live session / event reminders and installment due reminders (run hourly). */
class SendRemindersCommand extends Command
{
    protected $signature = 'lms:reminders';

    protected $description = 'Send reminders for upcoming live sessions, events and due installments';

    public function handle(): int
    {
        $sent = 0;

        // Live lessons starting within the next 24h and the next hour.
        foreach (! feature('reminders_live') || ! feature('live_sessions') ? [] : [24 * 60 => 'غداً', 60 => 'خلال ساعة'] as $minutes => $when) {
            $lessons = Lesson::with('course')->where('type', 'live')
                ->whereBetween('live_starts_at', [now()->addMinutes($minutes - 60), now()->addMinutes($minutes)])->get();
            foreach ($lessons as $lesson) {
                if (! Cache::add("reminder:lesson:{$lesson->id}:{$minutes}", true, now()->addDays(2))) {
                    continue;
                }
                $users = Enrollment::active()->where('course_id', $lesson->course_id)->with('user')->get()->pluck('user');
                foreach ($users as $user) {
                    $user->notify(new GeneralNotification(
                        'تذكير بمحاضرة مباشرة '.$when,
                        "محاضرة «{$lesson->title}» ضمن «{$lesson->course->title}» تبدأ ".$lesson->live_starts_at->format('Y-m-d H:i'),
                        route('learn.lesson', [$lesson->course, $lesson]),
                        ['database', 'mail', 'whatsapp'],
                    ));
                    $sent++;
                }
            }
        }

        // Events in the next 24h.
        $events = ! feature('reminders_live') || ! feature('events') ? collect() : Event::where('status', 'published')->whereBetween('starts_at', [now()->addHours(23), now()->addHours(24)])->get();
        foreach ($events as $event) {
            if (! Cache::add("reminder:event:{$event->id}", true, now()->addDays(2))) {
                continue;
            }
            foreach ($event->registrations()->where('status', 'registered')->with('user')->get() as $registration) {
                if ($registration->user) {
                    $registration->user->notify(new GeneralNotification('تذكير بفعالية الغد', "«{$event->title}» تبدأ ".$event->starts_at->format('Y-m-d H:i'), route('events.show', $event), ['database', 'mail', 'whatsapp']));
                    $sent++;
                }
            }
        }

        // Installments due in 3 days or overdue (once per day).
        if (feature('reminders_installments') && (now()->hour === 9 || $this->option('verbose'))) {
            $payments = Payment::with(['order', 'user'])->where('status', 'due')->where('due_date', '<=', today()->addDays(3))
                ->whereHas('order', fn ($q) => $q->where('status', 'partially_paid'))->get();
            foreach ($payments as $payment) {
                if (! Cache::add("reminder:payment:{$payment->id}:".today()->toDateString(), true, now()->addDay())) {
                    continue;
                }
                $overdue = $payment->due_date->isPast() && ! $payment->due_date->isToday();
                $payment->user->notify(new GeneralNotification(
                    $overdue ? 'قسط متأخر' : 'تذكير بموعد القسط',
                    "القسط رقم {$payment->installment_number} بقيمة {$payment->amount} {$payment->currency} للطلب {$payment->order->number} ".($overdue ? 'متأخر منذ ' : 'مستحق في ').$payment->due_date->format('Y-m-d'),
                    route('student.orders.show', $payment->order),
                    ['database', 'mail', 'whatsapp'],
                ));
                $sent++;
            }
        }

        $this->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }
}
