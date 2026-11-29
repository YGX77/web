@extends('layouts.app', ['title' => 'شهادة: '.$certificate->recipient_name])
@section('content')
<p class="no-print row"><button class="btn" onclick="window.print()">طباعة / حفظ PDF</button> <a href="{{ route('certificates.verify', ['code' => $certificate->code]) }}">صفحة التحقق</a></p>
@if(! $certificate->isValid())<div class="alert error">هذه الشهادة ملغاة.</div>@endif
<div class="certificate">
    <img class="cert-logo" src="{{ asset('images/logo.png') }}" alt="{{ setting('site_name', config('app.name')) }}">
    <h1>شهادة إتمام</h1>
    <p>يشهد المعهد بأن</p>
    <div class="name">{{ $certificate->recipient_name }}</div>
    <p>قد أتم بنجاح متطلبات</p>
    <h2>{{ $certificate->title }}</h2>
    @if($certificate->grade)<p>بتقدير: <b>{{ $certificate->grade }}</b></p>@endif
    @if($certificate->hours)<p>بإجمالي {{ $certificate->hours }} ساعة تدريبية</p>@endif
    <p>تاريخ الإصدار: {{ $certificate->issued_at->format('Y-m-d') }}</p>
    <div class="row between" style="margin-top:40px">
        <div>{{ setting('founder_name', 'الدكتور أحمد جاد أبو الوفا') }}<br><span class="muted">{{ setting('founder_title') }}</span></div>
        <div dir="ltr" class="small">Verification code: <b>{{ $certificate->code }}</b><br>{{ route('certificates.verify', ['code' => $certificate->code]) }}</div>
    </div>
</div>
@endsection
