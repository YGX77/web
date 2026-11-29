@extends('layouts.app', ['title' => 'آراء وتجارب المتدربين'])
@section('content')
<h1>آراء وتجارب المتدربين</h1>
<div class="grid">
    @forelse($testimonials as $t)
        <blockquote class="box">
            <div>{{ str_repeat('★', $t->rating) }}{{ str_repeat('☆', 5 - $t->rating) }}</div>
            <p>"{{ $t->body }}"</p>
            <footer class="muted">— {{ $t->name }}{{ $t->title ? '، '.$t->title : '' }} @if($t->course) · <a href="{{ route('courses.show', $t->course) }}">{{ $t->course->title }}</a>@endif</footer>
            @if($t->video_url)<a href="{{ $t->video_url }}" target="_blank" rel="noopener">مشاهدة الفيديو</a>@endif
        </blockquote>
    @empty <p>لا توجد آراء بعد.</p> @endforelse
</div>
{{ $testimonials->links() }}

@feature('testimonials_submit')
<section class="section box">
    <h2>شاركنا تجربتك</h2>
    @if(! feature('testimonials_submit'))
        <p class="muted">استقبال الآراء متوقف حالياً.</p>
    @elseif(auth()->check())
        <form method="post" action="{{ route('testimonials.store') }}" class="form-grid">
            @csrf
            <div><label>الدورة</label><select name="course_id"><option value="">—</option>@foreach($myCourses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach</select></div>
            <div><label>التقييم</label><select name="rating">@for($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} ★</option>@endfor</select></div>
            <div><label>الصفة / البلد</label><input type="text" name="title"></div>
            <div class="full"><label>رأيك</label><textarea name="body" required minlength="10"></textarea></div>
            <div><button class="btn">إرسال</button></div>
        </form>
    @else
        <p><a href="{{ route('login') }}">سجّل الدخول</a> لمشاركة تجربتك.</p>
    @endif
</section>
@endfeature
@endsection
