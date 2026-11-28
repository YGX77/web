@extends('layouts.app', ['title' => 'الباقات والاشتراكات'])
@section('content')
<h1>الباقات والاشتراكات</h1>
<div class="grid">
    @forelse($packages as $package)
        <div class="box stack">
            <span class="tag">{{ $package->typeLabel() }}</span>
            <h3><a href="{{ route('packages.show', $package) }}">{{ $package->title }}</a></h3>
            <p class="muted">{{ $package->description }}</p>
            <div class="price"><strong>{{ money($package->effectivePrice(), $package->currency) }}</strong>@if($package->sale_price !== null && $package->sale_price < $package->price)<del>{{ money($package->price, $package->currency) }}</del>@endif</div>
            <div class="muted small">{{ $package->includes_all_courses ? 'يشمل جميع الدورات' : $package->courses->count().' دورات' }} @if($package->duration_days) · {{ $package->duration_days }} يوماً @endif</div>
            <a class="btn" href="{{ route('packages.show', $package) }}">التفاصيل</a>
        </div>
    @empty <p>لا توجد باقات حالياً.</p> @endforelse
</div>
@endsection
