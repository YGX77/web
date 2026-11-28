@extends('layouts.admin', ['title' => 'لوحة التحكم'])
@section('content')
@if($stats)
<div class="stats">@foreach($stats as $label => $value)<div class="stat"><b>{{ $value }}</b>{{ $label }}</div>@endforeach</div>
@endif

<div class="grid-2 section">
    @if($pendingTransfers->isNotEmpty())
    <div class="box">
        <h2>تحويلات بنكية بانتظار المراجعة</h2>
        <table>@foreach($pendingTransfers as $p)<tr><td>{{ $p->order->user->name }}</td><td>{{ money($p->amount, $p->currency) }}</td><td><a href="{{ route('admin.orders.show', $p->order) }}">مراجعة</a></td></tr>@endforeach</table>
    </div>
    @endif
    @if($recentOrders->isNotEmpty())
    <div class="box">
        <div class="row between"><h2>أحدث الطلبات</h2><a href="{{ route('admin.orders.index') }}">الكل</a></div>
        <table>@foreach($recentOrders as $o)<tr><td><a href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a></td><td>{{ $o->user->name }}</td><td>{{ money($o->total, $o->currency) }}</td><td><span class="status status-{{ $o->status }}">{{ $o->statusLabel() }}</span></td></tr>@endforeach</table>
    </div>
    @endif
    <div class="box">
        <div class="row between"><h2>الدورات</h2>@can('courses.manage-any')<a href="{{ route('admin.resources.create', 'courses') }}">+ دورة جديدة</a>@endcan</div>
        <table>@foreach($courses as $c)<tr><td>{{ $c->title }}</td><td>{{ $c->typeLabel() }}</td><td>{{ $c->lessons_count }} درس</td><td>{{ $c->enrollments_count }} متدرب</td><td><a href="{{ route('admin.curriculum', $c) }}">المنهج</a></td></tr>@endforeach</table>
    </div>
    <div class="box">
        <h2>المحاضرات المباشرة القادمة</h2>
        @forelse($upcomingLive as $l)<div>{{ $l->live_starts_at->format('Y-m-d H:i') }} — {{ $l->title }} <span class="muted">({{ $l->course->title }})</span> <a href="{{ route('admin.lessons.edit', $l) }}">تعديل</a></div>
        @empty <p class="muted">لا توجد محاضرات مجدولة.</p> @endforelse
    </div>
</div>
@endsection
