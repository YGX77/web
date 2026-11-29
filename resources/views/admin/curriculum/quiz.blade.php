@extends('layouts.admin', ['title' => 'اختبار: '.$quiz->title])
@section('actions')<a class="btn btn-ghost btn-sm" href="{{ route('admin.curriculum', $course) }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-back']) منهج {{ $course->title }}</a>@endsection
@section('content')
<form method="post" action="{{ route('admin.quizzes.update', $quiz) }}" class="box">@csrf @method('put')
    <div class="form-grid">
        <div><label>العنوان</label><input type="text" name="title" value="{{ $quiz->title }}" required></div>
        <div><label>موضعه</label><select name="module_id"><option value="">اختبار عام للدورة</option>@foreach($course->modules as $m)<option value="{{ $m->id }}" @selected($m->id === $quiz->module_id)>بعد: {{ $m->title }}</option>@endforeach</select></div>
        <div><label>درجة النجاح %</label><input type="number" name="pass_score" value="{{ $quiz->pass_score }}" min="0" max="100"></div>
        <div><label>عدد المحاولات</label><input type="number" name="max_attempts" value="{{ $quiz->max_attempts }}" placeholder="غير محدود"></div>
        <div><label>الوقت (دقائق)</label><input type="number" name="time_limit_minutes" value="{{ $quiz->time_limit_minutes }}" placeholder="بدون حد"></div>
        <div><label class="checkbox"><input type="checkbox" name="is_required" value="1" @checked($quiz->is_required)> إلزامي للشهادة</label>
            <label class="checkbox"><input type="checkbox" name="is_final" value="1" @checked($quiz->is_final)> اختبار نهائي</label></div>
        <div class="full"><label>التعليمات</label><textarea name="description">{{ $quiz->description }}</textarea></div>
    </div>
    <div class="form-actions"><button class="btn btn-navy">حفظ</button></div>
</form>
<form method="post" action="{{ route('admin.quizzes.destroy', $quiz) }}">@csrf @method('delete')<button class="link" style="color:var(--danger)" data-confirm="حذف الاختبار ونتائجه؟">حذف الاختبار</button></form>

<h2 class="section">الأسئلة ({{ $quiz->questions->count() }})</h2>
@foreach($quiz->questions as $i => $q)
    <details class="question">
        <summary>{{ $i + 1 }}. {{ $q->body }} <span class="muted small">({{ \App\Models\Question::TYPES[$q->type] }} · {{ $q->points }} درجة)</span></summary>
        @include('admin.curriculum.question-form', ['question' => $q, 'action' => route('admin.questions.update', $q), 'method' => 'put'])
        <form method="post" action="{{ route('admin.questions.destroy', $q) }}">@csrf @method('delete')<button class="link" style="color:var(--danger)" data-confirm="حذف السؤال؟">حذف السؤال</button></form>
    </details>
@endforeach

<div class="box section">
    <h3>إضافة سؤال</h3>
    @include('admin.curriculum.question-form', ['question' => new \App\Models\Question(['type' => 'single', 'options' => [], 'correct' => []]), 'action' => route('admin.questions.store', $quiz), 'method' => 'post'])
</div>
@endsection
