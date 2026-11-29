@extends('layouts.admin', ['title' => 'رسائل التواصل'])
@section('subtitle', number_format($messages->total()).' رسالة')
@section('content')
<div class="data-card">
    @if($messages->isEmpty())
        <div class="empty-state">@include('partials.icon', ['name' => 'inbox'])<h3>لا توجد رسائل</h3><p>تصل هنا الرسائل المرسلة من صفحة «اتصل بنا».</p></div>
    @else
    <div class="table-wrap"><table>
        <thead><tr><th>الاسم</th><th>البريد</th><th>الموضوع</th><th>التاريخ</th></tr></thead>
        <tbody>@foreach($messages as $m)
            <tr @class(['is-unread' => ! $m->read_at])><td><a href="{{ route('admin.messages.show', $m) }}">@if(! $m->read_at)<span class="pill pill-new">جديدة</span> @endif<b>{{ $m->name }}</b></a></td><td dir="ltr" style="text-align:start">{{ $m->email }}</td><td>{{ $m->subject }}</td><td class="muted">{{ $m->created_at->format('Y-m-d H:i') }}</td></tr>
        @endforeach</tbody>
    </table></div>
    @if($messages->hasPages()){{ $messages->links() }}@endif
    @endif
</div>
@endsection
