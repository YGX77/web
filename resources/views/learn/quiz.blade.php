@extends('layouts.app', ['title' => $quiz->title])
@section('content')
<p><a href="{{ route('learn.course', $course) }}">← {{ $course->title }}</a></p>
<h1>{{ $quiz->title }}</h1>
<div class="box stack">
    @if($quiz->description)<p>{!! nl2br(e($quiz->description)) !!}</p>@endif
    <div class="muted">عدد الأسئلة: {{ $quiz->questions->count() }} · درجة النجاح: {{ $quiz->pass_score }}% · المحاولات المتبقية: {{ $left ?? 'غير محدودة' }} @if($quiz->time_limit_minutes) · الوقت: {{ $quiz->time_limit_minutes }} دقيقة @endif</div>
    @if($attempts->isNotEmpty())
        <div>محاولاتك السابقة:
            @foreach($attempts as $a)<a href="{{ route('quizzes.result', [$course, $a]) }}" class="status {{ $a->passed ? 'status-paid' : 'status-failed' }}">{{ $a->percent }}%</a> @endforeach
        </div>
    @endif
</div>

@if($attempt)
    @if($quiz->time_limit_minutes)
        <div class="alert info">الوقت المتبقي: <b data-deadline="{{ $attempt->started_at->copy()->addMinutes($quiz->time_limit_minutes)->toIso8601String() }}"></b></div>
    @endif
    <form method="post" action="{{ route('quizzes.submit', [$course, $quiz]) }}" id="quiz-form" class="section">
        @csrf
        @foreach($quiz->questions as $i => $question)
            <div class="question">
                <b>{{ $i + 1 }}. {!! nl2br(e($question->body)) !!}</b> <span class="muted small">({{ $question->points }} درجة)</span>
                @foreach($question->options as $index => $option)
                    <label class="checkbox">
                        @if($question->type === 'multiple')
                            <input type="checkbox" name="answers[{{ $question->id }}][]" value="{{ $index }}">
                        @else
                            <input type="radio" name="answers[{{ $question->id }}]" value="{{ $index }}">
                        @endif
                        {{ $option }}
                    </label>
                @endforeach
            </div>
        @endforeach
        <button class="btn" data-confirm="هل تريد تسليم الاختبار؟">تسليم الإجابات</button>
    </form>
@elseif($left === 0)
    <div class="alert error">لقد استنفدت جميع المحاولات المتاحة لهذا الاختبار.</div>
@else
    <div class="alert info">لم تتم إضافة أسئلة لهذا الاختبار بعد.</div>
@endif
@endsection
