<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Test gateway that simulates an online payment page. Use it for development and
 * acceptance testing only — remove "sandbox" from PAYMENT_GATEWAYS in production.
 */
class SandboxGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'sandbox';
    }

    public function label(): string
    {
        return 'بوابة دفع تجريبية';
    }

    public function start(Payment $payment): string
    {
        $token = Str::random(32);
        $payment->update(['gateway_session' => $token, 'method' => $this->name()]);

        return route('payments.sandbox', ['payment' => $payment, 'token' => $token]);
    }

    public function verify(Request $request, Payment $payment): ?string
    {
        if ($request->input('token') !== $payment->gateway_session || $request->input('result') !== 'success') {
            return null;
        }

        return 'SANDBOX-'.strtoupper(Str::random(10));
    }
}
