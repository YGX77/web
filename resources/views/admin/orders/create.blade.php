@extends('layouts.admin', ['title' => 'تسجيل يدوي / إنشاء طلب'])
@section('subtitle', 'لتسجيل متدرب دفع نقداً أو بتحويل خارج المنصة، أو لمنح منحة (كوبون 100%)، أو لتقسيط خاص.')
@section('actions')
    <a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.index') }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-back']) الطلبات</a>
@endsection
@section('content')
<form method="post" action="{{ route('admin.orders.store') }}" class="box">
    @csrf
    <div class="form-grid">
        <h3 class="form-heading">المتدرب والبرنامج</h3>
        <div @class(['has-error' => $errors->has('user_id')])><label for="o-user">المتدرب</label><select id="o-user" name="user_id" required><option value="">—</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected(old('user_id', request('user_id')) == $u->id)>{{ $u->name }} — {{ $u->email }}</option>@endforeach</select>
            <div class="field-help">غير موجود؟ <a href="{{ route('admin.resources.create', 'students') }}">أنشئ حساباً أولاً</a></div>@error('user_id')<div class="field-error">{{ $message }}</div>@enderror</div>
        <div @class(['has-error' => $errors->has('item')])><label for="o-item">الدورة / الباقة</label><select id="o-item" name="item" required>
            <optgroup label="الدورات">@foreach($courses as $c)<option value="course:{{ $c->id }}" @selected(old('item') === 'course:'.$c->id)>{{ $c->title }} — {{ money($c->effectivePrice()) }}</option>@endforeach</optgroup>
            <optgroup label="الباقات">@foreach($packages as $p)<option value="package:{{ $p->id }}" @selected(old('item') === 'package:'.$p->id)>{{ $p->title }} — {{ money($p->effectivePrice()) }}</option>@endforeach</optgroup>
        </select>@error('item')<div class="field-error">{{ $message }}</div>@enderror</div>
        <h3 class="form-heading">الدفع</h3>
        <div @class(['has-error' => $errors->has('coupon')])><label for="o-coupon">كود خصم</label><input id="o-coupon" type="text" name="coupon" value="{{ old('coupon') }}" dir="ltr">@error('coupon')<div class="field-error">{{ $message }}</div>@enderror</div>
        <div @class(['has-error' => $errors->has('installments')])><label for="o-inst">عدد الدفعات</label><input id="o-inst" type="number" name="installments" value="{{ old('installments', 1) }}" min="1" max="24">@error('installments')<div class="field-error">{{ $message }}</div>@enderror</div>
        <div><label for="o-paid">حالة الدفع</label><select id="o-paid" name="mark_paid"><option value="first" @selected(old('mark_paid') === 'first')>تم استلام الدفعة الأولى</option><option value="all" @selected(old('mark_paid') === 'all')>تم استلام كامل المبلغ</option><option value="none" @selected(old('mark_paid') === 'none')>لم يُدفع بعد</option></select></div>
        <div><label for="o-ref">مرجع الدفع</label><input id="o-ref" type="text" name="reference" value="{{ old('reference') }}"></div>
        <div class="full"><label for="o-notes">ملاحظات</label><textarea id="o-notes" name="notes">{{ old('notes') }}</textarea></div>
    </div>
    <div class="form-actions">
        <button class="btn btn-navy">إنشاء الطلب</button>
        <a class="btn btn-ghost" href="{{ route('admin.orders.index') }}">إلغاء</a>
    </div>
</form>
@endsection
