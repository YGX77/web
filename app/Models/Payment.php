<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const STATUSES = [
        'due' => 'مستحقة',
        'pending_review' => 'قيد المراجعة',
        'paid' => 'مدفوعة',
        'failed' => 'فشلت',
        'rejected' => 'مرفوضة',
        'refunded' => 'مستردة',
    ];

    public const METHODS = [
        'bank_transfer' => 'تحويل بنكي',
        'manual' => 'تسجيل يدوي / نقدي',
        'sandbox' => 'بوابة تجريبية',
        'stripe' => 'بطاقة بنكية (Stripe)',
        'free' => 'مجاني',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'due_date' => 'date', 'paid_at' => 'datetime', 'meta' => 'array'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? (string) $this->method;
    }

    public function isPayable(): bool
    {
        return in_array($this->status, ['due', 'failed', 'rejected'], true);
    }
}
