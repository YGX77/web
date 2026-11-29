@extends('layouts.app', ['title' => 'إيصال '.$payment->receipt_number])
@section('content')
<p class="no-print"><button class="btn" onclick="window.print()">طباعة / حفظ PDF</button></p>
<div class="receipt stack">
    <div class="row between"><h1>إيصال دفع</h1><img class="cert-logo" src="{{ asset('images/logo.png') }}" alt="{{ setting('site_name', config('app.name')) }}"></div>
    <table>
        <tr><th>رقم الإيصال</th><td>{{ $payment->receipt_number }}</td></tr>
        <tr><th>رقم الطلب</th><td>{{ $payment->order->number }}</td></tr>
        <tr><th>المتدرب</th><td>{{ $payment->order->user->name }} — {{ $payment->order->user->email }}</td></tr>
        <tr><th>البرنامج</th><td>{{ $payment->order->items->pluck('title')->join('، ') }}</td></tr>
        <tr><th>الدفعة</th><td>{{ $payment->installment_number }} من {{ $payment->order->installments }}</td></tr>
        <tr><th>المبلغ</th><td><b>{{ money($payment->amount, $payment->currency) }}</b></td></tr>
        <tr><th>وسيلة الدفع</th><td>{{ $payment->methodLabel() }} @if($payment->reference)({{ $payment->reference }})@endif</td></tr>
        <tr><th>تاريخ الدفع</th><td>{{ $payment->paid_at->format('Y-m-d H:i') }}</td></tr>
        <tr><th>إجمالي الطلب / المدفوع</th><td>{{ money($payment->order->total, $payment->order->currency) }} / {{ money($payment->order->amount_paid, $payment->order->currency) }}</td></tr>
    </table>
    <p class="muted small">هذا إيصال إلكتروني صادر عن المنصة ولا يحتاج إلى توقيع.</p>
</div>
@endsection
