<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Affiliate extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (Affiliate $affiliate) {
            if (blank($affiliate->code)) {
                do {
                    $code = strtoupper(Str::random(7));
                } while (static::where('code', $code)->exists());
                $affiliate->code = $code;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function referralUrl(): string
    {
        return url('/?ref='.$this->code);
    }

    public function balance(string $status = 'approved'): float
    {
        return (float) $this->commissions()->where('status', $status)->sum('amount');
    }
}
