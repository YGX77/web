@extends('layouts.admin', ['title' => 'تذاكر الدعم'])
@section('subtitle', number_format($tickets->total()).' تذكرة')
@section('content')
@php($filtered = collect(request()->only(['status', 'department']))->filter()->isNotEmpty())
<div class="data-card">
    <div class="toolbar">
        <form class="filters" data-autosubmit>
            <select name="status" aria-label="الحالة"><option value="">كل الحالات</option>@foreach(\App\Models\Ticket::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
            <select name="department" aria-label="القسم"><option value="">كل الأقسام</option>@foreach(\App\Models\Ticket::DEPARTMENTS as $k => $v)<option value="{{ $k }}" @selected(request('department') === $k)>{{ $v }}</option>@endforeach</select>
            <button class="btn btn-outline">@include('partials.icon', ['name' => 'filter']) تصفية</button>
            @if($filtered)<a class="btn btn-ghost" href="{{ route('admin.tickets.index') }}">مسح</a>@endif
        </form>
    </div>
    @if($tickets->isEmpty())
        <div class="empty-state">@include('partials.icon', ['name' => 'headset'])<h3>لا توجد تذاكر{{ $filtered ? ' مطابقة' : '' }}</h3><p>تظهر هنا طلبات الدعم التي يرسلها المتدربون من حساباتهم.</p></div>
    @else
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>الموضوع</th><th>المتدرب</th><th>القسم</th><th>المسؤول</th><th>الحالة</th><th>آخر رد</th></tr></thead>
        <tbody>@foreach($tickets as $t)
            <tr><td class="num muted">{{ $t->id }}</td><td><a href="{{ route('admin.tickets.show', $t) }}"><b>{{ $t->subject }}</b></a></td><td>{{ $t->user->name }}</td>
                <td>{{ \App\Models\Ticket::DEPARTMENTS[$t->department] ?? '' }}</td><td>{{ $t->assignee?->name ?? '—' }}</td>
                <td><span class="status status-{{ $t->status }}">{{ \App\Models\Ticket::STATUSES[$t->status] }}</span></td><td class="muted">{{ $t->last_reply_at?->diffForHumans() }}</td></tr>
        @endforeach</tbody>
    </table></div>
    @if($tickets->hasPages()){{ $tickets->links() }}@endif
    @endif
</div>
@endsection
