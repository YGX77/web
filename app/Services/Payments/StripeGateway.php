<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Stripe Checkout (hosted payment page) through the REST API — no SDK needed. */
class StripeGateway implements PaymentGateway
{
    private const API = 'https://api.stripe.com/v1';

    public function name(): string
    {
        return 'stripe';
    }

    public function label(): string
    {
        return 'بطاقة بنكية (Visa / MasterCard)';
    }

    private function client()
    {
        $secret = config('services.stripe.secret');
        if (! $secret) {
            throw new RuntimeException('Stripe is not configured (STRIPE_SECRET).');
        }

        return Http::withToken($secret)->asForm()->timeout(20);
    }

    public function start(Payment $payment): string
    {
        $order = $payment->order;
        $response = $this->client()->post(self::API.'/checkout/sessions', [
            'mode' => 'payment',
            'client_reference_id' => (string) $payment->id,
            'customer_email' => $payment->user->email,
            'line_items[0][quantity]' => 1,
            'line_items[0][price_data][currency]' => strtolower($payment->currency),
            'line_items[0][price_data][unit_amount]' => (int) round($payment->amount * 100),
            'line_items[0][price_data][product_data][name]' => $order->items->first()?->title.' — '.$order->number,
            'success_url' => route('payments.return', ['payment' => $payment, 'gateway' => 'stripe']).'&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('student.orders.show', $order),
            'metadata[payment_id]' => $payment->id,
        ])->throw()->json();

        $payment->update(['gateway_session' => $response['id'], 'method' => $this->name()]);

        return $response['url'];
    }

    public function verify(Request $request, Payment $payment): ?string
    {
        if (! $payment->gateway_session) {
            return null;
        }
        $session = $this->client()->get(self::API.'/checkout/sessions/'.$payment->gateway_session)->throw()->json();

        return ($session['payment_status'] ?? null) === 'paid' ? ($session['payment_intent'] ?? $session['id']) : null;
    }
}
