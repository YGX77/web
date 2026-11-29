@extends('layouts.admin', ['title' => 'لوحة التحكم'])
@section('subtitle'){{ now()->translatedFormat('l j F Y') }} — أهلاً {{ auth()->user()->name }}@endsection
@section('actions')
    @can('courses.manage-any')<a class="btn btn-navy" href="{{ route('admin.resources.create', 'courses') }}">@include('partials.icon', ['name' => 'plus']) دورة جديدة</a>@endcan
    @can('orders.manage')<a class="btn btn-outline" href="{{ route('admin.orders.index') }}">@include('partials.icon', ['name' => 'receipt']) الطلبات</a>@endcan
@endsection
@section('content')
@php
    $kpiMeta = [
        'مبيعات هذا الشهر' => ['trend', route('admin.payments.index')],
        'إجمالي المبيعات' => ['chart', null],
        'تحويلات بانتظار المراجعة' => ['card', route('admin.payments.index'), true],
        'أقساط متأخرة' => ['clock', route('admin.orders.index'), true],
        'المتدربون' => ['users', route('admin.resources.index', 'students')],
        'تسجيلات نشطة' => ['list', route('admin.resources.index', 'enrollments')],
        'تسجيلات هذا الشهر' => ['activity', null],
        'تذاكر مفتوحة' => ['headset', feature('support_tickets') ? route('admin.tickets.index') : null, true],
    ];
    $stats = ['الدورات المنشورة' => $publishedCourses] + $stats;
    $kpiMeta['الدورات المنشورة'] = ['book', auth()->user()->can('courses.manage-any') ? route('admin.resources.index', 'courses') : null];
    $sar = fn ($v) => number_format($v);
@endphp

<div class="kpis">
    @foreach($stats as $label => $value)
        @php([$icon, $href] = $kpiMeta[$label] ?? ['list', null])
        @php($alert = ! empty($kpiMeta[$label][2]) && (int) $value > 0)
        <div @class(['kpi', 'is-alert' => $alert])>
            <span class="kpi-icon">@include('partials.icon', ['name' => $icon])</span>
            <div>
                <span class="kpi-label">{{ $label }}</span>
                <span class="kpi-value">{{ $value }}</span>
                @if($href)<a class="kpi-link" href="{{ $href }}">عرض التفاصيل</a>@endif
            </div>
        </div>
    @endforeach
</div>

@if($revenueChart || $enrollmentChart)
<div @class(['dash-grid' => $revenueChart && $enrollmentChart])>
    @if($revenueChart)
    <section class="box">
        <div class="panel-head"><h2>الإيرادات المحصّلة</h2><span class="muted small">آخر 6 أشهر · {{ config('lms.currency') }}</span></div>
        @if(collect($revenueChart)->sum('value') > 0)
            @include('admin.partials.bar-chart', ['data' => $revenueChart, 'label' => 'الإيرادات المحصلة شهرياً', 'format' => $sar])
        @else
            <div class="empty-state">@include('partials.icon', ['name' => 'chart'])<p>لا توجد مدفوعات مكتملة خلال آخر 6 أشهر.</p></div>
        @endif
    </section>
    @endif
    @if($enrollmentChart)
    <section class="box">
        <div class="panel-head"><h2>التسجيلات الجديدة</h2><span class="muted small">آخر 6 أشهر</span></div>
        @if(collect($enrollmentChart)->sum('value') > 0)
            @include('admin.partials.bar-chart', ['data' => $enrollmentChart, 'label' => 'التسجيلات الجديدة شهرياً', 'gold' => true])
        @else
            <div class="empty-state">@include('partials.icon', ['name' => 'users'])<p>لا توجد تسجيلات خلال آخر 6 أشهر.</p></div>
        @endif
    </section>
    @endif
</div>
@endif

@if($pendingTransfers->isNotEmpty())
<section class="data-card">
    <div class="toolbar"><h2 class="h3" style="margin:0">تحويلات بنكية بانتظار المراجعة</h2><span class="pill pill-warn">{{ $pendingTransfers->count() }}</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>المتدرب</th><th>الطلب</th><th>المبلغ</th><th>التاريخ</th><th></th></tr></thead>
        <tbody>@foreach($pendingTransfers as $p)<tr>
            <td>{{ $p->order->user->name }}</td><td>{{ $p->order->number }}</td><td class="num">{{ money($p->amount, $p->currency) }}</td>
            <td class="muted">{{ $p->created_at->diffForHumans() }}</td>
            <td class="actions"><a class="btn btn-sm btn-navy" href="{{ route('admin.orders.show', $p->order) }}">مراجعة</a></td>
        </tr>@endforeach</tbody>
    </table></div>
