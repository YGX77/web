<?php

namespace App\Services;

use App\Models\Affiliate;
use App\Models\Commission;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Orders, installments, coupons, fulfilment (enrollments / subscriptions) and
 * affiliate commissions.
 */
class CheckoutService
{
    /**
     * @return array{subtotal: float, discount: float, total: float, coupon: ?Coupon, error: ?string}
     */
    public function quote(Model $item, ?string $couponCode = null, ?User $user = null): array
    {
        $subtotal = $item->effectivePrice();
        $coupon = null;
        $error = null;
        $discount = 0.0;

        if (filled($couponCode) && feature('coupons')) {
            $coupon = Coupon::whereRaw('UPPER(code) = ?', [mb_strtoupper(trim($couponCode))])->first();
            $error = $coupon ? $coupon->rejectionReason($user, $item, $subtotal) : 'كود الخصم غير صحيح.';
            if ($error) {
                $coupon = null;
            } else {
                $discount = $coupon->discountFor($subtotal);
            }
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => round(max(0, $subtotal - $discount), 2),
            'coupon' => $coupon,
            'error' => $error,
        ];
    }

    public function maxInstallments(Model $item): int
    {
        return feature('installments') && $item->allow_installments ? max(1, (int) $item->max_installments) : 1;
    }

    public function createOrder(User $user, Model $item, ?string $couponCode, int $installments, string $method, ?int $cookieAffiliateId = null): Order
    {
        $quote = $this->quote($item, $couponCode, $user);
        if ($quote['error']) {
            throw ValidationException::withMessages(['coupon' => $quote['error']]);
        }
        $installments = $quote['total'] > 0 ? min(max(1, $installments), $this->maxInstallments($item)) : 1;

        return DB::transaction(function () use ($user, $item, $quote, $installments, $method, $cookieAffiliateId) {
            $order = Order::create([
                'user_id' => $user->id,
                'coupon_id' => $quote['coupon']?->id,
                'affiliate_id' => $this->resolveAffiliate($user, $quote['coupon'], $cookieAffiliateId),
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'total' => $quote['total'],
                'currency' => $item->currency ?? config('lms.currency'),
                'payment_method' => $quote['total'] > 0 ? $method : 'free',
                'installments' => $installments,
                'status' => 'pending',
            ]);

            $order->items()->create([
                'purchasable_type' => $item->getMorphClass(),
                'purchasable_id' => $item->getKey(),
                'title' => $item->title,
                'price' => $quote['subtotal'],
            ]);

            $this->schedulePayments($order, $installments);

            if ($quote['total'] <= 0) {
                $this->markPaid($order->payments()->first(), 'free');
            }

            return $order->fresh(['payments', 'items']);
        });
    }

    private function schedulePayments(Order $order, int $installments): void
    {
        $total = (float) $order->total;
        $part = floor($total / $installments * 100) / 100;
        $interval = (int) config('lms.installment_interval_days', 30);

        for ($i = 1; $i <= $installments; $i++) {
            $amount = $i === $installments ? round($total - $part * ($installments - 1), 2) : $part;
            $order->payments()->create([
                'user_id' => $order->user_id,
                'installment_number' => $i,
                'amount' => $amount,
                'currency' => $order->currency,
                'method' => $order->payment_method,
                'status' => 'due',
                'due_date' => now()->addDays($interval * ($i - 1))->toDateString(),
            ]);
        }
    }

    private function resolveAffiliate(User $user, ?Coupon $coupon, ?int $cookieAffiliateId): ?int
    {
        $id = $coupon?->affiliate_id ?? $user->referred_by ?? $cookieAffiliateId;
        if (! $id || ! feature('affiliates')) {
            return null;
        }
        $affiliate = Affiliate::find($id);

        return $affiliate && $affiliate->status === 'active' && $affiliate->user_id !== $user->id ? $affiliate->id : null;
    }

    /** Bank transfer: the learner uploaded a proof; staff must review it. */
    public function submitTransferProof(Payment $payment, string $receiptPath, ?string $reference): void
    {
        $payment->update([
            'method' => 'bank_transfer',
            'status' => 'pending_review',
            'receipt_path' => $receiptPath,
            'reference' => $reference,
        ]);
    }

    public function markPaid(Payment $payment, ?string $method = null, ?string $reference = null, ?int $reviewerId = null): Payment
    {
        return DB::transaction(function () use ($payment, $method, $reference, $reviewerId) {
            $payment = Payment::lockForUpdate()->find($payment->id);
            if ($payment->status === 'paid') {
                return $payment;
            }

            $payment->update([
                'status' => 'paid',
                'method' => $method ?? $payment->method,
                'reference' => $reference ?? $payment->reference,
                'paid_at' => now(),
                'reviewed_by' => $reviewerId,
                'receipt_number' => 'RCPT-'.now()->format('Y').'-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
            ]);

            $order = $payment->order()->lockForUpdate()->first();
            $paid = (float) $order->payments()->where('status', 'paid')->sum('amount');
            $wasFulfilled = in_array($order->status, ['paid', 'partially_paid'], true);
            $order->amount_paid = $paid;
            $order->status = $paid + 0.001 >= (float) $order->total ? 'paid' : 'partially_paid';
            $order->paid_at = $order->status === 'paid' ? now() : null;
            $order->save();

            if (! $wasFulfilled) {
                $this->fulfill($order);
            }
            $this->recordCommission($order, $payment);

            if ($payment->method !== 'free') {
                $order->user->notify(new GeneralNotification(
                    'تم استلام دفعتك',
                    "تم تأكيد دفعة بقيمة {$payment->amount} {$payment->currency} للطلب {$order->number}. رقم الإيصال: {$payment->receipt_number}",
                    route('student.receipt', $payment),
                    ['database', 'mail', 'whatsapp'],
                ));
            }

            return $payment;
        });
    }

