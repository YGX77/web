@extends('layouts.admin', ['title' => $lesson->exists ? 'تعديل درس: '.$lesson->title : 'درس جديد في '.$module->title])
@section('actions')@if($lesson->exists)<a class="btn btn-outline btn-sm" href="{{ route('learn.lesson', [$course, $lesson]) }}" target="_blank">@include('partials.icon', ['name' => 'external']) معاينة</a>@endif<a class="btn btn-ghost btn-sm" href="{{ route('admin.curriculum', $course) }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-back']) منهج {{ $course->title }}</a>@endsection
@section('content')
<form method="post" action="{{ $lesson->exists ? route('admin.lessons.update', $lesson) : route('admin.lessons.store', $module) }}" class="box">
    @csrf @if($lesson->exists) @method('put') @endif
    <div class="form-grid">
        <div><label>العنوان</label><input type="text" name="title" value="{{ old('title', $lesson->title) }}" required></div>
        <div><label>نوع الدرس</label><select name="type">@foreach(\App\Models\Lesson::TYPES as $k => $v)<option value="{{ $k }}" @selected(old('type', $lesson->type) === $k)>{{ $v }}</option>@endforeach</select></div>
        @if($lesson->exists)
            <div><label>الوحدة</label><select name="module_id">@foreach($course->modules as $m)<option value="{{ $m->id }}" @selected($m->id === $lesson->module_id)>{{ $m->level?->title }} / {{ $m->title }}</option>@endforeach</select></div>
        @endif
        <div><label>الترتيب</label><input type="number" name="position" value="{{ old('position', $lesson->position) }}"></div>

        <div data-show-when="type=video" class="full form-grid">
            <div><label>رابط الفيديو</label><input type="url" name="video_url" value="{{ old('video_url', $lesson->video_url) }}" dir="ltr" placeholder="YouTube (غير مدرج) / Vimeo / Bunny / رابط mp4 أو m3u8">
                <div class="field-help">لحماية المحتوى يُنصح باستخدام Vimeo أو Bunny Stream مع تقييد النطاق (Domain restriction).</div></div>
            <div><label>المدة (دقائق)</label><input type="number" step="any" name="duration_minutes" value="{{ old('duration_minutes', $lesson->duration_seconds ? round($lesson->duration_seconds / 60, 1) : '') }}"></div>
        </div>

        <div data-show-when="type=live" class="full form-grid">
            <div><label>موعد المحاضرة</label><input type="datetime-local" name="live_starts_at" value="{{ old('live_starts_at', $lesson->live_starts_at?->format('Y-m-d\TH:i')) }}"></div>
            <div><label>المدة (دقائق)</label><input type="number" name="live_duration_minutes" value="{{ old('live_duration_minutes', $lesson->live_duration_minutes) }}"></div>
            <div><label>رابط الحضور (Zoom / Meet / Teams)</label><input type="url" name="meeting_url" value="{{ old('meeting_url', $lesson->meeting_url) }}" dir="ltr"></div>
            <div><label>رابط التسجيل بعد المحاضرة</label><input type="url" name="recording_url" value="{{ old('recording_url', $lesson->recording_url) }}" dir="ltr"></div>
        </div>

        <div class="full"><label>المحتوى / الشرح (HTML)</label><textarea name="content" class="editor">{{ old('content', $lesson->content) }}</textarea></div>
        <div><label>متاح بعد (أيام من التسجيل)</label><input type="number" name="drip_days" value="{{ old('drip_days', $lesson->drip_days) }}"><div class="field-help">فارغ = متاح فوراً</div></div>
        <div><label class="checkbox"><input type="checkbox" name="is_preview" value="1" @checked(old('is_preview', $lesson->is_preview))> معاينة مجانية لغير المسجلين</label></div>
    </div>
    <div class="form-actions"><button class="btn btn-navy">حفظ الدرس</button></div>
</form>

@if($lesson->exists)
    <div class="box section">
        <h3>الملفات والمواد التعليمية (PDF وغيرها)</h3>
        <table>
            @foreach($lesson->attachments as $file)
                <tr><td>{{ $file->title }}</td><td>{{ $file->downloadable ? 'قابل للتحميل' : 'عرض فقط' }}</td><td>{{ number_format($file->size / 1024) }} KB</td>
                    <td><form method="post" action="{{ route('admin.attachments.destroy', $file) }}">@csrf @method('delete')<button class="link" data-confirm="حذف الملف؟">حذف</button></form></td></tr>
            @endforeach
        </table>
        <form method="post" action="{{ route('admin.attachments.store', $lesson) }}" enctype="multipart/form-data" class="row">@csrf
            <input type="text" name="title" placeholder="عنوان الملف (اختياري)"><input type="file" name="file" required>
            <label class="checkbox"><input type="checkbox" name="downloadable" value="1" checked> مسموح بالتحميل</label>
            <button class="btn btn-sm">رفع</button>
        </form>
        <p class="field-help">تُخزَّن الملفات في مساحة خاصة ولا يمكن الوصول إليها إلا للمتدربين المسجلين.</p>
    </div>
    <form method="post" action="{{ route('admin.lessons.destroy', $lesson) }}" class="section">@csrf @method('delete')<button class="btn btn-danger" data-confirm="حذف الدرس نهائياً؟">حذف الدرس</button></form>
@endif
@endsection
