@extends('layouts.admin', ['title' => 'تسجيل يدوي / إنشاء طلب'])
@section('content')
<p class="muted">استخدم هذا النموذج لتسجيل متدرب دفع نقداً أو بتحويل خارج المنصة، أو لمنح منحة (استخدم كوبون 100%)، أو لتقسيط خاص.</p>
<form method="post" action="{{ route('admin.orders.store') }}" class="box form-grid">
    @csrf
    <div><label>المتدرب</label><select name="user_id" required><option value="">—</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected(old('user_id', request('user_id')) == $u->id)>{{ $u->name }} — {{ $u->email }}</option>@endforeach</select>
        <div class="field-help">غير موجود؟ <a href="{{ route('admin.resources.create', 'students') }}">أنشئ حساباً أولاً</a></div></div>
    <div><label>الدورة / الباقة</label><select name="item" required>
        <optgroup label="الدورات">@foreach($courses as $c)<option value="course:{{ $c->id }}">{{ $c->title }} — {{ money($c->effectivePrice()) }}</option>@endforeach</optgroup>
        <optgroup label="الباقات">@foreach($packages as $p)<option value="package:{{ $p->id }}">{{ $p->title }} — {{ money($p->effectivePrice()) }}</option>@endforeach</optgroup>
    </select></div>
    <div><label>كود خصم</label><input type="text" name="coupon" value="{{ old('coupon') }}"></div>
    <div><label>عدد الدفعات</label><input type="number" name="installments" value="{{ old('installments', 1) }}" min="1" max="24"></div>
    <div><label>حالة الدفع</label><select name="mark_paid"><option value="first">تم استلام الدفعة الأولى</option><option value="all">تم استلام كامل المبلغ</option><option value="none">لم يُدفع بعد</option></select></div>
    <div><label>مرجع الدفع</label><input type="text" name="reference" value="{{ old('reference') }}"></div>
    <div class="full"><label>ملاحظات</label><textarea name="notes">{{ old('notes') }}</textarea></div>
    <div><button class="btn">إنشاء الطلب</button></div>
</form>
@endsection