    public function rejectPayment(Payment $payment, ?string $reason, ?int $reviewerId = null): void
    {
        $payment->update(['status' => 'rejected', 'notes' => $reason, 'reviewed_by' => $reviewerId]);
        $payment->user->notify(new GeneralNotification(
            'تعذر تأكيد التحويل البنكي',
            'لم نتمكن من تأكيد إيصال التحويل للطلب '.$payment->order->number.($reason ? ": {$reason}" : '.').' يرجى إعادة رفع الإيصال.',
            route('student.orders.show', $payment->order),
            ['database', 'mail'],
        ));
    }

    /** Grants access for everything in the order. Idempotent. */
    public function fulfill(Order $order): void
    {
        $order->loadMissing('items.purchasable', 'user');
        if ($order->coupon_id) {
            Coupon::whereKey($order->coupon_id)->increment('used_count');
        }

        foreach ($order->items as $item) {
            $product = $item->purchasable;
            if ($product instanceof Course) {
                $this->enroll($order->user, $product, 'purchase', $order->id);
            } elseif ($product instanceof Package) {
                $this->grantPackage($order->user, $product, $order->id);
            }
        }
    }

    public function enroll(User $user, Course $course, string $source = 'manual', ?int $orderId = null, $expiresAt = null): Enrollment
    {
        $enrollment = Enrollment::firstOrNew(['user_id' => $user->id, 'course_id' => $course->id]);
        $expiresAt ??= $course->access_days ? now()->addDays($course->access_days) : null;
        // Never shorten an access window the learner already has.
        if ($enrollment->exists && $enrollment->isActive() && ($enrollment->expires_at === null || ($expiresAt && $enrollment->expires_at->gt($expiresAt)))) {
            $expiresAt = $enrollment->expires_at;
        }
        $enrollment->fill([
            'source' => $source,
            'status' => 'active',
            'order_id' => $orderId ?? $enrollment->order_id,
            'starts_at' => $enrollment->starts_at ?? now(),
            'expires_at' => $expiresAt,
        ])->save();

        $user->notify(new GeneralNotification(
            'تم تفعيل تسجيلك',
            "أصبح بإمكانك الآن الوصول إلى «{$course->title}» من قاعة التعلم.",
            route('learn.course', $course),
            ['database', 'mail', 'whatsapp'],
        ));

        return $enrollment;
    }

    public function grantPackage(User $user, Package $package, ?int $orderId = null): void
    {
        $endsAt = $package->duration_days ? now()->addDays($package->duration_days) : null;

        if ($package->type === 'subscription') {
            $current = Subscription::active()->where('user_id', $user->id)->where('package_id', $package->id)->first();
            if ($current && $package->duration_days) {
                // Renewal extends the current period.
                $current->update(['ends_at' => ($current->ends_at ?? now())->copy()->addDays($package->duration_days)]);
                $endsAt = $current->ends_at;
            } else {
                Subscription::create([
                    'user_id' => $user->id, 'package_id' => $package->id, 'order_id' => $orderId,
                    'status' => 'active', 'starts_at' => now(), 'ends_at' => $endsAt,
                ]);
            }
        }

        foreach ($package->courses as $course) {
            $this->enroll($user, $course, $package->type === 'subscription' ? 'subscription' : 'package', $orderId,
                $endsAt ?? ($course->access_days ? now()->addDays($course->access_days) : null));
        }
    }

    private function recordCommission(Order $order, Payment $payment): void
    {
        if (! $order->affiliate_id || $payment->amount <= 0 || ! feature('affiliates')) {
            return;
        }
        $affiliate = $order->affiliate;
        $amount = round((float) $payment->amount * (float) $affiliate->commission_rate / 100, 2);
        Commission::firstOrCreate(
            ['payment_id' => $payment->id],
            ['affiliate_id' => $affiliate->id, 'order_id' => $order->id, 'amount' => $amount, 'rate' => $affiliate->commission_rate, 'status' => 'pending']
        );
    }

    public function cancelOrder(Order $order, bool $revokeAccess = true): void
    {
        DB::transaction(function () use ($order, $revokeAccess) {
            $order->update(['status' => 'cancelled']);
            $order->payments()->whereIn('status', ['due', 'pending_review', 'failed'])->update(['status' => 'rejected']);
            $order->commissions()->whereIn('status', ['pending', 'approved'])->update(['status' => 'cancelled']);
            if ($revokeAccess) {
                Enrollment::where('order_id', $order->id)->update(['status' => 'cancelled']);
                Subscription::where('order_id', $order->id)->update(['status' => 'cancelled']);
            }
        });
    }
}
