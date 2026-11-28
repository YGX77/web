@extends('layouts.app', ['title' => 'التحقق من الشهادات'])
@section('content')
<div class="box auth-box" style="max-width:640px">
    <h1>التحقق من صحة الشهادات</h1>
    <p class="muted">أدخل رمز التحقق المطبوع على الشهادة (مثال: JAD-AB12-CD34).</p>
    <form class="row"><input type="text" name="code" value="{{ $code }}" placeholder="رمز التحقق" dir="ltr" style="flex:1" required><button class="btn">تحقق</button></form>
    @if($code)
        <div class="section">
            @if(! $certificate)
                <div class="alert error">لم يتم العثور على شهادة بهذا الرمز.</div>
            @elseif(! $certificate->isValid())
                <div class="alert error">هذه الشهادة ملغاة{{ $certificate->revoke_reason ? ': '.$certificate->revoke_reason : '' }}.</div>
            @else
                <div class="alert success">✔ شهادة صحيحة وصادرة عن {{ setting('site_name', config('app.name')) }}</div>
                <table>
                    <tr><th>الاسم</th><td>{{ $certificate->recipient_name }}</td></tr>
                    <tr><th>البرنامج</th><td>{{ $certificate->title }}</td></tr>
                    @if($certificate->grade)<tr><th>التقدير</th><td>{{ $certificate->grade }}</td></tr>@endif
                    <tr><th>تاريخ الإصدار</th><td>{{ $certificate->issued_at->format('Y-m-d') }}</td></tr>
                </table>
                <p><a href="{{ route('certificates.show', $certificate->code) }}">عرض الشهادة</a></p>
            @endif
        </div>
    @endif
</div>
@endsection
