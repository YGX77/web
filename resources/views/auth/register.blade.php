@extends('layouts.app', ['title' => 'إنشاء حساب'])
@section('content')
<div class="box auth-box">
    <h1>إنشاء حساب متدرب</h1>
    <form method="post" action="{{ route('register') }}" class="stack">
        @csrf
        <div><label>الاسم الكامل (كما سيظهر في الشهادة)</label><input type="text" name="name" value="{{ old('name') }}" required></div>
        <div><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email') }}" required></div>
        <div><label>رقم الهاتف / واتساب (لاستقبال الإشعارات)</label><input type="tel" name="phone" value="{{ old('phone') }}" dir="ltr" placeholder="+9665xxxxxxxx"></div>
        <div><label>كلمة المرور</label><input type="password" name="password" required minlength="8"></div>
        <div><label>تأكيد كلمة المرور</label><input type="password" name="password_confirmation" required></div>
        <label class="checkbox"><input type="checkbox" name="terms" value="1" required> أوافق على شروط الاستخدام وسياسة الخصوصية</label>
        <button class="btn btn-block">إنشاء الحساب</button>
    </form>
    <p>لديك حساب؟ <a href="{{ route('login') }}">تسجيل الدخول</a></p>
</div>
@endsection
