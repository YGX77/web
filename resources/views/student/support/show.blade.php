@extends('layouts.app', ['title' => $ticket->subject])
@section('student')
<h1>{{ $ticket->subject }}</h1>
<p class="muted">{{ \App\Models\Ticket::DEPARTMENTS[$ticket->department] ?? '' }} · <span class="status status-{{ $ticket->status }}">{{ \App\Models\Ticket::STATUSES[$ticket->status] }}</span></p>
<div class="stack">
    @foreach($ticket->replies as $reply)
        <div class="box" @if($reply->is_staff) style="background:#f1f8f6" @endif>
            <b>{{ $reply->is_staff ? 'فريق الدعم — '.$reply->user->name : $reply->user->name }}</b> <span class="small muted">{{ $reply->created_at->format('Y-m-d H:i') }}</span>
            <p>{!! nl2br(e($reply->body)) !!}</p>
        </div>
    @endforeach
</div>
@if($ticket->status !== 'closed')
<form method="post" action="{{ route('student.support.reply', $ticket) }}" class="box stack section">@csrf<textarea name="body" required placeholder="اكتب ردك..."></textarea><button class="btn">إرسال الرد</button></form>
@endif
@endsection
