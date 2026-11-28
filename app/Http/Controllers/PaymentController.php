<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\CheckoutService;
use App\Services\Payments\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(private CheckoutService $checkout, private GatewayManager $gateways) {}

    private function own(Request $request, Payment $payment): void
    {
        abort_unless($payment->user_id === $request->user()->id, 403);
    }

    /** Pay a due installment (or retry a failed payment) online. */
    public function pay(Request $request, Payment $payment)
    {
        $this->own($request, $payment);
        abort_unless($payment->isPayable() && $payment->order->status !== 'cancelled', 422);
        $gateway = $request->validate(['gateway' => 'required|string'])['gateway'];

        return redirect()->away($this->gateways->get($gateway)->start($payment));
    }

    public function uploadTransfer(Request $request, Payment $payment)
    {
        $this->own($request, $payment);
        abort_unless($payment->isPayable() && $payment->order->status !== 'cancelled', 422);
        $data = $request->validate([
            'receipt' => 'required|file|mimes:jpg,jpeg,png,pdf,webp|max:8192',
            'reference' => 'nullable|string|max:255',
        ]);
        $path = $request->file('receipt')->store('receipts', 'local');
        $this->checkout->submitTransferProof($payment, $path, $data['reference'] ?? null);

        return back()->with('success', 'تم رفع الإيصال، سيتم تفعيل التسجيل فور مراجعته من الإدارة.');
    }

    public function return(Request $request, Payment $payment, string $gateway)
    {
        $this->own($request, $payment);
        $reference = $this->gateways->get($gateway)->verify($request, $payment);
        if ($reference) {
            $this->checkout->markPaid($payment, $gateway, $reference);

            return redirect()->route('student.orders.show', $payment->order)->with('success', 'تمت عملية الدفع بنجاح!');
        }
        if ($payment->status !== 'paid') {
            $payment->update(['status' => 'failed']);
        }

        return redirect()->route('student.orders.show', $payment->order)->with('error', 'لم تكتمل عملية الدفع. يمكنك المحاولة مرة أخرى.');
    }

    /** Simulated hosted payment page for the sandbox gateway. */
    public function sandbox(Request $request, Payment $payment)
    {
        $this->own($request, $payment);
        abort_unless(array_key_exists('sandbox', $this->gateways->enabled()), 404);

        return view('checkout.sandbox', ['payment' => $payment->load('order'), 'token' => $request->query('token')]);
    }

    /** Server-to-server confirmation (e.g. Stripe "checkout.session.completed"). */
    public function webhook(Request $request, string $gateway)
    {
        if ($gateway === 'stripe') {
            $session = $request->input('data.object', []);
            $payment = Payment::where('gateway_session', $session['id'] ?? null)->first();
            if ($payment && $payment->status !== 'paid') {
                // Never trust the webhook body: re-fetch the session from Stripe.
                $reference = $this->gateways->get('stripe')->verify($request, $payment);
                if ($reference) {
                    $this->checkout->markPaid($payment, 'stripe', $reference);
                }
            }
        } else {
            Log::info("Unhandled payment webhook [$gateway]");
        }

        return response()->json(['ok' => true]);
    }
}
