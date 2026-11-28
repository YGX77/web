@extends('layouts.app', ['title' => 'المواعيد والتسجيلات'])
@section('student')
<h1>مواعيد المحاضرات واللقاءات</h1>
<div class="table-wrap"><table>
    <tr><th>الموعد</th><th>العنوان</th><th>النوع</th><th>الدورة</th></tr>
    @forelse($sessions as $s)
        <tr><td>{{ $s['at']->format('Y-m-d H:i') }}</td><td><a href="{{ $s['url'] }}">{{ $s['title'] }}</a> @if($s['live'])<span class="badge">مباشر الآن</span>@endif</td><td>{{ $s['kind'] }}</td><td>{{ $s['course'] }}</td></tr>
    @empty <tr><td colspan="4">لا توجد مواعيد قادمة.</td></tr> @endforelse
</table></div>
<h2 class="section">تسجيلات المحاضرات المباشرة</h2>
<div class="table-wrap"><table>
    <tr><th>المحاضرة</th><th>الدورة</th><th>التاريخ</th></tr>
    @forelse($recordings as $lesson)
        <tr><td><a href="{{ route('learn.lesson', [$lesson->course, $lesson]) }}">{{ $lesson->title }}</a></td><td>{{ $lesson->course->title }}</td><td>{{ $lesson->live_starts_at?->format('Y-m-d') }}</td></tr>
    @empty <tr><td colspan="3">لا توجد تسجيلات بعد.</td></tr> @endforelse
</table></div>
@endsection
