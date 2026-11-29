<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\GatewayManager;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return view('student.orders', [
            'orders' => $request->user()->orders()->with(['items', 'payments'])->latest()->get(),
            'subscriptions' => $request->user()->subscriptions()->with('package')->latest()->get(),
        ]);
    }

    public function show(Request $request, Order $order, GatewayManager $gateways)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load(['items.purchasable', 'payments', 'coupon']);

        return view('student.order', [
            'order' => $order,
            'gateways' => collect($gateways->enabled())->map->label()->all(),
            'bankDetails' => feature('bank_transfer') ? setting('bank_details') : null,
        ]);
    }

    public function receipt(Request $request, Payment $payment)
    {
        abort_unless($payment->user_id === $request->user()->id || $request->user()->can('orders.manage'), 404);
        abort_unless($payment->status === 'paid', 404);

        return view('student.receipt', ['payment' => $payment->load('order.items', 'order.user')]);
    }
}