</section>
@endif

<div class="dash-grid">
    <section class="data-card">
        <div class="toolbar"><h2 class="h3" style="margin:0">أداء الدورات</h2>@can('courses.manage-any')<a href="{{ route('admin.resources.index', 'courses') }}">كل الدورات</a>@endcan</div>
        @if($courses->isEmpty())
            <div class="empty-state">@include('partials.icon', ['name' => 'book'])<p>لا توجد دورات بعد.</p>@can('courses.manage-any')<a class="btn btn-sm" href="{{ route('admin.resources.create', 'courses') }}">أضف أول دورة</a>@endcan</div>
        @else
        @php($maxEnr = max(1, $courses->max('enrollments_count')))
        <div class="table-wrap"><table>
            <thead><tr><th>الدورة</th><th>الدروس</th><th>المتدربون</th><th></th></tr></thead>
            <tbody>@foreach($courses as $c)<tr>
                <td><b>{{ $c->title }}</b><div class="muted small">{{ $c->typeLabel() }}</div></td>
                <td class="num">{{ $c->lessons_count }}</td>
                <td><div class="row" style="gap:10px;flex-wrap:nowrap"><span class="num">{{ $c->enrollments_count }}</span><div class="perf-bar" style="flex:1"><span style="width:{{ round($c->enrollments_count / $maxEnr * 100) }}%"></span></div></div></td>
                <td class="actions"><a class="row-action" href="{{ route('admin.curriculum', $c) }}">المنهج</a></td>
            </tr>@endforeach</tbody>
        </table></div>
        @endif
    </section>

    <div class="stack">
        @if($recentEnrollments->isNotEmpty())
        <section class="box">
            <div class="panel-head"><h2>أحدث التسجيلات</h2><a href="{{ route('admin.resources.index', 'enrollments') }}">الكل</a></div>
            <ul class="list-plain">@foreach($recentEnrollments as $e)
                <li class="row between"><span><b>{{ $e->user?->name }}</b><span class="muted small d-block">{{ $e->course?->title }}</span></span><span class="muted small">{{ $e->created_at->diffForHumans() }}</span></li>
            @endforeach</ul>
        </section>
        @endif
        <section class="box">
            <div class="panel-head"><h2>المحاضرات المباشرة القادمة</h2></div>
            @forelse($upcomingLive as $l)
                <div class="row between" style="padding:8px 0;border-top:1px solid var(--line)"><span><b>{{ $l->title }}</b><span class="muted small d-block">{{ $l->course->title }} · {{ $l->live_starts_at->translatedFormat('j M، H:i') }}</span></span><a class="row-action" href="{{ route('admin.lessons.edit', $l) }}">تعديل</a></div>
            @empty
                <div class="empty-state">@include('partials.icon', ['name' => 'calendar'])<p>لا توجد محاضرات مجدولة.</p></div>
            @endforelse
        </section>
    </div>
</div>

@if($recentOrders->isNotEmpty())
<section class="data-card">
    <div class="toolbar"><h2 class="h3" style="margin:0">أحدث الطلبات</h2><a href="{{ route('admin.orders.index') }}">كل الطلبات</a></div>
    <div class="table-wrap"><table>
        <thead><tr><th>رقم الطلب</th><th>المتدرب</th><th>الإجمالي</th><th>الحالة</th><th>التاريخ</th></tr></thead>
        <tbody>@foreach($recentOrders as $o)<tr>
            <td><a href="{{ route('admin.orders.show', $o) }}"><b>{{ $o->number }}</b></a></td><td>{{ $o->user->name }}</td>
            <td class="num">{{ money($o->total, $o->currency) }}</td>
            <td><span class="status status-{{ $o->status }}">{{ $o->statusLabel() }}</span></td>
            <td class="muted">{{ $o->created_at->translatedFormat('j M Y') }}</td>
        </tr>@endforeach</tbody>
    </table></div>
</section>
@endif
@endsection
