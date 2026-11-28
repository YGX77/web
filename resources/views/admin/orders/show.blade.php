@extends('layouts.admin', ['title' => 'الطلب '.$order->number])
@section('content')
<p><a href="{{ route('admin.orders.index') }}">← الطلبات</a></p>
<div class="grid-2">
    <div class="box stack">
        <div>المتدرب: <a href="{{ route('admin.resources.edit', ['students', $order->user_id]) }}">{{ $order->user->name }}</a> — {{ $order->user->email }} {{ $order->user->phone }}</div>
        <div>البرنامج: {{ $order->items->pluck('title')->join('، ') }}</div>
        <div>السعر: {{ money($order->subtotal, $order->currency) }} · الخصم: {{ money($order->discount, $order->currency) }} @if($order->coupon)({{ $order->coupon->code }})@endif · <b>الإجمالي: {{ money($order->total, $order->currency) }}</b></div>
        <div>المدفوع: {{ money($order->amount_paid, $order->currency) }} · المتبقي: {{ money($order->balanceDue(), $order->currency) }}</div>
        <div>الحالة: <span class="status status-{{ $order->status }}">{{ $order->statusLabel() }}</span></div>
        @if($order->affiliate)<div>المسوق: {{ $order->affiliate->user->name }} ({{ $order->affiliate->code }}) — العمولات: {{ money($order->commissions->sum('amount')) }}</div>@endif
        @if($order->notes)<div>ملاحظات: {{ $order->notes }}</div>@endif
    </div>
    <div class="box stack">
        <h3>الوصول الممنوح</h3>
        @forelse($order->enrollments as $e)<div>{{ $e->course->title }} — <span class="status status-{{ $e->status }}">{{ $e->statusLabel() }}</span> @if($e->expires_at) حتى {{ $e->expires_at->format('Y-m-d') }} @endif</div>
        @empty <div class="muted">لم يُفعَّل الوصول بعد (بانتظار الدفع).</div> @endforelse
        @if($order->status !== 'cancelled')
            <form method="post" action="{{ route('admin.orders.cancel', $order) }}">@csrf
                <label class="checkbox"><input type="checkbox" name="revoke" value="1" checked> إلغاء الوصول المرتبط</label>
                <button class="btn btn-danger btn-sm" data-confirm="إلغاء الطلب؟">إلغاء الطلب</button>
            </form>
        @endif
    </div>
</div>

<h2 class="section">الدفعات</h2>
<div class="table-wrap"><table>
    <tr><th>#</th><th>المبلغ</th><th>الاستحقاق</th><th>الطريقة</th><th>المرجع</th><th>الحالة</th><th>الإيصال</th><th>إجراء</th></tr>
    @foreach($order->payments as $p)
        <tr>
            <td>{{ $p->installment_number }}</td><td>{{ money($p->amount, $p->currency) }}</td><td>{{ $p->due_date?->format('Y-m-d') }}</td>
            <td>{{ $p->methodLabel() }}</td><td>{{ $p->reference }}</td>
            <td><span class="status status-{{ $p->status }}">{{ $p->statusLabel() }}</span>@if($p->notes)<div class="small muted">{{ $p->notes }}</div>@endif</td>
            <td>
                @if($p->receipt_path)<a href="{{ route('admin.payments.receipt-file', $p) }}" target="_blank">إيصال التحويل</a>@endif
                @if($p->status === 'paid')<a href="{{ route('student.receipt', $p) }}" target="_blank">{{ $p->receipt_number }}</a>@endif
            </td>
            <td>
                @if($p->status !== 'paid' && $order->status !== 'cancelled')
                    <form method="post" action="{{ route('admin.payments.approve', $p) }}" class="row">@csrf<input type="text" name="reference" placeholder="مرجع" style="width:120px"><button class="btn btn-sm" data-confirm="تأكيد استلام الدفعة؟">تأكيد الدفع</button></form>
                    @if($p->status === 'pending_review')
                        <form method="post" action="{{ route('admin.payments.reject', $p) }}" class="row">@csrf<input type="text" name="reason" placeholder="سبب الرفض" style="width:160px"><button class="btn btn-sm btn-danger">رفض</button></form>
                    @endif
                @endif
            </td>
        </tr>
    @endforeach
</table></div>
@endsection
