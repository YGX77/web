@extends('layouts.app', ['title' => 'تعيين كلمة مرور جديدة'])
@section('content')
<div class="auth-shell">
    @include('auth._side')
    <div class="auth-main">
        <div class="auth-box">
            <h1>{{ __('تعيين كلمة مرور جديدة') }}</h1>
            <p class="sub">{{ __('اختر كلمة مرور جديدة لحسابك.') }}</p>
            <form method="post" action="{{ route('password.update') }}" class="stack">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div><label for="email">{{ __('البريد الإلكتروني') }}</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required dir="ltr"></div>
                <div><label for="password">{{ __('كلمة المرور الجديدة') }}</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
                <div><label for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
                <button class="btn btn-lg btn-block">{{ __('حفظ') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
