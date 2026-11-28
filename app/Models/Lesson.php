<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    public const TYPES = ['video' => 'فيديو', 'live' => 'محاضرة مباشرة', 'text' => 'محتوى نصي', 'pdf' => 'ملف / مستند'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_preview' => 'boolean', 'live_starts_at' => 'datetime'];
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function attachments()
    {
        return $this->hasMany(LessonAttachment::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isLiveNow(): bool
    {
        if ($this->type !== 'live' || ! $this->live_starts_at) {
            return false;
        }
        $end = $this->live_starts_at->copy()->addMinutes($this->live_duration_minutes ?: 120);

        return now()->between($this->live_starts_at->copy()->subMinutes(15), $end);
    }

    public function isUpcoming(): bool
    {
        return $this->type === 'live' && $this->live_starts_at && $this->live_starts_at->isFuture();
    }

    /** Embeddable player URL for supported providers. */
    public function embedUrl(?string $url = null): ?string
    {
        $url = $url ?? $this->video_url;
        if (! $url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|live/)|youtu\.be/)([\w-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1].'?rel=0&modestbranding=1&enablejsapi=1';
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return $url;
    }

    public function isDirectVideo(?string $url = null): bool
    {
        return (bool) preg_match('~\.(mp4|webm|ogg|m3u8)(\?.*)?$~i', $url ?? $this->video_url ?? '');
    }
}
