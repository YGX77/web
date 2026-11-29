@extends('layouts.app', ['title' => 'استعادة كلمة المرور'])
@section('content')
<div class="auth-shell">
    @include('auth._side')
    <div class="auth-main">
        <div class="auth-box">
            <h1>{{ __('استعادة كلمة المرور') }}</h1>
            <p class="sub">{{ __('أدخل بريدك وسنرسل لك رابطاً لتعيين كلمة مرور جديدة.') }}</p>
            <form method="post" action="{{ route('password.email') }}" class="stack">
                @csrf
                <div><label for="email">{{ __('البريد الإلكتروني') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr"></div>
                <button class="btn btn-lg btn-block">{{ __('إرسال رابط الاستعادة') }}</button>
            </form>
            <p class="row between"><a href="{{ route('login') }}">{{ __('العودة لتسجيل الدخول') }}</a></p>
        </div>
    </div>
</div>
@endsection
