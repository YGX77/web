@extends('layouts.admin', ['title' => 'التقارير'])
@section('content')
<form class="filters">
    <label>من <input type="date" name="from" value="{{ $from->format('Y-m-d') }}"></label>
    <label>إلى <input type="date" name="to" value="{{ $to->format('Y-m-d') }}"></label>
    <button class="btn btn-outline">عرض</button>
</form>
<div class="stats">
    <div class="stat"><b>{{ money($salesByMonth->sum('total')) }}</b>إجمالي المبيعات في الفترة</div>
    <div class="stat"><b>{{ $salesByMonth->sum('count') }}</b>عدد الدفعات</div>
    <div class="stat"><b>{{ $enrollmentsByMonth->sum('count') }}</b>تسجيلات جديدة</div>
    <div class="stat"><b>{{ money($outstanding) }}</b>أقساط مستحقة غير مدفوعة</div>
</div>

<div class="grid-2 section">
    <div class="box">
        <div class="row between"><h2>المبيعات الشهرية</h2><a href="{{ route('admin.reports.export', ['sales'] + request()->query()) }}">CSV</a></div>
        @php($maxSale = max(1, (float) $salesByMonth->max('total')))
        <table>@foreach($salesByMonth as $row)<tr><td>{{ $row->month }}</td><td style="width:50%"><div class="progress"><span style="width:{{ $row->total / $maxSale * 100 }}%"></span></div></td><td>{{ money($row->total) }}</td></tr>@endforeach</table>
    </div>
    <div class="box">
        <div class="row between"><h2>التسجيلات الشهرية</h2><a href="{{ route('admin.reports.export', ['enrollments'] + request()->query()) }}">CSV</a></div>
        @php($maxEnr = max(1, (int) $enrollmentsByMonth->max('count')))
        <table>@foreach($enrollmentsByMonth as $row)<tr><td>{{ $row->month }}</td><td style="width:50%"><div class="progress"><span style="width:{{ $row->count / $maxEnr * 100 }}%"></span></div></td><td>{{ $row->count }}</td></tr>@endforeach</table>
    </div>
    <div class="box">
        <h2>حسب وسيلة الدفع</h2>
        <table>@foreach($byMethod as $row)<tr><td>{{ \App\Models\Payment::METHODS[$row->method] ?? $row->method }}</td><td>{{ $row->count }}</td><td>{{ money($row->total) }}</td></tr>@endforeach</table>
    </div>
</div>

<div class="row between"><h2>أداء الدورات</h2><a href="{{ route('admin.reports.export', ['courses'] + request()->query()) }}">CSV</a></div>
<div class="table-wrap"><table>
    <tr><th>الدورة</th><th>النوع</th><th>التسجيلات</th><th>النشطة</th><th>المكتملة</th><th>نسبة الإكمال</th><th>متوسط التقدم</th><th>الإيرادات (الفترة)</th></tr>
    @foreach($courses as $c)
        <tr><td>{{ $c->title }}</td><td>{{ $c->typeLabel() }}</td><td>{{ $c->enrollments_count }}</td><td>{{ $c->active_count }}</td><td>{{ $c->completed_count }}</td>
            <td>{{ $c->enrollments_count ? round($c->completed_count / $c->enrollments_count * 100) : 0 }}%</td><td>{{ round((float) $c->avg_progress) }}%</td><td>{{ money($c->revenue) }}</td></tr>
    @endforeach
</table></div>
@endsection
