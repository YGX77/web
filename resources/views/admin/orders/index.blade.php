@extends('layouts.admin', ['title' => 'الطلبات والتسجيلات'])
@section('subtitle', number_format($orders->total()).' طلب')
@section('actions')
    @feature('manual_orders')<a class="btn btn-navy" href="{{ route('admin.orders.create') }}">@include('partials.icon', ['name' => 'plus']) تسجيل يدوي</a>@endfeature
@endsection
@section('content')
@php($filtered = request()->hasAny(['q', 'status', 'method']) && collect(request()->only(['q', 'status', 'method']))->filter()->isNotEmpty())
<div class="data-card">
    <div class="toolbar">
        <form class="filters" role="search" data-autosubmit>
            <div class="search-field">@include('partials.icon', ['name' => 'search'])<input type="search" name="q" value="{{ request('q') }}" placeholder="رقم الطلب / اسم / بريد" aria-label="بحث في الطلبات"></div>
            <select name="status" aria-label="الحالة"><option value="">كل الحالات</option>@foreach(\App\Models\Order::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
            <select name="method" aria-label="طريقة الدفع"><option value="">كل الطرق</option>@foreach(\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach</select>
            <button class="btn btn-outline">@include('partials.icon', ['name' => 'filter']) تصفية</button>
            @if($filtered)<a class="btn btn-ghost" href="{{ route('admin.orders.index') }}">مسح</a>@endif
        </form>
    </div>
    @if($orders->isEmpty())
        <div class="empty-state">@include('partials.icon', ['name' => $filtered ? 'search' : 'receipt'])<h3>{{ $filtered ? 'لا توجد طلبات مطابقة' : 'لا توجد طلبات بعد' }}</h3><p>{{ $filtered ? 'جرّب تغيير عوامل التصفية.' : 'ستظهر طلبات الشراء والتسجيلات اليدوية هنا.' }}</p></div>
    @else
    <div class="table-wrap"><table>
        <thead><tr><th>الطلب</th><th>المتدرب</th><th>البرنامج</th><th>الإجمالي</th><th>المدفوع</th><th>الطريقة</th><th>الأقساط</th><th>الحالة</th><th>التاريخ</th></tr></thead>
        <tbody>@foreach($orders as $o)
            <tr>
                <td><a href="{{ route('admin.orders.show', $o) }}"><b>{{ $o->number }}</b></a></td>
                <td>{{ $o->user->name }}</td><td>{{ $o->items->pluck('title')->join('، ') }}</td>
                <td class="num">{{ money($o->total, $o->currency) }}</td><td class="num">{{ money($o->amount_paid, $o->currency) }}</td>
                <td>{{ \App\Models\Payment::METHODS[$o->payment_method] ?? $o->payment_method }}</td><td class="num">{{ $o->installments }}</td>
                <td><span class="status status-{{ $o->status }}">{{ $o->statusLabel() }}</span></td><td class="muted">{{ $o->created_at->format('Y-m-d') }}</td>
            </tr>
        @endforeach</tbody>
    </table></div>
    @if($orders->hasPages()){{ $orders->links() }}@endif
    @endif
</div>
@endsection
