<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasSlug;

    public const TYPES = ['lecture' => 'محاضرة', 'seminar' => 'ندوة', 'workshop' => 'ورشة عمل', 'meeting' => 'لقاء مفتوح'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'registration_open' => 'boolean', 'price' => 'decimal:2'];
    }

    public function registrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isFull(): bool
    {
        return $this->capacity && $this->registrations()->where('status', '!=', 'cancelled')->count() >= $this->capacity;
    }

    public function isRegistered(?User $user): bool
    {
        return $user && $this->registrations()->where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))->exists();
    }
}
