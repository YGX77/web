@extends('layouts.app', ['title' => 'تسجيل الدخول'])
@section('content')
<div class="box auth-box">
    <h1>تسجيل الدخول</h1>
    <form method="post" action="{{ route('login') }}" class="stack">
        @csrf
        <div><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email') }}" required autofocus></div>
        <div><label>كلمة المرور</label><input type="password" name="password" required></div>
        <label class="checkbox"><input type="checkbox" name="remember" value="1"> تذكرني</label>
        <button class="btn btn-block">دخول</button>
    </form>
    <p class="row between">@feature('password_reset')<a href="{{ route('password.request') }}">نسيت كلمة المرور؟</a>@endfeature @feature('registration')<a href="{{ route('register') }}">إنشاء حساب جديد</a>@endfeature</p>
</div>
@endsection
