@extends('layouts.app', ['title' => 'من نحن'])
@section('content')
<h1>من نحن</h1>
<div class="box stack">
    <div>{!! nl2br(e(setting('about_body'))) !!}</div>
    @if(setting('about_vision'))<h2>رؤيتنا</h2><p>{!! nl2br(e(setting('about_vision'))) !!}</p>@endif
    @if(setting('about_mission'))<h2>رسالتنا</h2><p>{!! nl2br(e(setting('about_mission'))) !!}</p>@endif
    @if(lines(setting('about_goals')))<h2>أهدافنا</h2><ul>@foreach(lines(setting('about_goals')) as $goal)<li>{{ $goal }}</li>@endforeach</ul>@endif
</div>
@endsection
