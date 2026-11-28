@extends('layouts.admin', ['title' => 'رسائل التواصل'])
@section('content')
<div class="table-wrap"><table>
    <tr><th>الاسم</th><th>البريد</th><th>الموضوع</th><th>التاريخ</th></tr>
    @forelse($messages as $m)
        <tr @if(! $m->read_at) style="font-weight:700" @endif><td><a href="{{ route('admin.messages.show', $m) }}">{{ $m->name }}</a></td><td>{{ $m->email }}</td><td>{{ $m->subject }}</td><td>{{ $m->created_at->format('Y-m-d H:i') }}</td></tr>
    @empty <tr><td colspan="4">لا توجد رسائل.</td></tr> @endforelse
</table></div>
{{ $messages->links() }}
@endsection
