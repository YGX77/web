@extends('layouts.admin', ['title' => 'المدفوعات والتحويلات'])
@section('subtitle', number_format($payments->total()).' دفعة')
@section('content')
@php($filtered = collect(request()->only(['status', 'method', 'overdue']))->filter()->isNotEmpty())
<div class="data-card">
    <div class="toolbar">
        <form class="filters" data-autosubmit>
            <select name="status" aria-label="الحالة"><option value="">كل الحالات</option>@foreach(\App\Models\Payment::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
            <select name="method" aria-label="طريقة الدفع"><option value="">كل الطرق</option>@foreach(\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach</select>
            <label class="checkbox"><input type="checkbox" name="overdue" value="1" @checked(request('overdue'))> الأقساط المتأخرة فقط</label>
            <button class="btn btn-outline">@include('partials.icon', ['name' => 'filter']) تصفية</button>
            @if($filtered)<a class="btn btn-ghost" href="{{ route('admin.payments.index') }}">مسح</a>@endif
        </form>
    </div>
    @if($payments->isEmpty())
        <div class="empty-state">@include('partials.icon', ['name' => 'card'])<h3>لا توجد مدفوعات{{ $filtered ? ' مطابقة' : '' }}</h3><p>{{ $filtered ? 'جرّب تغيير عوامل التصفية.' : 'ستظهر الدفعات والتحويلات البنكية هنا.' }}</p></div>
    @else
    <div class="table-wrap"><table>
        <thead><tr><th>الطلب</th><th>المتدرب</th><th>القسط</th><th>المبلغ</th><th>الطريقة</th><th>الاستحقاق</th><th>الحالة</th><th>تاريخ الدفع</th><th></th></tr></thead>
        <tbody>@foreach($payments as $p)
            <tr>
                <td><a href="{{ route('admin.orders.show', $p->order) }}"><b>{{ $p->order->number }}</b></a></td><td>{{ $p->order->user->name }}</td>
                <td class="num">{{ $p->installment_number }}/{{ $p->order->installments }}</td><td class="num">{{ money($p->amount, $p->currency) }}</td><td>{{ $p->methodLabel() }}</td>
                <td class="muted">{{ $p->due_date?->format('Y-m-d') }}</td><td><span class="status status-{{ $p->status }}">{{ $p->statusLabel() }}</span></td><td class="muted">{{ $p->paid_at?->format('Y-m-d') }}</td>
                <td class="actions">@if($p->status === 'pending_review')<a class="btn btn-sm btn-navy" href="{{ route('admin.orders.show', $p->order) }}">مراجعة</a>@endif</td>
            </tr>
        @endforeach</tbody>
    </table></div>
    @if($payments->hasPages()){{ $payments->links() }}@endif
    @endif
</div>
@endsection
