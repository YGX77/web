<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    public function label(): string;

    /** Starts a payment and returns the URL the learner must be redirected to. */
    public function start(Payment $payment): string;

    /** Verifies the payment after the learner returns. Returns the transaction reference when paid. */
    public function verify(Request $request, Payment $payment): ?string;
}
