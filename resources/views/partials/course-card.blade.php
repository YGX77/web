@php
    $icon = ['recorded' => 'video', 'live' => 'live', 'program' => 'layers'][$course->type] ?? 'book';
    $badge = $course->badge();
    $rating = $course->rating_avg ?? null;
@endphp
<article class="card course-card">
    <a href="{{ route('courses.show', $course) }}" class="thumb" tabindex="-1" aria-hidden="true">
        @if($course->thumbnail)
            <img src="{{ asset('storage/'.$course->thumbnail) }}" alt="" loading="lazy">
        @else
            <div class="thumb-placeholder thumb-{{ $course->type }}">@include('partials.icon', ['name' => $icon])</div>
        @endif
    </a>
    <div class="card-body">
        <h3><a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a></h3>
        <div class="rating">
            @if($rating)
                <span class="star">@include('partials.icon', ['name' => 'star'])</span> {{ number_format($rating, 1) }}
                <span>({{ number_format($course->rating_count) }} {{ __('تقييم') }})</span>
                @if(($course->enrollments_count ?? 0) > 0)<span>· {{ number_format($course->enrollments_count) }} {{ __('متدرب') }}</span>@endif
            @else
                <span>{{ $course->typeLabel() }}</span>
                @if(($course->enrollments_count ?? 0) > 0)<span>· {{ number_format($course->enrollments_count) }} {{ __('متدرب') }}</span>@endif
            @endif
        </div>
        <div class="meta">
            @if($hours = $course->hoursLabel())<span class="row" style="gap:4px">@include('partials.icon', ['name' => 'clock']) {{ $hours }}</span>@endif
            @if($badge)<span class="pill {{ $badge[1] }}">{{ $badge[0] }}</span>@endif
            <span class="price">
                @if($course->isFree())<strong>{{ __('مجاناً') }}</strong>
                @else<strong>{{ money($course->effectivePrice(), $course->currency) }}</strong>@if($course->sale_price !== null && $course->sale_price < $course->price)<del>{{ money($course->price, $course->currency) }}</del>@endif
                @endif
            </span>
        </div>
    </div>
</article>
