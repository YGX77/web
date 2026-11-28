@extends('layouts.admin', ['title' => 'تذكرة #'.$ticket->id.': '.$ticket->subject])
@section('content')
<p><a href="{{ route('admin.tickets.index') }}">← التذاكر</a></p>
<div class="box row between">
    <div>{{ $ticket->user->name }} — {{ $ticket->user->email }} {{ $ticket->user->phone }} @if($ticket->course)· {{ $ticket->course->title }}@endif</div>
    <form method="post" action="{{ route('admin.tickets.status', $ticket) }}" class="row">@csrf
        <select name="status">@foreach(\App\Models\Ticket::STATUSES as $k => $v)<option value="{{ $k }}" @selected($ticket->status === $k)>{{ $v }}</option>@endforeach</select>
        <select name="assigned_to"><option value="">بدون مسؤول</option>@foreach($staff as $id => $name)<option value="{{ $id }}" @selected($ticket->assigned_to == $id)>{{ $name }}</option>@endforeach</select>
        <button class="btn btn-sm">تحديث</button>
    </form>
</div>
<div class="stack section">
    @foreach($ticket->replies as $reply)
        <div class="box" @if($reply->is_staff) style="background:#f1f8f6" @endif>
            <b>{{ $reply->user->name }}</b> <span class="small muted">{{ $reply->created_at->format('Y-m-d H:i') }}</span>
            <p>{!! nl2br(e($reply->body)) !!}</p>
        </div>
    @endforeach
</div>
<form method="post" action="{{ route('admin.tickets.reply', $ticket) }}" class="box stack">@csrf<textarea name="body" required placeholder="الرد على المتدرب..."></textarea><button class="btn">إرسال الرد</button></form>
@endsection
