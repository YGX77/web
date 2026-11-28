@extends('layouts.app', ['title' => 'طلب دعم جديد'])
@section('student')
<h1>طلب دعم جديد</h1>
<form method="post" action="{{ route('student.support.store') }}" enctype="multipart/form-data" class="box form-grid">
    @csrf
    <div><label>القسم</label><select name="department">@foreach(\App\Models\Ticket::DEPARTMENTS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <div><label>الدورة (اختياري)</label><select name="course_id"><option value="">—</option>@foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach</select></div>
    <div class="full"><label>الموضوع</label><input type="text" name="subject" value="{{ old('subject') }}" required></div>
    <div class="full"><label>التفاصيل</label><textarea name="body" required>{{ old('body') }}</textarea></div>
    <div><label>مرفق (صورة / PDF)</label><input type="file" name="attachment"></div>
    <div class="full"><button class="btn">إرسال</button></div>
</form>
@endsection
