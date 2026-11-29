@extends('layouts.app', ['title' => $package->title, 'metaDescription' => $package->description])
@section('content')
<div class="learn-layout">
    <div class="stack">
        <span class="tag">{{ $package->typeLabel() }}</span>
        <h1>{{ $package->title }}</h1>
        <div class="box">{!! nl2br(e($package->description)) !!}</div>
        <h2>{{ $package->includes_all_courses ? 'يشمل جميع دورات المنصة، ومنها:' : 'الدورات المشمولة' }}</h2>
        <div class="course-grid">@foreach($package->includes_all_courses ? \App\Models\Course::published()->withCardStats()->take(9)->get() : $package->courses()->withCardStats()->get() as $course) @include('partials.course-card') @endforeach</div>
    </div>
    <aside class="box stack">
        <div class="price"><strong>{{ money($package->effectivePrice(), $package->currency) }}</strong>@if($package->sale_price !== null && $package->sale_price < $package->price)<del>{{ money($package->price, $package->currency) }}</del>@endif</div>
        @if($package->duration_days)<div>مدة الوصول: {{ $package->duration_days }} يوماً</div>@endif
        @if($maxInstallments > 1)<div class="muted">يمكن التقسيط حتى {{ $maxInstallments }} دفعات</div>@endif
        <a class="btn btn-block" href="{{ route('checkout.show', ['package', $package->id]) }}">{{ $package->type === 'subscription' ? 'اشترك الآن' : 'اشترِ الباقة' }}</a>
    </aside>
</div>
@endsection
