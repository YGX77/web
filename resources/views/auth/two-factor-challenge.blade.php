@extends('layouts.app', ['title' => 'التحقق بخطوتين'])
@section('content')
<div class="box auth-box stack">
    <h1>التحقق بخطوتين</h1>
    <div id="otp-step" class="stack">
        <p class="muted" style="text-align:center">أدخل الرمز المكوّن من 6 أرقام من تطبيق المصادقة على هاتفك.</p>
        <form method="post" action="{{ route('two-factor.challenge') }}" class="stack">
            @csrf
            <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="123456" dir="ltr" required autofocus class="otp-input">
            <button class="btn btn-block">تحقق ودخول</button>
        </form>
        <button type="button" class="link" onclick="document.getElementById('otp-step').hidden=true;document.getElementById('recovery-step').hidden=false">فقدت هاتفك؟ استخدم رمز استرداد</button>
    </div>
    <div id="recovery-step" class="stack" hidden>
        <p class="muted" style="text-align:center">أدخل أحد رموز الاسترداد التي حفظتها عند التفعيل.</p>
        <form method="post" action="{{ route('two-factor.challenge') }}" class="stack">
            @csrf
            <input type="text" name="recovery_code" placeholder="XXXXX-XXXXX" dir="ltr" required autocomplete="off">
            <button class="btn btn-block">دخول برمز الاسترداد</button>
        </form>
        <p class="small muted">لا تملك رمز استرداد؟ تواصل مع إدارة المنصة لإلغاء التحقق بخطوتين لحسابك.</p>
    </div>
</div>
@endsection
