@extends('layouts.app', ['title' => 'بوابة الدفع التجريبية'])
@section('content')
<div class="box auth-box stack">
    <h1>بوابة دفع تجريبية</h1>
    <div class="alert info">هذه صفحة محاكاة لبيئة التطوير فقط ولا يتم خصم أي مبلغ.</div>
    <p>الطلب: <b>{{ $payment->order->number }}</b> — الدفعة {{ $payment->installment_number }}</p>
    <p>المبلغ: <b>{{ money($payment->amount, $payment->currency) }}</b></p>
    <div class="row">
        <a class="btn" href="{{ route('payments.return', ['payment' => $payment, 'gateway' => 'sandbox', 'token' => $token, 'result' => 'success']) }}">محاكاة دفع ناجح</a>
        <a class="btn btn-danger" href="{{ route('payments.return', ['payment' => $payment, 'gateway' => 'sandbox', 'token' => $token, 'result' => 'fail']) }}">محاكاة فشل الدفع</a>
    </div>
</div>
@endsection
