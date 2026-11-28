@extends('layouts.app', ['title' => 'استعادة كلمة المرور'])
@section('content')
<div class="box auth-box">
    <h1>استعادة كلمة المرور</h1>
    <form method="post" action="{{ route('password.email') }}" class="stack">
        @csrf
        <div><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email') }}" required></div>
        <button class="btn btn-block">إرسال رابط الاستعادة</button>
    </form>
</div>
@endsection
