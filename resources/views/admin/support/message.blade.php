@extends('layouts.admin', ['title' => 'رسالة من '.$message->name])
@section('subtitle', $message->created_at->format('Y-m-d H:i'))
@section('actions')
    <a class="btn btn-navy btn-sm" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}">@include('partials.icon', ['name' => 'mail']) الرد بالبريد</a>
    <a class="btn btn-ghost btn-sm" href="{{ route('admin.messages.index') }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-back']) الرسائل</a>
@endsection
@section('content')
<div class="box" style="max-width:820px">
    <dl class="fact-list">
        <div><dt>المرسل</dt><dd><b>{{ $message->name }}</b></dd></div>
        <div><dt>البريد</dt><dd><a href="mailto:{{ $message->email }}" dir="ltr">{{ $message->email }}</a></dd></div>
        @if($message->phone)<div><dt>الهاتف</dt><dd dir="ltr">{{ $message->phone }}</dd></div>@endif
        <div><dt>الموضوع</dt><dd>{{ $message->subject }}</dd></div>
    </dl>
    <p style="margin:18px 0 0;color:var(--ink-2)">{!! nl2br(e($message->message)) !!}</p>
</div>
@endsection
