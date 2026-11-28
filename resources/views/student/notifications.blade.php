@extends('layouts.app', ['title' => 'الإشعارات'])
@section('student')
<div class="row between"><h1>الإشعارات</h1><form method="post" action="{{ route('student.notifications.read') }}">@csrf<button class="btn btn-outline btn-sm">تحديد الكل كمقروء</button></form></div>
<div class="stack">
    @forelse($notifications as $n)
        <div class="box" @if(! $n->read_at) style="border-inline-start:4px solid var(--primary)" @endif>
            <b>{{ $n->data['title'] ?? '' }}</b><p>{{ $n->data['body'] ?? '' }}</p>
            <div class="row between small muted"><span>{{ $n->created_at->format('Y-m-d H:i') }}</span>@if(!empty($n->data['url']))<a href="{{ $n->data['url'] }}">عرض</a>@endif</div>
        </div>
    @empty <p>لا توجد إشعارات.</p> @endforelse
</div>
{{ $notifications->links() }}
@endsection
