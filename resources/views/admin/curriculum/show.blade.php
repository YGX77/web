@extends('layouts.admin', ['title' => 'منهج: '.$course->title])
@section('actions')<a class="btn btn-outline btn-sm" href="{{ route('admin.courses.learners', $course) }}">@include('partials.icon', ['name' => 'users']) المتدربون والتقدم</a><a class="btn btn-outline btn-sm" href="{{ route('courses.show', $course) }}" target="_blank">@include('partials.icon', ['name' => 'external']) معاينة الصفحة</a><a class="btn btn-ghost btn-sm" href="{{ route('admin.resources.edit', ['courses', $course->id]) }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-back']) بيانات الدورة</a>@endsection
@section('content')
<p class="muted">الهيكل: المستويات ← الوحدات ← الدروس (فيديو / محاضرة مباشرة / نص / ملف) + الاختبارات. غيّر أرقام الترتيب ثم اضغط «حفظ الترتيب».</p>

<form method="post" action="{{ route('admin.curriculum.reorder', $course) }}" id="reorder">@csrf</form>

@foreach($course->levels as $level)
    <div class="builder-level">
        <div class="row between">
            <h2>{{ $level->title }}</h2>
            <div class="row">
                <label class="small">ترتيب <input form="reorder" type="number" name="positions[levels][{{ $level->id }}]" value="{{ $level->position }}" style="width:70px"></label>
                <details><summary>تعديل المستوى</summary>
                    <form method="post" action="{{ route('admin.levels.update', $level) }}" class="stack">@csrf @method('put')
                        <input type="text" name="title" value="{{ $level->title }}" required><textarea name="description">{{ $level->description }}</textarea><button class="btn btn-sm">حفظ</button>
                    </form>
                    <form method="post" action="{{ route('admin.levels.destroy', $level) }}">@csrf @method('delete')<button class="link" style="color:var(--danger)" data-confirm="حذف المستوى بكل وحداته ودروسه؟">حذف المستوى</button></form>
                </details>
            </div>
        </div>

        @foreach($level->modules as $module)
            <div class="builder-module">
                <div class="row between">
                    <h3>{{ $module->title }}</h3>
                    <div class="row">
                        <label class="small">ترتيب <input form="reorder" type="number" name="positions[modules][{{ $module->id }}]" value="{{ $module->position }}" style="width:70px"></label>
                        <a class="btn btn-sm" href="{{ route('admin.lessons.create', $module) }}">+ درس</a>
                        <details><summary>تعديل الوحدة</summary>
                            <form method="post" action="{{ route('admin.modules.update', $module) }}" class="stack">@csrf @method('put')
                                <input type="text" name="title" value="{{ $module->title }}" required>
                                <select name="level_id">@foreach($course->levels as $l)<option value="{{ $l->id }}" @selected($l->id === $module->level_id)>{{ $l->title }}</option>@endforeach</select>
                                <textarea name="description">{{ $module->description }}</textarea><button class="btn btn-sm">حفظ</button>
                            </form>
                            <form method="post" action="{{ route('admin.modules.destroy', $module) }}">@csrf @method('delete')<button class="link" style="color:var(--danger)" data-confirm="حذف الوحدة ودروسها؟">حذف الوحدة</button></form>
                        </details>
                    </div>
                </div>
                <table>
                    @forelse($module->lessons as $lesson)
                        <tr>
                            <td style="width:80px"><input form="reorder" type="number" name="positions[lessons][{{ $lesson->id }}]" value="{{ $lesson->position }}" style="width:70px"></td>
                            <td><a href="{{ route('admin.lessons.edit', $lesson) }}">{{ $lesson->title }}</a> @if($lesson->is_preview)<span class="tag">معاينة مجانية</span>@endif</td>
                            <td>{{ $lesson->typeLabel() }} @if($lesson->live_starts_at)({{ $lesson->live_starts_at->format('Y-m-d H:i') }})@endif</td>
                            <td>{{ $lesson->attachments->count() }} ملف</td>
                        </tr>
                    @empty <tr><td class="muted">لا توجد دروس بعد.</td></tr> @endforelse
                    @foreach($module->quizzes as $quiz)
                        <tr><td></td><td colspan="3">📝 <a href="{{ route('admin.quizzes.edit', $quiz) }}">{{ $quiz->title }}</a></td></tr>
                    @endforeach
                </table>
            </div>
        @endforeach

        <details><summary>+ إضافة وحدة لهذا المستوى</summary>
            <form method="post" action="{{ route('admin.modules.store', $course) }}" class="row">@csrf
                <input type="hidden" name="level_id" value="{{ $level->id }}"><input type="text" name="title" placeholder="عنوان الوحدة" required style="flex:1"><button class="btn btn-sm">إضافة</button>
            </form>
        </details>
    </div>
@endforeach

@foreach($orphanModules as $module)
    <div class="builder-module"><b>{{ $module->title }}</b> (بدون مستوى) — <a href="{{ route('admin.lessons.create', $module) }}">+ درس</a></div>
@endforeach

<div class="row section">
    <button form="reorder" class="btn btn-outline">حفظ الترتيب</button>
</div>

<div class="grid-2">
    <div class="box">
        <h3>إضافة مستوى</h3>
        <form method="post" action="{{ route('admin.levels.store', $course) }}" class="stack">@csrf
            <input type="text" name="title" placeholder="مثال: المستوى الثاني — المتقدم" required><textarea name="description" placeholder="وصف (اختياري)"></textarea><button class="btn btn-sm">إضافة</button>
        </form>
    </div>
    <div class="box">
        <h3>الاختبارات والتقييمات</h3>
        <ul>@foreach($course->quizzes as $quiz)<li><a href="{{ route('admin.quizzes.edit', $quiz) }}">{{ $quiz->title }}</a> — {{ $quiz->questions->count() }} سؤال @if($quiz->is_final)<span class="tag">نهائي</span>@endif</li>@endforeach</ul>
        <form method="post" action="{{ route('admin.quizzes.store', $course) }}" class="stack">@csrf
            <input type="text" name="title" placeholder="عنوان الاختبار" required>
            <select name="module_id"><option value="">اختبار عام للدورة</option>@foreach($course->levels->flatMap->modules as $m)<option value="{{ $m->id }}">بعد: {{ $m->title }}</option>@endforeach</select>
            <label>درجة النجاح % <input type="number" name="pass_score" value="60" min="0" max="100"></label>
            <label class="checkbox"><input type="checkbox" name="is_required" value="1" checked> إلزامي للشهادة</label>
            <label class="checkbox"><input type="checkbox" name="is_final" value="1"> اختبار نهائي (يحدد التقدير)</label>
            <button class="btn btn-sm">إنشاء اختبار</button>
        </form>
    </div>
</div>
@endsection
