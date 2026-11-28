@extends('layouts.app', ['title' => 'الدعم الفني والإداري'])
@section('student')
<div class="row between"><h1>الدعم الفني والإداري</h1><a class="btn" href="{{ route('student.support.create') }}">طلب دعم جديد</a></div>
<div class="table-wrap"><table>
    <tr><th>#</th><th>الموضوع</th><th>القسم</th><th>الحالة</th><th>آخر تحديث</th></tr>
    @forelse($tickets as $t)
        <tr><td>{{ $t->id }}</td><td><a href="{{ route('student.support.show', $t) }}">{{ $t->subject }}</a></td><td>{{ \App\Models\Ticket::DEPARTMENTS[$t->department] ?? $t->department }}</td><td><span class="status status-{{ $t->status }}">{{ \App\Models\Ticket::STATUSES[$t->status] }}</span></td><td>{{ $t->last_reply_at?->diffForHumans() }}</td></tr>
    @empty <tr><td colspan="5">لا توجد طلبات دعم.</td></tr> @endforelse
</table></div>
@endsection
