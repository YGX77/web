<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasSlug, SoftDeletes;

    public const TYPES = [
        'recorded' => 'دورة مسجلة',
        'live' => 'دورة مباشرة',
        'program' => 'برنامج تدريبي متكامل',
    ];

    public const STATUSES = ['draft' => 'مسودة', 'published' => 'منشورة', 'archived' => 'مؤرشفة'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'allow_installments' => 'boolean',
            'certificate_enabled' => 'boolean',
            'require_quizzes_passed' => 'boolean',
            'is_featured' => 'boolean',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereIn('type', app(\App\Support\Features::class)->courseTypes());
    }

    /** Rating, learner count and total video length for course cards (avoids N+1 queries). */
    public function scopeWithCardStats(Builder $query): Builder
    {
        return $query->withCount('enrollments')
            ->withAvg(['testimonials as rating_avg' => fn ($q) => $q->where('is_approved', true)], 'rating')
            ->withCount(['testimonials as rating_count' => fn ($q) => $q->where('is_approved', true)])
            ->withSum('lessons as total_seconds', 'duration_seconds');
    }

    public function hoursLabel(): ?string
    {
        $seconds = $this->total_seconds ?? $this->lessons()->sum('duration_seconds');
        if ($seconds >= 3600) {
            return round($seconds / 3600).' س';
        }
        if ($seconds > 0) {
            return ceil($seconds / 60).' د';
        }

        return $this->duration;
    }

    /** Card badge: [label, css-class] or null. */
    public function badge(): ?array
    {
        return match (true) {
            $this->isFree() => ['مجانية', 'pill-free'],
            $this->is_featured => ['الأكثر طلباً', 'pill-best'],
            $this->published_at && $this->published_at->gt(now()->subDays(30)) => ['جديدة', 'pill-new'],
            default => [$this->typeLabel(), 'pill-type'],
        };
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function staff()
    {
        return $this->belongsToMany(User::class)->withPivot('role');
    }

    public function levels()
    {
        return $this->hasMany(Level::class)->orderBy('position');
    }

    public function modules()
    {
        return $this->hasMany(Module::class)->orderBy('position');
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class);
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class)->orderBy('position');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function packages()
    {
        return $this->belongsToMany(Package::class);
    }

    public function testimonials()
    {
        return $this->hasMany(Testimonial::class);
    }

    /** Lessons in curriculum order: level → module → lesson. */
    public function orderedLessons()
    {
        return Lesson::query()
            ->where('lessons.course_id', $this->id)
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->leftJoin('levels', 'levels.id', '=', 'modules.level_id')
            ->orderByRaw('COALESCE(levels.position, 0)')
            ->orderBy('modules.position')
            ->orderBy('lessons.position')
            ->orderBy('lessons.id')
            ->select('lessons.*')
            ->get();
    }

    public function effectivePrice(): float
    {
        return (float) ($this->sale_price !== null && $this->sale_price < $this->price ? $this->sale_price : $this->price);
    }

    public function isFree(): bool
    {
        return $this->effectivePrice() <= 0;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isManagedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->hasPermission('courses.manage_all')
            || $this->instructor_id === $user->id
            || $this->staff()->whereKey($user->id)->exists();
    }

    public function seatsLeft(): ?int
    {
        return $this->capacity ? max(0, $this->capacity - $this->enrollments()->where('status', 'active')->count()) : null;
    }
}
