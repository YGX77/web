@extends('layouts.admin', ['title' => 'تذكرة #'.$ticket->id.': '.$ticket->subject])
@section('actions')
    <span class="status status-{{ $ticket->status }}">{{ \App\Models\Ticket::STATUSES[$ticket->status] ?? $ticket->status }}</span>
    <a class="btn btn-ghost btn-sm" href="{{ route('admin.tickets.index') }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-back']) التذاكر</a>
@endsection
@section('content')
<div class="box row between" style="margin-bottom:24px">
    <div><b>{{ $ticket->user->name }}</b> <span class="muted small" dir="ltr">{{ $ticket->user->email }} {{ $ticket->user->phone }}</span> @if($ticket->course)<span class="pill pill-type">{{ $ticket->course->title }}</span>@endif</div>
    <form method="post" action="{{ route('admin.tickets.status', $ticket) }}" class="row">@csrf
        <select name="status" aria-label="الحالة" style="width:auto">@foreach(\App\Models\Ticket::STATUSES as $k => $v)<option value="{{ $k }}" @selected($ticket->status === $k)>{{ $v }}</option>@endforeach</select>
        <select name="assigned_to" aria-label="المسؤول" style="width:auto"><option value="">بدون مسؤول</option>@foreach($staff as $id => $name)<option value="{{ $id }}" @selected($ticket->assigned_to == $id)>{{ $name }}</option>@endforeach</select>
        <button class="btn btn-sm btn-outline">تحديث</button>
    </form>
</div>
<div class="thread">
    @foreach($ticket->replies as $reply)
        <article @class(['msg', 'staff-reply' => $reply->is_staff])>
            <header><b>{{ $reply->user->name }}</b><span class="small muted">{{ $reply->created_at->format('Y-m-d H:i') }}</span></header>
            <p>{!! nl2br(e($reply->body)) !!}</p>
        </article>
    @endforeach
</div>
<form method="post" action="{{ route('admin.tickets.reply', $ticket) }}" class="box">@csrf
    <label for="reply-body">الرد على المتدرب</label>
    <textarea id="reply-body" name="body" required placeholder="اكتب ردك هنا..."></textarea>
    <div class="form-actions"><button class="btn btn-navy">@include('partials.icon', ['name' => 'send']) إرسال الرد</button></div>
</form>
@endsection
