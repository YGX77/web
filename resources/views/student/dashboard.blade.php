@extends('layouts.app', ['title' => 'لوحة التحكم'])
@section('student')
@php
    $active = $enrollments->filter->isActive();
    $completed = $enrollments->whereNotNull('completed_at');
    $resume = $active->first(fn ($e) => $e->completed_at === null) ?? $active->first();
    $typeIcons = ['recorded' => 'video', 'live' => 'live', 'program' => 'layers'];
@endphp

<section class="welcome">
    <div>
        <h1>{{ __('مرحباً') }} {{ auth()->user()->name }}</h1>
        <p>{{ $resume ? __('تابع من حيث توقفت، وخطوة اليوم تقرّبك من شهادتك.') : __('ابدأ رحلتك باختيار دورتك الأولى.') }}</p>
    </div>
    <div class="stat-mini">
        <div><b>{{ $active->count() }}</b>{{ __('دورات نشطة') }}</div>
        <div><b>{{ $completed->count() }}</b>{{ __('مكتملة') }}</div>
        @feature('certificates')<div><b>{{ $certificatesCount }}</b>{{ __('شهادات') }}</div>@endfeature
    </div>
</section>

@foreach($dueInstallments as $payment)
    <div class="alert {{ $payment->due_date->isPast() ? 'error' : 'warn' }}" style="margin-top:16px">
        @include('partials.icon', ['name' => $payment->due_date->isPast() ? 'alert' : 'calendar'])
        <span>{{ __('القسط رقم') }} {{ $payment->installment_number }} {{ __('للطلب') }} {{ $payment->order->number }} {{ __('بقيمة') }} {{ money($payment->amount, $payment->currency) }} {{ __('مستحق في') }} {{ $payment->due_date->format('Y-m-d') }}.
        <a href="{{ route('student.orders.show', $payment->order) }}">{{ __('ادفع الآن') }}</a></span>
    </div>
@endforeach
@foreach($subscriptions as $sub)
    <div class="alert info" style="margin-top:16px">@include('partials.icon', ['name' => 'info'])<span>{{ __('اشتراكك') }} «{{ $sub->package->title }}» {{ __('نشط') }} @if($sub->ends_at) {{ __('حتى') }} {{ $sub->ends_at->format('Y-m-d') }} @endif. <a href="{{ route('courses.index') }}">{{ __('تصفح الدورات المشمولة') }}</a></span></div>
@endforeach

@if($resume)
<section class="section" style="margin-top:28px">
    <div class="panel-head"><h2>{{ __('تابع التعلم') }}</h2></div>
    <article class="card resume">
        <div class="thumb">
            @if($resume->course->thumbnail)<img src="{{ asset('storage/'.$resume->course->thumbnail) }}" alt="">
            @else<div class="thumb-placeholder thumb-{{ $resume->course->type }}">@include('partials.icon', ['name' => $typeIcons[$resume->course->type] ?? 'book'])</div>@endif
        </div>
        <div class="resume-body">
            <span class="muted small">{{ $resume->course->typeLabel() }}</span>
            <h3>{{ $resume->course->title }}</h3>
            <div class="pct"><div class="progress"><span style="width: {{ $resume->progress }}%"></span></div><b>{{ $resume->progress }}%</b></div>
            @if($resume->lastLesson)<div class="small muted">{{ __('آخر درس:') }} {{ $resume->lastLesson->title }}</div>@endif
            <div class="row" style="margin-top:4px">
                @if($resume->lastLesson)
                    <a class="btn" href="{{ route('learn.lesson', [$resume->course, $resume->lastLesson]) }}">@include('partials.icon', ['name' => 'play']) {{ __('استكمل الدرس') }}</a>
                @else
                    <a class="btn" href="{{ route('learn.course', $resume->course) }}">@include('partials.icon', ['name' => 'play']) {{ __('ابدأ التعلم') }}</a>
                @endif
                <a class="btn btn-outline" href="{{ route('learn.course', $resume->course) }}">{{ __('محتوى الدورة') }}</a>
            </div>
        </div>
    </article>
