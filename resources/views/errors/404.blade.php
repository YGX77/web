@extends('layouts.app', ['title' => __('الصفحة غير موجودة')])
@section('content')
<div class="error-page">
    <div class="code">404</div>
    <h1>{{ __('الصفحة غير موجودة') }}</h1>
    <p class="muted">
        @if(config('app.static_export'))
            {{ __('هذه الصفحة تحتاج إلى النسخة الكاملة من المنصة (مثل التسجيل والدفع وقاعة التعلم).') }}
        @else
            {{ __('ربما تم نقل الصفحة أو حذفها.') }}
        @endif
    </p>
    <div class="row" style="justify-content:center">
        <a href="{{ route('home') }}" class="btn">{{ __('العودة للرئيسية') }}</a>
        <a href="{{ route('courses.index') }}" class="btn btn-ghost">{{ __('تصفح الدورات') }}</a>
    </div>
</div>
@endsection
