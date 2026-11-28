@extends('layouts.app', ['title' => 'المدونة'])
@section('content')
<h1>المدونة</h1>
@include('public.partials.post-filters')
<div class="grid">
    @forelse($posts as $post)
        <article class="card">
            @if($post->thumbnail)<img src="{{ asset('storage/'.$post->thumbnail) }}" alt="" loading="lazy">@endif
            <div class="card-body"><h3><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></h3><p class="muted">{{ $post->excerpt }}</p><div class="small muted">{{ $post->published_at?->format('Y-m-d') }}</div></div>
        </article>
    @empty <p>لا توجد مقالات.</p> @endforelse
</div>
{{ $posts->links() }}
@endsection
