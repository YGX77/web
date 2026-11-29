@extends('layouts.app', ['title' => $post->meta_title ?: $post->title, 'metaDescription' => $post->meta_description ?: $post->excerpt, 'ogImage' => $post->thumbnail ? asset('storage/'.$post->thumbnail) : null])
@section('content')
<article class="box stack" style="max-width:860px;margin:auto">
    <span class="tag">{{ \App\Models\Post::TYPES[$post->type] }}</span>
    <h1>{{ $post->title }}</h1>
    <div class="muted small">{{ $post->published_at?->format('Y-m-d') }} @if($post->author) · {{ $post->author->name }} @endif</div>
    @if($post->thumbnail)<img src="{{ asset('storage/'.$post->thumbnail) }}" alt="">@endif
    @if($locked)
        <p>{{ $post->excerpt }}</p>
        <div class="alert info">هذا المحتوى متاح للأعضاء المسجلين. <a href="{{ route('login') }}">سجّل الدخول</a>@feature('registration') أو <a href="{{ route('register') }}">أنشئ حساباً مجانياً</a>@endfeature.</div>
    @else
        <div>{!! $post->body !!}</div>
        @if($post->file_path)<a class="btn" href="{{ route('library.download', $post) }}">تحميل الملف</a>@endif
    @endif
</article>
@if($related->isNotEmpty())
<section class="section"><h2>اقرأ أيضاً</h2><div class="grid">@foreach($related as $r)<div class="box"><a href="{{ route('blog.show', $r) }}">{{ $r->title }}</a></div>@endforeach</div></section>
@endif
@endsection
