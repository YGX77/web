@extends('layouts.app', ['title' => 'تسجيلاتي ومدفوعاتي'])
@section('student')
<h1>تسجيلاتي ومدفوعاتي</h1>
<div class="table-wrap"><table>
    <tr><th>رقم الطلب</th><th>البرنامج</th><th>الإجمالي</th><th>المدفوع</th><th>الحالة</th><th>التاريخ</th><th></th></tr>
    @forelse($orders as $order)
        <tr>
            <td>{{ $order->number }}</td><td>{{ $order->items->pluck('title')->join('، ') }}</td>
            <td>{{ money($order->total, $order->currency) }}</td><td>{{ money($order->amount_paid, $order->currency) }}</td>
            <td><span class="status status-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
            <td>{{ $order->created_at->format('Y-m-d') }}</td>
            <td><a href="{{ route('student.orders.show', $order) }}">التفاصيل</a></td>
        </tr>
    @empty <tr><td colspan="7">لا توجد طلبات.</td></tr> @endforelse
</table></div>
@if($subscriptions->isNotEmpty())
    <h2 class="section">اشتراكاتي</h2>
    <div class="table-wrap"><table>
        <tr><th>الخطة</th><th>الحالة</th><th>من</th><th>إلى</th></tr>
        @foreach($subscriptions as $s)<tr><td>{{ $s->package->title }}</td><td><span class="status status-{{ $s->status }}">{{ $s->status }}</span></td><td>{{ $s->starts_at?->format('Y-m-d') }}</td><td>{{ $s->ends_at?->format('Y-m-d') ?? '—' }}</td></tr>@endforeach
    </table></div>
@endif
@endsection
