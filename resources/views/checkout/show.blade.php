@extends('layouts.app', ['title' => 'إتمام التسجيل'])
@section('content')
<h1>إتمام التسجيل</h1>
<div class="learn-layout">
    <form method="post" action="{{ route('checkout.store', [$type, $item->id]) }}" class="box stack">
        @csrf
        <h2>{{ $item->title }}</h2>
        <input type="hidden" name="coupon" value="{{ request('coupon') }}">

        @if($quote['total'] > 0)
            @if($maxInstallments > 1)
                <div>
                    <label>طريقة السداد</label>
                    <select name="installments">
                        <option value="1">دفعة واحدة — {{ money($quote['total'], $item->currency) }}</option>
                        @for($i = 2; $i <= $maxInstallments; $i++)
                            <option value="{{ $i }}" @selected(old('installments') == $i)>{{ $i }} دفعات — {{ money(floor($quote['total'] / $i * 100) / 100, $item->currency) }} كل {{ config('lms.installment_interval_days') }} يوماً</option>
                        @endfor
                    </select>
                    <div class="field-help">تُدفع الدفعة الأولى الآن ويُفعّل الوصول فوراً، وتصلك تذكيرات قبل مواعيد بقية الأقساط.</div>
                </div>
            @endif
            <div>
                <label>وسيلة الدفع</label>
                @forelse($methods as $key => $label)
                    <label class="checkbox"><input type="radio" name="method" value="{{ $key }}" @checked(old('method', array_key_first($methods)) === $key) required> {{ $label }}</label>
                @empty
                    <div class="alert error">لا توجد وسيلة دفع مفعلة حالياً. يرجى التواصل مع الإدارة.</div>
                @endforelse
                @if(isset($methods['bank_transfer']))<div class="field-help">عند اختيار التحويل البنكي ستظهر لك بيانات الحساب لرفع إيصال التحويل.</div>@endif
            </div>
        @endif

        @if(setting('payment_terms'))<details><summary>شروط الدفع والاسترجاع</summary><p>{!! nl2br(e(setting('payment_terms'))) !!}</p></details>@endif
        <label class="checkbox"><input type="checkbox" name="terms" value="1" required> أوافق على شروط التسجيل والدفع</label>
        <button class="btn btn-block">{{ $quote['total'] > 0 ? 'متابعة الدفع' : 'تأكيد التسجيل المجاني' }}</button>
    </form>

    <aside class="box stack">
        <h3>ملخص الطلب</h3>
        <div class="row between"><span>السعر</span><span>{{ money($quote['subtotal'], $item->currency) }}</span></div>
        @if($quote['discount'] > 0)<div class="row between"><span>الخصم ({{ $quote['coupon']->code }})</span><span>- {{ money($quote['discount'], $item->currency) }}</span></div>@endif
        <div class="row between"><b>الإجمالي</b><b>{{ money($quote['total'], $item->currency) }}</b></div>
        @feature('coupons')
        <form class="row">
            <input type="text" name="coupon" value="{{ request('coupon') }}" placeholder="كود الخصم" style="flex:1">
            <button class="btn btn-outline btn-sm">تطبيق</button>
        </form>
        @if($quote['error'])<div class="alert error">{{ $quote['error'] }}</div>@endif
        @endfeature
    </aside>
</div>
@endsection
