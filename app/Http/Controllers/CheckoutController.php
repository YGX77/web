<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Package;
use App\Services\AccessService;
use App\Services\CheckoutService;
use App\Services\Payments\GatewayManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout, private GatewayManager $gateways) {}

    private function item(string $type, $id): Model
    {
        $item = $type === 'course' ? Course::published()->findOrFail($id) : Package::published()->findOrFail($id);
        abort_if($item instanceof Package && ! feature($item->type === 'subscription' ? 'subscriptions' : 'packages'), 404);
        abort_if($item->effectivePrice() <= 0 && ! feature('free_enrollment'), 404);

        return $item;
    }

    private function methods(): array
    {
        $methods = collect($this->gateways->enabled())->map(fn ($g) => $g->label())->all();
        if (filled(setting('bank_details')) && feature('bank_transfer')) {
            $methods['bank_transfer'] = 'تحويل بنكي';
        }

        return $methods;
    }

    public function show(Request $request, string $type, $id, AccessService $access)
    {
        $item = $this->item($type, $id);
        if ($item instanceof Course && $access->canAccessCourse($request->user(), $item)) {
            return redirect()->route('learn.course', $item)->with('success', 'أنت مسجل في هذه الدورة بالفعل.');
        }
        if ($item instanceof Course && $item->seatsLeft() === 0) {
            return redirect()->route('courses.show', $item)->with('error', 'اكتمل العدد في هذه الدورة.');
        }
        $quote = $this->checkout->quote($item, $request->query('coupon'), $request->user());

        return view('checkout.show', [
            'item' => $item,
            'type' => $type,
            'quote' => $quote,
            'methods' => $this->methods(),
            'maxInstallments' => $this->checkout->maxInstallments($item),
        ]);
    }

    public function store(Request $request, string $type, $id)
    {
        $item = $this->item($type, $id);
        $methods = $this->methods();
        $quote = $this->checkout->quote($item, $request->input('coupon'), $request->user());
        $data = $request->validate([
            'coupon' => 'nullable|string|max:50',
            'installments' => 'nullable|integer|min:1',
            'method' => $quote['total'] > 0 ? 'required|in:'.implode(',', array_keys($methods)) : 'nullable',
            'terms' => 'accepted',
        ]);

        $order = $this->checkout->createOrder(
            $request->user(), $item, $data['coupon'] ?? null, (int) ($data['installments'] ?? 1),
            $data['method'] ?? 'free', $request->cookie('ref') ? (int) $request->cookie('ref') : null
        );

        if ($order->status === 'paid') {
            return redirect()->route('student.orders.show', $order)->with('success', 'تم التسجيل بنجاح!');
        }

        $payment = $order->payments->first();
        if ($order->payment_method === 'bank_transfer') {
            return redirect()->route('student.orders.show', $order)->with('success', 'تم إنشاء الطلب. يرجى إتمام التحويل ورفع الإيصال.');
        }

        return redirect()->away($this->gateways->get($order->payment_method)->start($payment));
    }
}
