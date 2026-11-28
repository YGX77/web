<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Certificate extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Certificate $certificate) {
            if (blank($certificate->code)) {
                do {
                    $code = 'JAD-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
                } while (static::where('code', $code)->exists());
                $certificate->code = $code;
            }
            $certificate->issued_at ??= now();
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function isValid(): bool
    {
        return $this->revoked_at === null;
    }

    public function verifyUrl(): string
    {
        return route('certificates.show', $this->code);
    }
}
