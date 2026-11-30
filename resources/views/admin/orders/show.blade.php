@extends('layouts.admin', ['title' => 'الطلب '.$order->number])
@section('subtitle', $order->created_at->translatedFormat('j F Y، H:i'))
@section('actions')
    <span class="status status-{{ $order->status }}">{{ $order->statusLabel() }}</span>
    <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.index') }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-back']) الطلبات</a>
@endsection
@section('content')
<div class="dash-grid">
    <section class="box">
        <div class="panel-head"><h2>تفاصيل الطلب</h2></div>
        <dl class="fact-list">
            <div><dt>المتدرب</dt><dd><a href="{{ route('admin.resources.edit', ['students', $order->user_id]) }}"><b>{{ $order->user->name }}</b></a><span class="muted small d-block" dir="ltr">{{ $order->user->email }} {{ $order->user->phone }}</span></dd></div>
            <div><dt>البرنامج</dt><dd>{{ $order->items->pluck('title')->join('، ') }}</dd></div>
            <div><dt>السعر</dt><dd class="num">{{ money($order->subtotal, $order->currency) }}</dd></div>
            <div><dt>الخصم</dt><dd class="num">{{ money($order->discount, $order->currency) }} @if($order->coupon)<span class="pill pill-type">{{ $order->coupon->code }}</span>@endif</dd></div>
            <div><dt>الإجمالي</dt><dd class="num"><b>{{ money($order->total, $order->currency) }}</b></dd></div>
            <div><dt>المدفوع</dt><dd class="num">{{ money($order->amount_paid, $order->currency) }}</dd></div>
            <div><dt>المتبقي</dt><dd class="num">{{ money($order->balanceDue(), $order->currency) }}</dd></div>
            @if($order->affiliate)<div><dt>المسوق</dt><dd>{{ $order->affiliate->user->name }} ({{ $order->affiliate->code }}) — العمولات: {{ money($order->commissions->sum('amount')) }}</dd></div>@endif
            @if($order->notes)<div><dt>ملاحظات</dt><dd>{{ $order->notes }}</dd></div>@endif
        </dl>
    </section>
    <section class="box">
        <div class="panel-head"><h2>الوصول الممنوح</h2></div>
        @forelse($order->enrollments as $e)
            <div class="row between" style="padding:8px 0;border-top:1px solid var(--line)"><b>{{ $e->course->title }}</b><span><span class="status status-{{ $e->status }}">{{ $e->statusLabel() }}</span> @if($e->expires_at)<span class="muted small">حتى {{ $e->expires_at->format('Y-m-d') }}</span>@endif</span></div>
        @empty
            <p class="muted">لم يُفعَّل الوصول بعد (بانتظار الدفع).</p>
        @endforelse
        @if($order->status !== 'cancelled')
            <form method="post" action="{{ route('admin.orders.cancel', $order) }}" class="form-actions" style="justify-content:space-between">@csrf
                <label class="checkbox"><input type="checkbox" name="revoke" value="1" checked> إلغاء الوصول المرتبط</label>
                <button class="btn btn-danger btn-sm" data-confirm="إلغاء هذا الطلب؟ سيتوقف الوصول المرتبط به إن اخترت ذلك.">إلغاء الطلب</button>
            </form>
        @endif
    </section>
</div>

<section class="data-card">
    <div class="toolbar"><h2 class="h3" style="margin:0">الدفعات</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>المبلغ</th><th>الاستحقاق</th><th>الطريقة</th><th>المرجع</th><th>الحالة</th><th>الإيصال</th><th>إجراء</th></tr></thead>
        <tbody>@foreach($order->payments as $p)
            <tr>
                <td class="num">{{ $p->installment_number }}</td><td class="num">{{ money($p->amount, $p->currency) }}</td><td class="muted">{{ $p->due_date?->format('Y-m-d') }}</td>
                <td>{{ $p->methodLabel() }}</td><td>{{ $p->reference }}</td>
                <td><span class="status status-{{ $p->status }}">{{ $p->statusLabel() }}</span>@if($p->notes)<div class="small muted">{{ $p->notes }}</div>@endif</td>
                <td>
                    @if($p->receipt_path)<a class="row-action" href="{{ route('admin.payments.receipt-file', $p) }}" target="_blank">@include('partials.icon', ['name' => 'file']) إيصال التحويل</a>@endif
                    @if($p->status === 'paid')<a class="row-action" href="{{ route('student.receipt', $p) }}" target="_blank">{{ $p->receipt_number }}</a>@endif
                </td>
                <td>
                    @if($p->status !== 'paid' && $order->status !== 'cancelled')
                        <div class="stack" style="--gap:8px">
                            <form method="post" action="{{ route('admin.payments.approve', $p) }}" class="row" style="flex-wrap:nowrap">@csrf<input type="text" name="reference" placeholder="مرجع" aria-label="مرجع الدفع" style="width:120px"><button class="btn btn-sm btn-navy" data-confirm="تأكيد استلام هذه الدفعة؟">تأكيد الدفع</button></form>
                            @if($p->status === 'pending_review')
                                <form method="post" action="{{ route('admin.payments.reject', $p) }}" class="row" style="flex-wrap:nowrap">@csrf<input type="text" name="reason" placeholder="سبب الرفض" aria-label="سبب الرفض" style="width:160px"><button class="btn btn-sm btn-danger" data-confirm="رفض هذا التحويل؟">رفض</button></form>
                            @endif
                        </div>
                    @endif
                </td>
            </tr>
        @endforeach</tbody>
    </table></div>
</section>
@endsection
