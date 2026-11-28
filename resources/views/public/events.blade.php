@extends('layouts.app', ['title' => 'الفعاليات والمحاضرات'])
@section('content')
<h1>الفعاليات والمحاضرات</h1>
<form class="filters"><select name="type" onchange="this.form.submit()"><option value="">كل الأنواع</option>@foreach(\App\Models\Event::TYPES as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select></form>
<h2>القادمة</h2>
<div class="grid">
    @forelse($upcoming as $event)
        <div class="box"><span class="tag">{{ $event->typeLabel() }}</span><h3><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h3><div class="muted">{{ $event->starts_at->format('Y-m-d H:i') }} · {{ $event->location }}</div><p>{{ $event->summary }}</p></div>
    @empty <p class="muted">لا توجد فعاليات قادمة حالياً.</p> @endforelse
</div>
@if($past->isNotEmpty())
<h2 class="section">فعاليات سابقة</h2>
<div class="grid">@foreach($past as $event)<div class="box"><h3><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h3><div class="muted">{{ $event->starts_at->format('Y-m-d') }}</div></div>@endforeach</div>
@endif
@endsection
