@extends('layouts.admin', ['title' => 'رسالة من '.$message->name])
@section('content')
<p><a href="{{ route('admin.messages.index') }}">← الرسائل</a></p>
<div class="box stack">
    <div>{{ $message->name }} — <a href="mailto:{{ $message->email }}">{{ $message->email }}</a> {{ $message->phone }}</div>
    <div><b>{{ $message->subject }}</b></div>
    <p>{!! nl2br(e($message->message)) !!}</p>
    <div class="small muted">{{ $message->created_at->format('Y-m-d H:i') }}</div>
</div>
@endsection
