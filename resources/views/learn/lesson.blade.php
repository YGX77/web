@extends('layouts.app', ['title' => $lesson->title.' — '.$course->title])
@section('content')
<p><a href="{{ route('learn.course', $course) }}">← {{ $course->title }}</a></p>
<div class="learn-layout">
    <div class="stack">
        <div class="row between">
            <h1>{{ $lesson->title }}</h1>
            @if($hasAccess && feature('favorites'))
                <form method="post" action="{{ route('learn.favorite', $lesson) }}">@csrf<button class="btn btn-outline btn-sm">{{ $isFavorite ? '★ في المفضلة' : '☆ أضف للمفضلة' }}</button></form>
            @endif
        </div>
        <div class="muted small">{{ $lesson->module->title }} · {{ $lesson->typeLabel() }}</div>

        @if($lesson->type === 'live')
            <div class="box stack">
                @if($lesson->live_starts_at)<div>موعد المحاضرة: <b>{{ $lesson->live_starts_at->format('Y-m-d H:i') }}</b> ({{ config('app.timezone') }}) @if($lesson->live_duration_minutes) · المدة {{ $lesson->live_duration_minutes }} دقيقة @endif</div>@endif
                @if($lesson->isLiveNow() && $lesson->meeting_url && $hasAccess)
                    <a class="btn" href="{{ $lesson->meeting_url }}" target="_blank" rel="noopener">انضم إلى المحاضرة الآن</a>
                @elseif($lesson->isUpcoming())
                    <div class="alert info">سيظهر رابط الحضور قبل موعد المحاضرة بـ 15 دقيقة.</div>
                @endif
                @if($lesson->recording_url)
                    <h3>تسجيل المحاضرة</h3>
                    @if($lesson->isDirectVideo($lesson->recording_url))
                        <div class="player"><video controls controlsList="nodownload" src="{{ $lesson->recording_url }}"></video></div>
                    @else
                        <div class="player"><iframe src="{{ $lesson->embedUrl($lesson->recording_url) }}" allowfullscreen allow="autoplay; encrypted-media"></iframe></div>
                    @endif
                @elseif(! $lesson->isUpcoming())
                    <div class="muted">سيتم رفع التسجيل قريباً.</div>
                @endif
            </div>
        @elseif($lesson->video_url)
            @if($lesson->isDirectVideo())
                <div class="player"><video controls controlsList="nodownload" src="{{ $lesson->video_url }}" @if($hasAccess && feature('lesson_resume')) data-progress-url="{{ route('learn.progress', $lesson) }}" data-resume="{{ $progress?->position_seconds ?? 0 }}" @endif></video></div>
            @else
                <div class="player"><iframe src="{{ $lesson->embedUrl() }}{{ $progress?->position_seconds && feature('lesson_resume') ? '&start='.$progress->position_seconds : '' }}" allowfullscreen allow="autoplay; encrypted-media; picture-in-picture"></iframe></div>
            @endif
        @endif

        @if($lesson->content)<div class="lesson-content">{!! $lesson->content !!}</div>@endif

        @if($lesson->attachments->isNotEmpty() && feature('downloads'))
            <div class="box"><h3>الملفات والمواد التعليمية</h3>
                <ul>@foreach($lesson->attachments as $file)<li><a href="{{ route('learn.download', $file) }}" target="_blank">{{ $file->title }}</a> <span class="muted small">{{ $file->downloadable ? 'تحميل' : 'عرض فقط' }}</span></li>@endforeach</ul>
            </div>
        @endif

        @if($hasAccess)
            <div class="row between box">
                @if($previous)<a class="btn btn-outline" href="{{ route('learn.lesson', [$course, $previous]) }}">→ الدرس السابق</a>@else<span></span>@endif
                @if(in_array($lesson->id, $completed))
                    <form method="post" action="{{ route('learn.complete', $lesson) }}">@csrf<input type="hidden" name="undo" value="1"><button class="btn btn-outline">✔ مكتمل (إلغاء)</button></form>
                @endif
                <form method="post" action="{{ route('learn.complete', $lesson) }}" id="complete-form" @if(in_array($lesson->id, $completed)) data-done="1" @endif>
                    @csrf
                    @if($next)<input type="hidden" name="next" value="{{ $next->id }}">@endif
                    <button class="btn">{{ in_array($lesson->id, $completed) ? 'الدرس التالي ←' : ($next ? 'أكملت الدرس، التالي ←' : 'تحديد كمكتمل') }}</button>
                </form>
            </div>

            @feature('notes')
            <div class="box">
                <h3>ملاحظاتي</h3>
                <form method="post" action="{{ route('learn.note', $lesson) }}" class="stack">@csrf<textarea name="body" placeholder="اكتب ملاحظة خاصة بهذا الدرس..." required></textarea><button class="btn btn-sm">حفظ الملاحظة</button></form>
                @foreach($notes as $note)
                    <div class="row between" style="border-top:1px solid var(--border);padding-top:8px;margin-top:8px">
                        <div>{!! nl2br(e($note->body)) !!}<div class="small muted">{{ $note->created_at->format('Y-m-d H:i') }}</div></div>
                        <form method="post" action="{{ route('learn.note', $lesson) }}">@csrf<input type="hidden" name="delete" value="{{ $note->id }}"><button class="link" data-confirm="حذف الملاحظة؟">حذف</button></form>
                    </div>
                @endforeach
            </div>
            @endfeature
        @else
            <div class="alert info">هذا درس معاينة مجاني. <a href="{{ route('courses.show', $course) }}">سجّل في الدورة</a> للوصول إلى كامل المحتوى.</div>
        @endif
    </div>
    <aside class="box">
        <h3>محتوى الدورة</h3>
        @include('learn.partials-curriculum', ['currentLesson' => $lesson])
    </aside>
</div>
@endsection
