@extends('layouts.admin', ['title' => 'التقارير'])
@section('subtitle', 'الفترة من '.$from->format('Y-m-d').' إلى '.$to->format('Y-m-d'))
@section('content')
<div class="data-card">
    <div class="toolbar">
        <form class="filters">
            <label class="row" style="gap:8px;flex-wrap:nowrap">من <input type="date" name="from" value="{{ $from->format('Y-m-d') }}"></label>
            <label class="row" style="gap:8px;flex-wrap:nowrap">إلى <input type="date" name="to" value="{{ $to->format('Y-m-d') }}"></label>
            <button class="btn btn-outline">عرض</button>
        </form>
    </div>
</div>

<div class="kpis">
    <div class="kpi"><span class="kpi-icon">@include('partials.icon', ['name' => 'trend'])</span><div><span class="kpi-label">إجمالي المبيعات في الفترة</span><span class="kpi-value">{{ money($salesByMonth->sum('total')) }}</span></div></div>
    <div class="kpi"><span class="kpi-icon">@include('partials.icon', ['name' => 'card'])</span><div><span class="kpi-label">عدد الدفعات</span><span class="kpi-value">{{ $salesByMonth->sum('count') }}</span></div></div>
    <div class="kpi"><span class="kpi-icon">@include('partials.icon', ['name' => 'users'])</span><div><span class="kpi-label">تسجيلات جديدة</span><span class="kpi-value">{{ $enrollmentsByMonth->sum('count') }}</span></div></div>
    <div @class(['kpi', 'is-alert' => $outstanding > 0])><span class="kpi-icon">@include('partials.icon', ['name' => 'clock'])</span><div><span class="kpi-label">أقساط مستحقة غير مدفوعة</span><span class="kpi-value">{{ money($outstanding) }}</span></div></div>
</div>

<div class="dash-grid">
    <section class="box">
        <div class="panel-head"><h2>المبيعات الشهرية</h2><a class="row-action" href="{{ route('admin.reports.export', ['sales'] + request()->query()) }}">@include('partials.icon', ['name' => 'download']) CSV</a></div>
        @if($salesByMonth->isEmpty())
            <div class="empty-state">@include('partials.icon', ['name' => 'chart'])<p>لا توجد مبيعات في هذه الفترة.</p></div>
        @else
            @include('admin.partials.bar-chart', ['data' => $salesByMonth->map(fn ($r) => ['label' => $r->month, 'value' => (float) $r->total])->values()->all(), 'label' => 'المبيعات الشهرية', 'format' => fn ($v) => number_format($v)])
        @endif
    </section>
    <section class="box">
        <div class="panel-head"><h2>التسجيلات الشهرية</h2><a class="row-action" href="{{ route('admin.reports.export', ['enrollments'] + request()->query()) }}">@include('partials.icon', ['name' => 'download']) CSV</a></div>
        @if($enrollmentsByMonth->isEmpty())
            <div class="empty-state">@include('partials.icon', ['name' => 'users'])<p>لا توجد تسجيلات في هذه الفترة.</p></div>
        @else
            @include('admin.partials.bar-chart', ['data' => $enrollmentsByMonth->map(fn ($r) => ['label' => $r->month, 'value' => (int) $r->count])->values()->all(), 'label' => 'التسجيلات الشهرية', 'gold' => true])
        @endif
    </section>
</div>

<section class="data-card">
    <div class="toolbar"><h2 class="h3" style="margin:0">حسب وسيلة الدفع</h2></div>
    @if($byMethod->isEmpty())
        <div class="empty-state"><p>لا توجد دفعات في هذه الفترة.</p></div>
    @else
    <div class="table-wrap"><table>
        <thead><tr><th>الوسيلة</th><th>عدد الدفعات</th><th>الإجمالي</th></tr></thead>
        <tbody>@foreach($byMethod as $row)<tr><td>{{ \App\Models\Payment::METHODS[$row->method] ?? $row->method }}</td><td class="num">{{ $row->count }}</td><td class="num">{{ money($row->total) }}</td></tr>@endforeach</tbody>
    </table></div>
    @endif
</section>

<section class="data-card">
    <div class="toolbar"><h2 class="h3" style="margin:0">أداء الدورات</h2><a class="row-action" href="{{ route('admin.reports.export', ['courses'] + request()->query()) }}">@include('partials.icon', ['name' => 'download']) CSV</a></div>
    <div class="table-wrap"><table>
        <thead><tr><th>الدورة</th><th>النوع</th><th>التسجيلات</th><th>النشطة</th><th>المكتملة</th><th>نسبة الإكمال</th><th>متوسط التقدم</th><th>الإيرادات (الفترة)</th></tr></thead>
        <tbody>@foreach($courses as $c)
            @php($rate = $c->enrollments_count ? round($c->completed_count / $c->enrollments_count * 100) : 0)
            <tr><td><b>{{ $c->title }}</b></td><td>{{ $c->typeLabel() }}</td><td class="num">{{ $c->enrollments_count }}</td><td class="num">{{ $c->active_count }}</td><td class="num">{{ $c->completed_count }}</td>
                <td><div class="row" style="gap:8px;flex-wrap:nowrap"><span class="num">{{ $rate }}%</span><div class="perf-bar" style="flex:1"><span style="width:{{ $rate }}%"></span></div></div></td>
                <td class="num">{{ round((float) $c->avg_progress) }}%</td><td class="num">{{ money($c->revenue) }}</td></tr>
        @endforeach</tbody>
    </table></div>
</section>
@endsection
