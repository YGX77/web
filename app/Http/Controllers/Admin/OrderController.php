<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function __construct(private CheckoutService $checkout) {}

    public function index(Request $request)
    {
        $orders = Order::with(['user', 'items'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->method, fn ($q, $m) => $q->where('payment_method', $m))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('number', 'like', "%$term%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$term%")->orWhere('email', 'like', "%$term%"))))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.purchasable', 'payments', 'coupon', 'affiliate.user', 'enrollments.course', 'commissions']);

        return view('admin.orders.show', compact('order'));
    }

    /** Manual registration: staff creates an order for a learner (cash, transfer received offline, scholarship ...). */
    public function create()
    {
        return view('admin.orders.create', [
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'courses' => Course::orderBy('title')->get(['id', 'title', 'price', 'sale_price', 'max_installments', 'allow_installments']),
            'packages' => Package::orderBy('title')->get(['id', 'title', 'price', 'sale_price']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'item' => ['required', 'regex:/^(course|package):\d+$/'],
            'coupon' => 'nullable|string',
            'installments' => 'nullable|integer|min:1|max:24',
            'mark_paid' => 'nullable|in:none,first,all',
            'reference' => 'nullable|max:255',
            'notes' => 'nullable',
        ]);
        [$type, $id] = explode(':', $data['item']);
        $item = $type === 'course' ? Course::findOrFail($id) : Package::findOrFail($id);
        $user = User::findOrFail($data['user_id']);

        // Staff may split into installments even when the public offer does not.
        $item->allow_installments = true;
        $item->max_installments = max((int) $item->max_installments, (int) ($data['installments'] ?? 1));

        $order = $this->checkout->createOrder($user, $item, $data['coupon'] ?? null, (int) ($data['installments'] ?? 1), 'manual');
        $order->update(['notes' => $data['notes'] ?? null]);

        $mark = $data['mark_paid'] ?? 'none';
        if ($order->status === 'pending' && $mark !== 'none') {
            $payments = $mark === 'all' ? $order->payments : $order->payments->take(1);
            foreach ($payments as $payment) {
                $this->checkout->markPaid($payment, 'manual', $data['reference'] ?? null, $request->user()->id);
            }
        }
        ActivityLog::record('order:manual', $order);

        return redirect()->route('admin.orders.show', $order)->with('success', 'تم إنشاء الطلب.');
    }

    public function cancel(Request $request, Order $order)
    {
        $this->checkout->cancelOrder($order, $request->boolean('revoke', true));
        ActivityLog::record('order:cancel', $order);

        return back()->with('success', 'تم إلغاء الطلب.');
    }

    public function payments(Request $request)
    {
        $payments = Payment::with('order.user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 ELSE 1 END"))
            ->when($request->method, fn ($q, $m) => $q->where('method', $m))
            ->when($request->overdue, fn ($q) => $q->where('status', 'due')->where('due_date', '<', today()))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.orders.payments', compact('payments'));
    }

    public function approve(Request $request, Payment $payment)
    {
        $request->validate(['reference' => 'nullable|max:255']);
        abort_if($payment->status === 'paid', 422, 'الدفعة مؤكدة مسبقاً.');
        $this->checkout->markPaid($payment, $payment->method === 'bank_transfer' ? 'bank_transfer' : 'manual', $request->reference, $request->user()->id);
        ActivityLog::record('payment:approve', $payment);

        return back()->with('success', 'تم تأكيد الدفعة وتفعيل الوصول.');
    }

    public function reject(Request $request, Payment $payment)
    {
        $request->validate(['reason' => 'nullable|max:500']);
        $this->checkout->rejectPayment($payment, $request->reason, $request->user()->id);
        ActivityLog::record('payment:reject', $payment);

        return back()->with('success', 'تم رفض الإيصال وإشعار المتدرب.');
    }

    public function receiptFile(Payment $payment)
    {
        abort_unless($payment->receipt_path && Storage::disk('local')->exists($payment->receipt_path), 404);

        return Storage::disk('local')->response($payment->receipt_path);
    }
}
