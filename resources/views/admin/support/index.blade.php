@extends('layouts.admin', ['title' => 'تذاكر الدعم'])
@section('content')
<form class="filters">
    <select name="status"><option value="">كل الحالات</option>@foreach(\App\Models\Ticket::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
    <select name="department"><option value="">كل الأقسام</option>@foreach(\App\Models\Ticket::DEPARTMENTS as $k => $v)<option value="{{ $k }}" @selected(request('department') === $k)>{{ $v }}</option>@endforeach</select>
    <button class="btn btn-outline">تصفية</button>
</form>
<div class="table-wrap"><table>
    <tr><th>#</th><th>الموضوع</th><th>المتدرب</th><th>القسم</th><th>المسؤول</th><th>الحالة</th><th>آخر رد</th></tr>
    @forelse($tickets as $t)
        <tr><td>{{ $t->id }}</td><td><a href="{{ route('admin.tickets.show', $t) }}">{{ $t->subject }}</a></td><td>{{ $t->user->name }}</td>
            <td>{{ \App\Models\Ticket::DEPARTMENTS[$t->department] ?? '' }}</td><td>{{ $t->assignee?->name ?? '—' }}</td>
            <td><span class="status status-{{ $t->status }}">{{ \App\Models\Ticket::STATUSES[$t->status] }}</span></td><td>{{ $t->last_reply_at?->diffForHumans() }}</td></tr>
    @empty <tr><td colspan="7">لا توجد تذاكر.</td></tr> @endforelse
</table></div>
{{ $tickets->links() }}
@endsection
