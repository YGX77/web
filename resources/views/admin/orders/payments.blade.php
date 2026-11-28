@extends('layouts.admin', ['title' => 'المدفوعات والتحويلات'])
@section('content')
<form class="filters">
    <select name="status"><option value="">كل الحالات</option>@foreach(\App\Models\Payment::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
    <select name="method"><option value="">كل الطرق</option>@foreach(\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach</select>
    <label class="checkbox"><input type="checkbox" name="overdue" value="1" @checked(request('overdue'))> الأقساط المتأخرة فقط</label>
    <button class="btn btn-outline">تصفية</button>
</form>
<div class="table-wrap"><table>
    <tr><th>الطلب</th><th>المتدرب</th><th>القسط</th><th>المبلغ</th><th>الطريقة</th><th>الاستحقاق</th><th>الحالة</th><th>تاريخ الدفع</th></tr>
    @forelse($payments as $p)
        <tr>
            <td><a href="{{ route('admin.orders.show', $p->order) }}">{{ $p->order->number }}</a></td><td>{{ $p->order->user->name }}</td>
            <td>{{ $p->installment_number }}/{{ $p->order->installments }}</td><td>{{ money($p->amount, $p->currency) }}</td><td>{{ $p->methodLabel() }}</td>
            <td>{{ $p->due_date?->format('Y-m-d') }}</td><td><span class="status status-{{ $p->status }}">{{ $p->statusLabel() }}</span></td><td>{{ $p->paid_at?->format('Y-m-d') }}</td>
        </tr>
    @empty <tr><td colspan="8">لا توجد مدفوعات.</td></tr> @endforelse
</table></div>
{{ $payments->links() }}
@endsection
