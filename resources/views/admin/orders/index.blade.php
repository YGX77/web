@extends('layouts.admin', ['title' => 'الطلبات والتسجيلات'])
@section('content')
<div class="row between">
    <form class="filters" style="flex:1">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="رقم الطلب / اسم / بريد">
        <select name="status"><option value="">كل الحالات</option>@foreach(\App\Models\Order::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="method"><option value="">كل الطرق</option>@foreach(\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-outline">تصفية</button>
    </form>
    @feature('manual_orders')<a class="btn" href="{{ route('admin.orders.create') }}">+ تسجيل يدوي</a>@endfeature
</div>
<div class="table-wrap"><table>
    <tr><th>الطلب</th><th>المتدرب</th><th>البرنامج</th><th>الإجمالي</th><th>المدفوع</th><th>الطريقة</th><th>الأقساط</th><th>الحالة</th><th>التاريخ</th></tr>
    @forelse($orders as $o)
        <tr>
            <td><a href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a></td>
            <td>{{ $o->user->name }}</td><td>{{ $o->items->pluck('title')->join('، ') }}</td>
            <td>{{ money($o->total, $o->currency) }}</td><td>{{ money($o->amount_paid, $o->currency) }}</td>
            <td>{{ \App\Models\Payment::METHODS[$o->payment_method] ?? $o->payment_method }}</td><td>{{ $o->installments }}</td>
            <td><span class="status status-{{ $o->status }}">{{ $o->statusLabel() }}</span></td><td>{{ $o->created_at->format('Y-m-d') }}</td>
        </tr>
    @empty <tr><td colspan="9">لا توجد طلبات.</td></tr> @endforelse
</table></div>
{{ $orders->links() }}
@endsection
