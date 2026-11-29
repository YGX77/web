@extends('layouts.app', ['title' => 'دوراتي'])
@section('student')
<h1>{{ __('دوراتي وقاعة التعلم') }}</h1>
@if($enrollments->isEmpty())
    <div class="box empty-state">
        @include('partials.icon', ['name' => 'book'])
        <h3>{{ __('لم تسجل في أي دورة بعد') }}</h3>
        <p>{{ __('تصفح الدورات واختر ما يناسب أهدافك.') }}</p>
        <a href="{{ route('courses.index') }}" class="btn">{{ __('تصفح الدورات') }}</a>
    </div>
@else
<div class="course-grid">
    @foreach($enrollments as $enrollment)
        @php($c = $enrollment->course)
        <article class="card course-card">
            <div class="thumb">
                @if($c->thumbnail)<img src="{{ asset('storage/'.$c->thumbnail) }}" alt="" loading="lazy">
                @else<div class="thumb-placeholder thumb-{{ $c->type }}">@include('partials.icon', ['name' => ['recorded' => 'video', 'live' => 'live', 'program' => 'layers'][$c->type] ?? 'book'])</div>@endif
                @if($enrollment->completed_at)<span class="pill pill-free">{{ __('مكتملة') }}</span>@endif
            </div>
            <div class="card-body">
                <div class="card-cat">{{ $c->typeLabel() }}</div>
                <h3>{{ $c->title }}</h3>
                @if($c->instructor)<div class="by">{{ $c->instructor->name }}</div>@endif
                <div class="pct" style="margin-top:6px"><div class="progress"><span style="width: {{ $enrollment->progress }}%"></span></div><b>{{ $enrollment->progress }}%</b></div>
                <div class="small muted">
                    <span class="status status-{{ $enrollment->isActive() ? 'active' : 'expired' }}">{{ $enrollment->statusLabel() }}</span>
                    @if($enrollment->expires_at) · {{ __('حتى') }} {{ $enrollment->expires_at->format('Y-m-d') }} @endif
                </div>
                <div class="meta" style="position:relative;z-index:1">
                    @if($enrollment->isActive())
                        <a class="btn btn-sm btn-block" href="{{ route('learn.course', $c) }}">{{ $enrollment->progress > 0 ? __('متابعة التعلم') : __('ابدأ التعلم') }}</a>
                    @else
                        <a class="btn btn-sm btn-outline btn-block" href="{{ route('courses.show', $c) }}">{{ __('تجديد الوصول') }}</a>
                    @endif
                </div>
            </div>
        </article>
    @endforeach
</div>
@endif
@endsection
