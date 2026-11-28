@extends('layouts.app', ['title' => 'نتيجة '.$quiz->title])
@section('content')
<p><a href="{{ route('learn.course', $course) }}">← {{ $course->title }}</a></p>
<h1>نتيجة: {{ $quiz->title }}</h1>
<div class="alert {{ $attempt->passed ? 'success' : 'error' }}">
    حصلت على {{ $attempt->score }} من {{ $attempt->max_score }} ({{ $attempt->percent }}%) —
    {{ $attempt->passed ? 'ناجح ✔' : 'لم تجتز الاختبار (درجة النجاح '.$quiz->pass_score.'%)' }}
</div>
@foreach($quiz->questions as $i => $question)
    @php($given = $attempt->answers[$question->id] ?? null)
    @php($ok = $given !== null && $question->isCorrect($given))
    <div class="question {{ $ok ? 'correct' : 'wrong' }}">
        <b>{{ $i + 1 }}. {{ $question->body }}</b> {{ $ok ? '✔' : '✘' }}
        <ul>
            @foreach($question->options as $index => $option)
                <li>
                    {{ $option }}
                    @if(in_array($index, (array) $given)) <span class="tag">إجابتك</span>@endif
                    @if($attempt->passed && in_array($index, $question->correct)) <span class="done">(الإجابة الصحيحة)</span>@endif
                </li>
            @endforeach
        </ul>
        @if($attempt->passed && $question->explanation)<div class="muted">{{ $question->explanation }}</div>@endif
    </div>
@endforeach
<div class="row">
    <a class="btn" href="{{ route('learn.course', $course) }}">العودة للدورة</a>
    @if(! $attempt->passed && $quiz->attemptsLeft(auth()->user()) !== 0)<a class="btn btn-outline" href="{{ route('quizzes.show', [$course, $quiz]) }}">إعادة المحاولة</a>@endif
</div>
@endsection
