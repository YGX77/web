@extends('layouts.app', ['title' => 'الدروس المفضلة'])
@section('student')
<h1>الدروس المفضلة</h1>
<div class="table-wrap"><table>
    <tr><th>الدرس</th><th>الدورة</th></tr>
    @forelse($lessons as $lesson)
        <tr><td><a href="{{ route('learn.lesson', [$lesson->course, $lesson]) }}">{{ $lesson->title }}</a></td><td>{{ $lesson->course->title }}</td></tr>
    @empty <tr><td colspan="2">لم تضف أي درس للمفضلة بعد.</td></tr> @endforelse
</table></div>
@endsection
