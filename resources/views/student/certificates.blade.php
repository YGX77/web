@extends('layouts.app', ['title' => 'شهاداتي'])
@section('student')
<h1>شهاداتي</h1>
<div class="table-wrap"><table>
    <tr><th>الشهادة</th><th>التقدير</th><th>تاريخ الإصدار</th><th>رمز التحقق</th><th></th></tr>
    @forelse($certificates as $c)
        <tr><td>{{ $c->title }}</td><td>{{ $c->grade ?? '—' }}</td><td>{{ $c->issued_at->format('Y-m-d') }}</td><td dir="ltr">{{ $c->code }}</td>
            <td>@if($c->isValid())<a class="btn btn-sm" href="{{ route('certificates.show', $c->code) }}">عرض / تحميل</a>@else<span class="status status-cancelled">ملغاة</span>@endif</td></tr>
    @empty <tr><td colspan="5">لا توجد شهادات بعد.</td></tr> @endforelse
</table></div>
@if($inProgress->isNotEmpty())
    <h2 class="section">قيد الإنجاز</h2>
    <ul>@foreach($inProgress as $e)<li><a href="{{ route('learn.course', $e->course) }}">{{ $e->course->title }}</a> — {{ $e->progress }}%</li>@endforeach</ul>
@endif
@endsection
