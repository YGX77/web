<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A purchasable bundle of courses, or a time based subscription plan. */
class Package extends Model
{
    use HasSlug;

    public const TYPES = ['bundle' => 'باقة دورات', 'subscription' => 'اشتراك'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'includes_all_courses' => 'boolean',
            'allow_installments' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class);
    }

    public function effectivePrice(): float
    {
        return (float) ($this->sale_price !== null && $this->sale_price < $this->price ? $this->sale_price : $this->price);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function covers(Course $course): bool
    {
        return $this->includes_all_courses || $this->courses()->whereKey($course->id)->exists();
    }
}
