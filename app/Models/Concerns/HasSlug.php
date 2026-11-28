<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Generates a unique, URL friendly slug from the title/name. Arabic letters are kept
 * (modern browsers and search engines handle UTF-8 slugs well).
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::saving(function ($model) {
            if (blank($model->slug)) {
                $model->slug = static::uniqueSlug($model->title ?? $model->name);
            }
        });
    }

    public static function uniqueSlug(string $source): string
    {
        $base = static::slugify($source) ?: Str::random(8);
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public static function slugify(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/[^\p{Arabic}\p{L}\p{N}]+/u', '-', $value);

        return trim(mb_substr($value, 0, 80), '-');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
