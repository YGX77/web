@extends('layouts.app', ['title' => 'التحقق بخطوتين'])
@section('content')
<div class="auth-shell">
    @include('auth._side')
    <div class="auth-main">
        <div class="auth-box">
            <div id="otp-step" class="stack">
                <h1>{{ __('التحقق بخطوتين') }}</h1>
                <p class="sub">{{ __('أدخل الرمز المكوّن من 6 أرقام من تطبيق المصادقة على هاتفك.') }}</p>
                <form method="post" action="{{ route('two-factor.verify') }}" class="stack">
                    @csrf
                    <div @class(['has-error' => $errors->has('code')])>
                        <label for="code">{{ __('رمز التحقق') }}</label>
                        <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="123456" dir="ltr" required autofocus class="otp-input">
                    </div>
                    <button class="btn btn-lg btn-block">{{ __('تحقق ودخول') }}</button>
                </form>
                <button type="button" class="link" onclick="document.getElementById('otp-step').hidden=true;document.getElementById('recovery-step').hidden=false">{{ __('فقدت هاتفك؟ استخدم رمز استرداد') }}</button>
            </div>
            <div id="recovery-step" class="stack" hidden>
                <h1>{{ __('رمز الاسترداد') }}</h1>
                <p class="sub">{{ __('أدخل أحد رموز الاسترداد التي حفظتها عند تفعيل التحقق بخطوتين.') }}</p>
                <form method="post" action="{{ route('two-factor.verify') }}" class="stack">
                    @csrf
                    <div><label for="recovery_code">{{ __('رمز الاسترداد') }}</label><input id="recovery_code" type="text" name="recovery_code" placeholder="XXXXX-XXXXX" dir="ltr" required autocomplete="off"></div>
                    <button class="btn btn-lg btn-block">{{ __('دخول برمز الاسترداد') }}</button>
                </form>
                <p class="small muted">{{ __('لا تملك رمز استرداد؟ تواصل مع إدارة المنصة لإلغاء التحقق بخطوتين لحسابك.') }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
