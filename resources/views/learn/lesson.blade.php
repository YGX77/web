@extends('layouts.app', ['title' => $lesson->title.' — '.$course->title])
@section('content')
<div class="learn-top">
    <a href="{{ route('learn.course', $course) }}">{{ $course->title }}</a><span aria-hidden="true">/</span><span>{{ $lesson->module->title }}</span>
</div>
<div class="learn-layout">
    <div class="stack">
        <div class="row between" style="align-items:flex-start">
            <div>
                <h1 style="margin:0 0 4px">{{ $lesson->title }}</h1>
                <div class="muted small">{{ $lesson->typeLabel() }}@if($lesson->duration_seconds) · {{ gmdate($lesson->duration_seconds >= 3600 ? 'H:i:s' : 'i:s', $lesson->duration_seconds) }}@endif</div>
            </div>
            @if($hasAccess && feature('favorites'))
                <form method="post" action="{{ route('learn.favorite', $lesson) }}">@csrf<button class="btn btn-outline btn-sm" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">@include('partials.icon', ['name' => $isFavorite ? 'heart-fill' : 'heart']) {{ $isFavorite ? __('في المفضلة') : __('أضف للمفضلة') }}</button></form>
            @endif
        </div>

        @if($lesson->type === 'live')
            <div class="box stack">
                @if($lesson->live_starts_at)<div>{{ __('موعد المحاضرة:') }} <b>{{ $lesson->live_starts_at->format('Y-m-d H:i') }}</b> ({{ config('app.timezone') }}) @if($lesson->live_duration_minutes) · {{ __('المدة') }} {{ $lesson->live_duration_minutes }} {{ __('دقيقة') }} @endif</div>@endif
                @if($lesson->isLiveNow() && $lesson->meeting_url && $hasAccess)
                    <div><a class="btn btn-lg" href="{{ $lesson->meeting_url }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'live']) {{ __('انضم إلى المحاضرة الآن') }}</a></div>
                @elseif($lesson->isUpcoming())
                    <div class="alert info">@include('partials.icon', ['name' => 'info'])<span>{{ __('سيظهر رابط الحضور قبل موعد المحاضرة بـ 15 دقيقة.') }}</span></div>
                @endif
                @if($lesson->recording_url)
                    <h3>{{ __('تسجيل المحاضرة') }}</h3>
                    @if($lesson->isDirectVideo($lesson->recording_url))
                        <div class="player"><video controls controlsList="nodownload" src="{{ $lesson->recording_url }}"></video></div>
                    @else
                        <div class="player"><iframe src="{{ $lesson->embedUrl($lesson->recording_url) }}" allowfullscreen allow="autoplay; encrypted-media" title="{{ $lesson->title }}"></iframe></div>
                    @endif
                @elseif(! $lesson->isUpcoming())
                    <div class="muted">{{ __('سيتم رفع التسجيل قريباً.') }}</div>
                @endif
            </div>
        @elseif($lesson->video_url)
            @if($lesson->isDirectVideo())
                <div class="player"><video controls controlsList="nodownload" src="{{ $lesson->video_url }}" @if($hasAccess && feature('lesson_resume')) data-progress-url="{{ route('learn.progress', $lesson) }}" data-resume="{{ $progress?->position_seconds ?? 0 }}" @endif></video></div>
            @else
                <div class="player"><iframe src="{{ $lesson->embedUrl() }}{{ $progress?->position_seconds && feature('lesson_resume') ? '&start='.$progress->position_seconds : '' }}" allowfullscreen allow="autoplay; encrypted-media; picture-in-picture" title="{{ $lesson->title }}"></iframe></div>
            @endif
        @endif

        @if($hasAccess)
            <div class="lesson-nav">
                @if($previous)<a class="btn btn-outline" href="{{ route('learn.lesson', [$course, $previous]) }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-back']) {{ __('الدرس السابق') }}</a>@else<span></span>@endif
                <div class="row">
                    @if(in_array($lesson->id, $completed))
                        <form method="post" action="{{ route('learn.complete', $lesson) }}">@csrf<input type="hidden" name="undo" value="1"><button class="btn btn-outline">@include('partials.icon', ['name' => 'check']) {{ __('مكتمل (إلغاء)') }}</button></form>
                    @endif
                    <form method="post" action="{{ route('learn.complete', $lesson) }}" id="complete-form" @if(in_array($lesson->id, $completed)) data-done="1" @endif>
                        @csrf
                        @if($next)<input type="hidden" name="next" value="{{ $next->id }}">@endif
                        <button class="btn">{{ in_array($lesson->id, $completed) ? __('الدرس التالي') : ($next ? __('أكملت الدرس، التالي') : __('تحديد كمكتمل')) }} @include('partials.icon', ['name' => 'arrow', 'class' => 'icon-dir'])</button>
                    </form>
                </div>
            </div>
        @endif

        @if($lesson->content)<div class="lesson-content prose">{!! $lesson->content !!}</div>@endif

        @if($lesson->attachments->isNotEmpty() && feature('downloads'))
            <div class="box"><h3>{{ __('الملفات والمواد التعليمية') }}</h3>
                <ul class="list-plain">@foreach($lesson->attachments as $file)<li class="row between"><a href="{{ route('learn.download', $file) }}" target="_blank" class="row" style="gap:8px">@include('partials.icon', ['name' => 'file']) {{ $file->title }}</a> <span class="tag">{{ $file->downloadable ? __('تحميل') : __('عرض فقط') }}</span></li>@endforeach</ul>
            </div>
        @endif

        @if($hasAccess)
            @feature('notes')
            <div class="box">
                <h3>{{ __('ملاحظاتي') }}</h3>
                <form method="post" action="{{ route('learn.note', $lesson) }}" class="stack">@csrf<label for="note-body" class="sr-only">{{ __('ملاحظة') }}</label><textarea id="note-body" name="body" placeholder="{{ __('اكتب ملاحظة خاصة بهذا الدرس...') }}" required></textarea><div><button class="btn btn-sm btn-navy">{{ __('حفظ الملاحظة') }}</button></div></form>
                @foreach($notes as $note)
                    <div class="note-item">
                        <div>{!! nl2br(e($note->body)) !!}<div class="small muted">{{ $note->created_at->format('Y-m-d H:i') }}</div></div>
                        <form method="post" action="{{ route('learn.note', $lesson) }}">@csrf<input type="hidden" name="delete" value="{{ $note->id }}"><button class="row-action danger" data-confirm="{{ __('حذف الملاحظة؟') }}">{{ __('حذف') }}</button></form>
                    </div>
                @endforeach
            </div>
            @endfeature
        @else
            <div class="alert info">@include('partials.icon', ['name' => 'info'])<span>{{ __('هذا درس معاينة مجاني.') }} <a href="{{ route('courses.show', $course) }}">{{ __('سجّل في الدورة') }}</a> {{ __('للوصول إلى كامل المحتوى.') }}</span></div>
        @endif
    </div>
    <aside class="learn-side">
        <h3>{{ __('محتوى الدورة') }}</h3>
        @include('learn.partials-curriculum', ['currentLesson' => $lesson])
    </aside>
</div>
@endsection
