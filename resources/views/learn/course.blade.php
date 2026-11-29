@extends('layouts.app', ['title' => $course->title])
@section('content')
<div class="learn-top"><a href="{{ route('student.courses') }}">{{ __('دوراتي') }}</a><span aria-hidden="true">/</span><span>{{ $course->title }}</span></div>
<div class="learn-layout">
    <div class="stack">
        <h1 style="margin:0">{{ $course->title }}</h1>
        @if($enrollment)
            <div class="box stack">
                <div class="row between"><b>{{ __('نسبة التقدم') }}</b><b class="num">{{ $enrollment->progress }}%</b></div>
                <div class="progress"><span style="width: {{ $enrollment->progress }}%"></span></div>
                <div class="small muted">
                    @if($enrollment->expires_at) {{ __('صلاحية الوصول حتى') }} {{ $enrollment->expires_at->format('Y-m-d') }} @else {{ __('وصول دائم') }} @endif
                </div>
                @if($nextLesson)
                    <div><a class="btn btn-lg" href="{{ route('learn.lesson', [$course, $nextLesson]) }}">@include('partials.icon', ['name' => 'play']) {{ $enrollment->last_lesson_id ? __('متابعة من حيث توقفت') : __('ابدأ التعلم') }}: {{ $nextLesson->title }}</a></div>
                @endif
            </div>
        @endif

        @if($upcomingLive->isNotEmpty() && feature('live_sessions'))
            <div class="box">
                <h2>{{ __('المحاضرات المباشرة القادمة') }}</h2>
                <ul class="list-plain">@foreach($upcomingLive as $live)<li class="row between"><a href="{{ route('learn.lesson', [$course, $live]) }}"><b>{{ $live->title }}</b></a><span class="muted small">{{ $live->live_starts_at->format('Y-m-d H:i') }} @if($live->isLiveNow())<span class="badge" style="width:auto;padding:0 8px">{{ __('مباشر الآن') }}</span>@endif</span></li>@endforeach</ul>
            </div>
        @endif

        @php($courseQuizzes = feature('quizzes') ? $course->quizzes->whereNull('module_id') : collect())
        @if($courseQuizzes->isNotEmpty())
            <div class="box"><h2>{{ __('الاختبارات والتقييمات') }}</h2>
                <ul class="list-plain">@foreach($courseQuizzes as $quiz)<li class="row between"><a href="{{ route('quizzes.show', [$course, $quiz]) }}"><b>{{ $quiz->title }}</b></a> @if(in_array($quiz->id, $passedQuizzes))<span class="status status-passed status-paid">{{ __('تم الاجتياز') }}</span>@elseif($quiz->is_required)<span class="tag">{{ __('إلزامي') }}</span>@endif</li>@endforeach</ul>
            </div>
        @endif

        @if($course->certificate_enabled && feature('certificates'))
            <div class="box">
                <h2>{{ __('الشهادة') }}</h2>
                @if($certificate)
                    <p class="done">{{ __('تم إصدار شهادتك.') }}</p><a class="btn" href="{{ route('certificates.show', $certificate->code) }}">@include('partials.icon', ['name' => 'award']) {{ __('عرض وتحميل الشهادة') }}</a>
                @else
                    <p class="muted">{{ __('متطلبات الحصول على الشهادة:') }}</p>
                    <ul class="bullets">@foreach($missing as $m)<li>{{ $m }}</li>@endforeach</ul>
                @endif
            </div>
        @endif
    </div>
    <aside class="learn-side">
        <h3>{{ __('محتوى الدورة') }}</h3>
        @include('learn.partials-curriculum')
    </aside>
</div>
@endsection
