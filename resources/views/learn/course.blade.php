@extends('layouts.app', ['title' => $course->title])
@section('content')
<p><a href="{{ route('student.courses') }}">← دوراتي</a></p>
<div class="learn-layout">
    <div class="stack">
        <h1>{{ $course->title }}</h1>
        @if($enrollment)
            <div class="box stack">
                <div class="row between"><span>نسبة التقدم</span><b>{{ $enrollment->progress }}%</b></div>
                <div class="progress"><span style="width: {{ $enrollment->progress }}%"></span></div>
                <div class="small muted">
                    @if($enrollment->expires_at) صلاحية الوصول حتى {{ $enrollment->expires_at->format('Y-m-d') }} @else وصول دائم @endif
                </div>
                @if($nextLesson)<a class="btn" href="{{ route('learn.lesson', [$course, $nextLesson]) }}">{{ $enrollment->last_lesson_id ? 'متابعة من حيث توقفت' : 'ابدأ التعلم' }}: {{ $nextLesson->title }}</a>@endif
            </div>
        @endif

        @if($upcomingLive->isNotEmpty() && feature('live_sessions'))
            <div class="box">
                <h2>المحاضرات المباشرة القادمة</h2>
                <ul>@foreach($upcomingLive as $live)<li><a href="{{ route('learn.lesson', [$course, $live]) }}">{{ $live->title }}</a> — {{ $live->live_starts_at->format('Y-m-d H:i') }} @if($live->isLiveNow())<span class="badge">مباشر الآن</span>@endif</li>@endforeach</ul>
            </div>
        @endif

        @php($courseQuizzes = feature('quizzes') ? $course->quizzes->whereNull('module_id') : collect())
        @if($courseQuizzes->isNotEmpty())
            <div class="box"><h2>الاختبارات والتقييمات</h2>
                <ul>@foreach($courseQuizzes as $quiz)<li><a href="{{ route('quizzes.show', [$course, $quiz]) }}">{{ $quiz->title }}</a> @if(in_array($quiz->id, $passedQuizzes))<span class="done">✔ تم الاجتياز</span>@elseif($quiz->is_required)<span class="tag">إلزامي</span>@endif</li>@endforeach</ul>
            </div>
        @endif

        @if($course->certificate_enabled && feature('certificates'))
            <div class="box">
                <h2>الشهادة</h2>
                @if($certificate)
                    <p class="done">تم إصدار شهادتك.</p><a class="btn" href="{{ route('certificates.show', $certificate->code) }}">عرض وتحميل الشهادة</a>
                @else
                    <p>متطلبات الحصول على الشهادة:</p>
                    <ul>@foreach($missing as $m)<li>{{ $m }}</li>@endforeach</ul>
                @endif
            </div>
        @endif
    </div>
    <aside class="box">
        <h3>محتوى الدورة</h3>
        @include('learn.partials-curriculum')
    </aside>
</div>
@endsection
