@extends('layouts.app', ['title' => setting('founder_name', 'الدكتور أحمد جاد أبو الوفا')])
@section('content')
<h1>{{ setting('founder_name', 'الدكتور أحمد جاد أبو الوفا') }}</h1>
<p class="muted">{{ setting('founder_title') }}</p>
<div class="grid-2">
    <div class="box"><h2>السيرة الذاتية</h2>{!! nl2br(e(setting('founder_bio'))) !!}</div>
    <div class="box">
        @if(lines(setting('founder_experience')))<h2>الخبرات</h2><ul>@foreach(lines(setting('founder_experience')) as $x)<li>{{ $x }}</li>@endforeach</ul>@endif
        @if(lines(setting('founder_fields')))<h2>المجالات التدريبية</h2><ul>@foreach(lines(setting('founder_fields')) as $x)<li>{{ $x }}</li>@endforeach</ul>@endif
    </div>
</div>
@if($courses->isNotEmpty())
<section class="section"><h2>دورات الدكتور</h2><div class="course-grid">@foreach($courses as $course) @include('partials.course-card') @endforeach</div></section>
@endif
@endsection
