@extends('layouts.admin', ['title' => 'متدربو: '.$course->title])
@section('actions')<a class="btn btn-ghost btn-sm" href="{{ route('admin.curriculum', $course) }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-back']) المنهج</a>@endsection
@section('content')
<form class="filters"><input type="search" name="q" value="{{ request('q') }}" placeholder="بحث بالاسم أو البريد"><button class="btn btn-outline">بحث</button></form>
<div class="table-wrap"><table>
    <tr><th>المتدرب</th><th>الحالة</th><th>التقدم</th><th>آخر نشاط</th>@foreach($quizzes as $q)<th>{{ $q->title }}</th>@endforeach<th>اكتمل</th>@if(auth()->user()->can('certificates.manage') && feature('certificates'))<th></th>@endif</tr>
    @forelse($enrollments as $e)
        <tr>
            <td>{{ $e->user->name }}<div class="small muted">{{ $e->user->email }}</div></td>
            <td><span class="status status-{{ $e->status }}">{{ $e->statusLabel() }}</span></td>
            <td>{{ $e->progress }}%<div class="progress"><span style="width:{{ $e->progress }}%"></span></div></td>
            <td>{{ $e->last_accessed_at?->diffForHumans() ?? '—' }}</td>
            @foreach($quizzes as $q)
                @php($a = optional($attempts->get($e->user_id))->firstWhere('quiz_id', $q->id))
                <td>{!! $a ? ($a->passed ? '<span class="done">'.$a->best.'%</span>' : $a->best.'%') : '—' !!}</td>
            @endforeach
            <td>{{ $e->completed_at?->format('Y-m-d') ?? '—' }}</td>
            @if(auth()->user()->can('certificates.manage') && feature('certificates'))
                <td><form method="post" action="{{ route('admin.certificates.issue') }}">@csrf<input type="hidden" name="user_id" value="{{ $e->user_id }}"><input type="hidden" name="course_id" value="{{ $course->id }}"><button class="link" data-confirm="إصدار شهادة يدوياً؟">إصدار شهادة</button></form></td>
            @endif
        </tr>
    @empty <tr><td colspan="10">لا يوجد متدربون.</td></tr> @endforelse
</table></div>
{{ $enrollments->links() }}
@endsection
