@extends('layouts.app', ['title' => 'دوراتي'])
@section('student')
<h1>دوراتي وقاعة التعلم</h1>
<div class="grid">
    @forelse($enrollments as $enrollment)
        <div class="box stack">
            <span class="tag">{{ $enrollment->course->typeLabel() }}</span>
            <h3>{{ $enrollment->course->title }}</h3>
            <div class="progress"><span style="width: {{ $enrollment->progress }}%"></span></div>
            <div class="small muted">التقدم {{ $enrollment->progress }}% · <span class="status status-{{ $enrollment->isActive() ? 'active' : 'expired' }}">{{ $enrollment->statusLabel() }}</span>
                @if($enrollment->expires_at) · حتى {{ $enrollment->expires_at->format('Y-m-d') }} @endif</div>
            @if($enrollment->isActive())
                <a class="btn" href="{{ route('learn.course', $enrollment->course) }}">{{ $enrollment->progress > 0 ? 'متابعة' : 'ابدأ' }}</a>
            @else
                <a class="btn btn-outline" href="{{ route('courses.show', $enrollment->course) }}">تجديد الوصول</a>
            @endif
        </div>
    @empty
        <p>لم تسجل في أي دورة بعد. <a href="{{ route('courses.index') }}">تصفح الدورات</a></p>
    @endforelse
</div>
@endsection
