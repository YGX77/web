<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'role_id', 'status', 'avatar', 'headline', 'bio', 'locale', 'referred_by'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected $attributes = ['status' => 'active', 'locale' => 'ar'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'enrollments')->withPivot(['status', 'progress', 'expires_at']);
    }

    public function teachingCourses()
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function affiliate()
    {
        return $this->hasOne(Affiliate::class);
    }

    public function referrer()
    {
        return $this->belongsTo(Affiliate::class, 'referred_by');
    }

    public function favorites()
    {
        return $this->belongsToMany(Lesson::class, 'lesson_favorites')->withTimestamps();
    }

    public function lessonProgress()
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function hasPermission(string $permission): bool
    {
        return $this->status === 'active' && (bool) $this->role?->allows($permission);
    }

    public function isStaff(): bool
    {
        return $this->hasPermission('dashboard.view');
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    public function isAdmin(): bool
    {
        return $this->role?->name === 'admin';
    }

    /** Route notifications to WhatsApp using the stored phone number. */
    public function routeNotificationForWhatsapp(): ?string
    {
        return $this->phone ? preg_replace('/\D+/', '', $this->phone) : null;
    }
}
