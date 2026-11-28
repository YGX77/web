@extends('layouts.app', ['title' => 'المكتبة التعليمية'])
@section('content')
<h1>المكتبة التعليمية</h1>
@include('public.partials.post-filters')
<div class="table-wrap">
<table>
    <tr><th>المادة</th><th>الوصف</th><th></th></tr>
    @forelse($posts as $post)
        <tr>
            <td><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a> @if($post->members_only)<span class="tag">للأعضاء</span>@endif</td>
            <td class="muted">{{ $post->excerpt }}</td>
            <td>@if($post->file_path)<a class="btn btn-sm" href="{{ route('library.download', $post) }}">تحميل</a>@endif</td>
        </tr>
    @empty <tr><td colspan="3">لا توجد مواد.</td></tr> @endforelse
</table>
</div>
{{ $posts->links() }}
@endsection
