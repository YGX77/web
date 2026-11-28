@extends('layouts.app', ['title' => 'الطلب '.$order->number])
@section('student')
<h1>الطلب {{ $order->number }}</h1>
<div class="box stack">
    <div>البرنامج: <b>{{ $order->items->pluck('title')->join('، ') }}</b></div>
    <div>الإجمالي: {{ money($order->total, $order->currency) }} @if($order->discount > 0)(خصم {{ money($order->discount, $order->currency) }} {{ $order->coupon ? '— '.$order->coupon->code : '' }})@endif</div>
    <div>المدفوع: {{ money($order->amount_paid, $order->currency) }} · المتبقي: {{ money($order->balanceDue(), $order->currency) }}</div>
    <div>الحالة: <span class="status status-{{ $order->status }}">{{ $order->statusLabel() }}</span></div>
    @if(in_array($order->status, ['paid', 'partially_paid']))
        @foreach($order->items as $item)
            @if($item->purchasable instanceof \App\Models\Course)<a class="btn" href="{{ route('learn.course', $item->purchasable) }}">الدخول إلى {{ $item->title }}</a>@endif
        @endforeach
    @endif
</div>

<h2 class="section">الدفعات</h2>
@foreach($order->payments as $payment)
    <div class="box stack" style="margin-bottom:12px">
        <div class="row between">
            <b>{{ $order->installments > 1 ? 'القسط '.$payment->installment_number.' من '.$order->installments : 'الدفعة' }} — {{ money($payment->amount, $payment->currency) }}</b>
            <span class="status status-{{ $payment->status }}">{{ $payment->statusLabel() }}</span>
        </div>
        <div class="small muted">تاريخ الاستحقاق: {{ $payment->due_date?->format('Y-m-d') }} @if($payment->paid_at) · دُفعت في {{ $payment->paid_at->format('Y-m-d') }} عبر {{ $payment->methodLabel() }} @endif</div>
        @if($payment->status === 'rejected' && $payment->notes)<div class="alert error">سبب الرفض: {{ $payment->notes }}</div>@endif
        @if($payment->status === 'paid')<a href="{{ route('student.receipt', $payment) }}">عرض الإيصال ({{ $payment->receipt_number }})</a>@endif
        @if($payment->status === 'pending_review')<div class="alert info">تم استلام إيصال التحويل وهو قيد المراجعة.</div>@endif

        @if($payment->isPayable() && $order->status !== 'cancelled' && ($payment->installment_number === 1 || $order->status === 'partially_paid'))
            <div class="grid-2">
                @if($gateways)
                    <form method="post" action="{{ route('payments.pay', $payment) }}" class="stack">
                        @csrf
                        <label>الدفع الإلكتروني</label>
                        <select name="gateway">@foreach($gateways as $key => $label)<option value="{{ $key }}" @selected($order->payment_method === $key)>{{ $label }}</option>@endforeach</select>
                        <button class="btn">ادفع الآن</button>
                    </form>
                @endif
                @if($bankDetails)
                    <form method="post" action="{{ route('payments.transfer', $payment) }}" enctype="multipart/form-data" class="stack">
                        @csrf
                        <label>التحويل البنكي</label>
                        <div class="box small">{!! nl2br(e($bankDetails)) !!}<br>يرجى كتابة رقم الطلب <b>{{ $order->number }}</b> في ملاحظة التحويل.</div>
                        <input type="text" name="reference" placeholder="رقم العملية / المرجع (اختياري)">
                        <input type="file" name="receipt" accept="image/*,application/pdf" required>
                        <button class="btn btn-outline">رفع إيصال التحويل</button>
                    </form>
                @endif
            </div>
        @endif
    </div>
@endforeach
@endsection