</section>
@endif

<section class="section" style="margin-top:28px">
    <div class="panel-head"><h2>{{ __('دوراتي') }}</h2><a href="{{ route('student.courses') }}" class="link-arrow">{{ __('عرض الكل') }}</a></div>
    @if($enrollments->isEmpty())
        <div class="box empty-state">
            @include('partials.icon', ['name' => 'book'])
            <h3>{{ __('لم تسجل في أي دورة بعد') }}</h3>
            <p>{{ __('تصفح الدورات واختر ما يناسب أهدافك.') }}</p>
            <a href="{{ route('courses.index') }}" class="btn">{{ __('تصفح الدورات') }}</a>
        </div>
    @else
        <div class="enrolled-list">
            @foreach($enrollments->take(6) as $enrollment)
                <div class="enrolled">
                    <div>
                        <h3><a href="{{ route($enrollment->isActive() ? 'learn.course' : 'courses.show', $enrollment->course) }}">{{ $enrollment->course->title }}</a></h3>
                        <div class="small">
                            @if($enrollment->completed_at)<span class="status status-completed">{{ __('مكتملة') }}</span>
                            @else<span class="status status-{{ $enrollment->isActive() ? 'active' : 'expired' }}">{{ $enrollment->statusLabel() }}</span>@endif
                            @if($enrollment->expires_at) · {{ __('حتى') }} {{ $enrollment->expires_at->format('Y-m-d') }} @endif
                        </div>
                    </div>
                    <div class="pct"><div class="progress"><span style="width: {{ $enrollment->progress }}%"></span></div><span>{{ $enrollment->progress }}%</span></div>
                    @if($enrollment->isActive())
                        <a class="btn btn-sm btn-outline" href="{{ route('learn.course', $enrollment->course) }}">{{ $enrollment->progress > 0 ? __('متابعة') : __('ابدأ') }}</a>
                    @else
                        <a class="btn btn-sm btn-outline" href="{{ route('courses.show', $enrollment->course) }}">{{ __('تجديد الوصول') }}</a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>

<div class="grid-2">
    @feature('live_sessions')
    <div class="box">
        <div class="panel-head"><h2>{{ __('المواعيد القادمة') }}</h2><a href="{{ route('student.schedule') }}" class="link-arrow">{{ __('كل المواعيد') }}</a></div>
        @if($upcoming->isEmpty())
            <p class="muted" style="margin:0">{{ __('لا توجد مواعيد قادمة.') }}</p>
        @else
            <ul class="list-plain">
                @foreach($upcoming as $s)
                    <li><a href="{{ $s['url'] }}"><b>{{ $s['title'] }}</b></a> @if($s['live'])<span class="badge" style="width:auto;padding:0 8px">{{ __('مباشر الآن') }}</span>@endif<div class="small muted">{{ $s['kind'] }} · {{ $s['course'] }} · {{ $s['at']->format('Y-m-d H:i') }}</div></li>
                @endforeach
            </ul>
        @endif
    </div>
    @endfeature
    @feature('notify_database')
    <div class="box">
        <div class="panel-head"><h2>{{ __('آخر الإشعارات') }}</h2><a href="{{ route('student.notifications') }}" class="link-arrow">{{ __('الكل') }}</a></div>
        @if($notifications->isEmpty())
            <p class="muted" style="margin:0">{{ __('لا توجد إشعارات جديدة.') }}</p>
        @else
            <ul class="list-plain">
                @foreach($notifications as $n)
                    <li><b>{{ $n->data['title'] ?? '' }}</b><div class="small muted">{{ $n->data['body'] ?? '' }} · {{ $n->created_at->diffForHumans() }} @if(!empty($n->data['url']))· <a href="{{ $n->data['url'] }}">{{ __('عرض') }}</a>@endif</div></li>
                @endforeach
            </ul>
        @endif
    </div>
    @endfeature
</div>
@endsection
