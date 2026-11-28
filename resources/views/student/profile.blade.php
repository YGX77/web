@extends('layouts.app', ['title' => 'الملف الشخصي'])
@section('student')
<h1>الملف الشخصي</h1>
<div class="grid-2">
    <form method="post" action="{{ route('student.profile.update') }}" enctype="multipart/form-data" class="box stack">
        @csrf @method('put')
        <div><label>الاسم الكامل (يظهر على الشهادات)</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required></div>
        <div><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
        <div><label>الهاتف / واتساب</label><input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" dir="ltr"></div>
        <div><label>الصورة</label><input type="file" name="avatar" accept="image/*"></div>
        <button class="btn">حفظ</button>
    </form>
    <form method="post" action="{{ route('student.password') }}" class="box stack">
        @csrf @method('put')
        <h3>تغيير كلمة المرور</h3>
        <div><label>كلمة المرور الحالية</label><input type="password" name="current_password" required></div>
        <div><label>كلمة المرور الجديدة</label><input type="password" name="password" required minlength="8"></div>
        <div><label>تأكيد كلمة المرور</label><input type="password" name="password_confirmation" required></div>
        <button class="btn">تغيير</button>
    </form>
</div>
@endsection
