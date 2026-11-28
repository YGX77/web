@extends('layouts.app', ['title' => 'تعيين كلمة مرور جديدة'])
@section('content')
<div class="box auth-box">
    <h1>تعيين كلمة مرور جديدة</h1>
    <form method="post" action="{{ route('password.update') }}" class="stack">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email', $email) }}" required></div>
        <div><label>كلمة المرور الجديدة</label><input type="password" name="password" required minlength="8"></div>
        <div><label>تأكيد كلمة المرور</label><input type="password" name="password_confirmation" required></div>
        <button class="btn btn-block">حفظ</button>
    </form>
</div>
@endsection
