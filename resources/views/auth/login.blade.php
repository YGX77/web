@extends('layouts.app', ['title' => 'تسجيل الدخول'])
@section('content')
<div class="auth-shell">
    @include('auth._side')
    <div class="auth-main">
        <div class="auth-box">
            <h1>{{ __('تسجيل الدخول') }}</h1>
            <p class="sub">{{ __('أهلاً بعودتك. أدخل بيانات حسابك للمتابعة.') }}</p>
            <form method="post" action="{{ route('login') }}" class="stack">
                @csrf
                <div @class(['has-error' => $errors->has('email')])><label for="email">{{ __('البريد الإلكتروني') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" dir="ltr"></div>
                <div><label for="password">{{ __('كلمة المرور') }}</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
                <div class="row between">
                    <label class="checkbox"><input type="checkbox" name="remember" value="1"> {{ __('تذكرني') }}</label>
                    @feature('password_reset')<a href="{{ route('password.request') }}" class="small">{{ __('نسيت كلمة المرور؟') }}</a>@endfeature
                </div>
                <button class="btn btn-lg btn-block">{{ __('دخول') }}</button>
            </form>
            @feature('registration')<p class="row between"><span class="muted">{{ __('ليس لديك حساب؟') }}</span><a href="{{ route('register') }}"><b>{{ __('إنشاء حساب جديد') }}</b></a></p>@endfeature
        </div>
    </div>
</div>
@endsection
