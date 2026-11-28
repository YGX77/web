<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

class CampaignService
{
    public function audienceQuery(Campaign $campaign): Builder
    {
        $query = User::query()->where('status', 'active');

        return match ($campaign->audience) {
            'students' => $query->whereHas('enrollments', fn ($q) => $q->where('status', 'active')),
            'no_enrollment' => $query->whereDoesntHave('enrollments'),
            'course' => $query->whereHas('enrollments', fn ($q) => $q->where('course_id', $campaign->course_id)->where('status', 'active')),
            'role' => $query->where('role_id', $campaign->role_id),
            default => $query,
        };
    }

    public function send(Campaign $campaign): int
    {
        $count = 0;
        $notification = new GeneralNotification($campaign->title, $campaign->body, $campaign->url, $campaign->channels ?: ['database']);
        $this->audienceQuery($campaign)->chunkById(200, function ($users) use ($notification, &$count) {
            Notification::send($users, $notification);
            $count += $users->count();
        });
        $campaign->update(['status' => 'sent', 'sent_at' => now(), 'recipients_count' => $count]);

        return $count;
    }
}
