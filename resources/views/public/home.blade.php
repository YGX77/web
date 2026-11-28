@extends('layouts.app')
@section('content')
<section class="hero">
    <h1>{{ setting('site_name', config('app.name')) }}</h1>
    <p>{{ setting('home_intro') }}</p>
    <form action="{{ route('courses.index') }}" class="row" style="max-width:560px">
        <input type="search" name="q" placeholder="ابحث عن دورة أو برنامج..." style="flex:1">
        <button class="btn">بحث</button>
    </form>
    <p class="row" style="margin-top:16px">
        <a class="btn btn-outline" style="color:#fff;border-color:#fff" href="{{ route('courses.index', ['type' => 'recorded']) }}">الدورات المسجلة</a>
        <a class="btn btn-outline" style="color:#fff;border-color:#fff" href="{{ route('courses.index', ['type' => 'live']) }}">الدورات المباشرة</a>
        <a class="btn btn-outline" style="color:#fff;border-color:#fff" href="{{ route('courses.index', ['type' => 'program']) }}">البرامج المتكاملة</a>
    </p>
</section>

@if($featured->isNotEmpty())
<section class="section">
    <div class="row between"><h2>أبرز الدورات والبرامج</h2><a href="{{ route('courses.index') }}">عرض الكل</a></div>
    <div class="grid">@foreach($featured as $course) @include('partials.course-card') @endforeach</div>
</section>
@endif

@if($programs->isNotEmpty())
<section class="section">
    <h2>البرامج التدريبية المتكاملة</h2>
    <div class="grid">@foreach($programs as $course) @include('partials.course-card') @endforeach</div>
</section>
@endif

<section class="section">
    <div class="row between"><h2>أحدث الدورات</h2><a href="{{ route('courses.index') }}">عرض الكل</a></div>
    <div class="grid">@foreach($latest as $course) @include('partials.course-card') @endforeach</div>
</section>

@if($events->isNotEmpty())
<section class="section">
    <div class="row between"><h2>الفعاليات القادمة</h2><a href="{{ route('events.index') }}">كل الفعاليات</a></div>
    <div class="grid">
        @foreach($events as $event)
            <div class="box"><span class="tag">{{ $event->typeLabel() }}</span><h3><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h3><div class="muted">{{ $event->starts_at->format('Y-m-d H:i') }} — {{ $event->location }}</div></div>
        @endforeach
    </div>
</section>
@endif

@if($testimonials->isNotEmpty())
<section class="section">
    <div class="row between"><h2>آراء المتدربين</h2><a href="{{ route('testimonials.index') }}">المزيد</a></div>
    <div class="grid">
        @foreach($testimonials as $t)
            <blockquote class="box">"{{ $t->body }}"<footer class="muted">— {{ $t->name }} {{ $t->title ? '، '.$t->title : '' }} {{ str_repeat('★', $t->rating) }}</footer></blockquote>
        @endforeach
    </div>
</section>
@endif

@if($posts->isNotEmpty())
<section class="section">
    <div class="row between"><h2>من المدونة</h2><a href="{{ route('blog.index') }}">كل المقالات</a></div>
    <div class="grid">@foreach($posts as $post)<div class="box"><h3><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></h3><p class="muted">{{ $post->excerpt }}</p></div>@endforeach</div>
</section>
@endif

<section class="section box row between">
    <div><h2>هل لديك شهادة صادرة عن المعهد؟</h2><p class="muted">تحقق من صحتها باستخدام رمز التحقق المطبوع عليها.</p></div>
    <a class="btn" href="{{ route('certificates.verify') }}">التحقق من شهادة</a>
</section>
@endsection
