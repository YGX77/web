<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'expires_at' => 'datetime', 'is_active' => 'boolean', 'value' => 'decimal:2'];
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function affiliate()
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Returns null when the coupon is usable, otherwise a human readable reason.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $item  Course|Package being purchased
     */
    public function rejectionReason(?User $user, Model $item, float $subtotal): ?string
    {
        if (! $this->is_active) {
            return 'كود الخصم غير مفعل.';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'كود الخصم لم يبدأ بعد.';
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'انتهت صلاحية كود الخصم.';
        }
        if ($this->max_uses && $this->used_count >= $this->max_uses) {
            return 'تم استنفاد عدد مرات استخدام الكود.';
        }
        if ($this->course_id && ! ($item instanceof Course && $item->id === $this->course_id)) {
            return 'هذا الكود غير صالح لهذه الدورة.';
        }
        if ($this->package_id && ! ($item instanceof Package && $item->id === $this->package_id)) {
            return 'هذا الكود غير صالح لهذه الباقة.';
        }
        if ($this->min_total && $subtotal < $this->min_total) {
            return 'قيمة الطلب أقل من الحد الأدنى لاستخدام الكود.';
        }
        if ($user && $this->max_uses_per_user) {
            $uses = $this->orders()->where('user_id', $user->id)->whereIn('status', ['paid', 'partially_paid'])->count();
            if ($uses >= $this->max_uses_per_user) {
                return 'لقد استخدمت هذا الكود من قبل.';
            }
        }

        return null;
    }

    public function discountFor(float $subtotal): float
    {
        $discount = $this->type === 'percent' ? $subtotal * ((float) $this->value / 100) : (float) $this->value;

        return round(min($subtotal, max(0, $discount)), 2);
    }
}
