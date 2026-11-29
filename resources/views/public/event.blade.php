@extends('layouts.app', ['title' => $event->title, 'metaDescription' => $event->summary])
@section('content')
<div class="learn-layout">
    <div class="stack">
        <span class="tag">{{ $event->typeLabel() }}</span>
        <h1>{{ $event->title }}</h1>
        <p class="muted">{{ $event->starts_at->format('Y-m-d H:i') }} @if($event->ends_at) — {{ $event->ends_at->format('H:i') }} @endif · {{ $event->location }}</p>
        @if($event->thumbnail)<img src="{{ asset('storage/'.$event->thumbnail) }}" alt="">@endif
        <div class="box">{!! $event->description ?: e($event->summary) !!}</div>
    </div>
    <aside class="box stack">
        @if($event->course)<div class="muted">خاصة بمتدربي <a href="{{ route('courses.show', $event->course) }}">{{ $event->course->title }}</a></div>@endif
        @if($registered)
            <div class="alert success">أنت مسجل في هذه الفعالية.</div>
            @if($event->meeting_url && ! $event->starts_at->copy()->addHours(4)->isPast())<a class="btn btn-block" href="{{ $event->meeting_url }}" target="_blank" rel="noopener">رابط الحضور</a>@endif
            @if($event->recording_url)<a class="btn btn-outline btn-block" href="{{ $event->recording_url }}" target="_blank" rel="noopener">مشاهدة التسجيل</a>@endif
        @elseif(! feature('events_registration') || ! $event->registration_open || ($event->ends_at ?? $event->starts_at)->isPast())
            <div class="muted">التسجيل مغلق.</div>
        @elseif($event->isFull())
            <div class="alert error">اكتمل العدد.</div>
        @else
            <form method="post" action="{{ route('events.register', $event) }}" class="stack">
                @csrf
                @guest
                    <div><label>الاسم</label><input type="text" name="name" required></div>
                    <div><label>البريد الإلكتروني</label><input type="email" name="email" required></div>
                    <div><label>الهاتف</label><input type="tel" name="phone" dir="ltr"></div>
                @endguest
                <button class="btn btn-block">سجّل حضورك</button>
            </form>
        @endif
        @if($event->capacity)<div class="muted small">عدد المقاعد: {{ $event->capacity }}</div>@endif
    </aside>
</div>
@endsection
