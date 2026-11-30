@extends('layouts.app', ['title' => 'إنشاء حساب'])
@section('content')
<div class="auth-shell">
    @include('auth._side')
    <div class="auth-main">
        <div class="auth-box">
            <h1>{{ __('إنشاء حساب متدرب') }}</h1>
            <p class="sub">{{ __('يستغرق التسجيل أقل من دقيقة.') }}</p>
            <form method="post" action="{{ route('register') }}" class="stack">
                @csrf
                <div @class(['has-error' => $errors->has('name')])><label for="name">{{ __('الاسم الكامل') }}</label><input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"><div class="field-help">{{ __('كما سيظهر في الشهادة.') }}</div>@error('name')<div class="field-error">{{ $message }}</div>@enderror</div>
                <div @class(['has-error' => $errors->has('email')])><label for="email">{{ __('البريد الإلكتروني') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr">@error('email')<div class="field-error">{{ $message }}</div>@enderror</div>
                <div @class(['has-error' => $errors->has('phone')])><label for="phone">{{ __('رقم الهاتف / واتساب') }}</label><input id="phone" type="tel" name="phone" value="{{ old('phone') }}" dir="ltr" placeholder="+9665xxxxxxxx" autocomplete="tel"><div class="field-help">{{ __('لاستقبال إشعارات المحاضرات والأقساط.') }}</div>@error('phone')<div class="field-error">{{ $message }}</div>@enderror</div>
                <div @class(['has-error' => $errors->has('password')])><label for="password">{{ __('كلمة المرور') }}</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password"><div class="field-help">{{ __('8 أحرف على الأقل.') }}</div>@error('password')<div class="field-error">{{ $message }}</div>@enderror</div>
                <div><label for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
                <label class="checkbox"><input type="checkbox" name="terms" value="1" required> {{ __('أوافق على شروط الاستخدام وسياسة الخصوصية') }}</label>
                <button class="btn btn-lg btn-block">{{ __('إنشاء الحساب') }}</button>
            </form>
            <p class="row between"><span class="muted">{{ __('لديك حساب؟') }}</span><a href="{{ route('login') }}"><b>{{ __('تسجيل الدخول') }}</b></a></p>
        </div>
    </div>
</div>
@endsection
