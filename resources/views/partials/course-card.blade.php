@php
    $icon = ['recorded' => 'video', 'live' => 'live', 'program' => 'layers'][$course->type] ?? 'book';
    $badge = $course->badge();
    $rating = $course->rating_avg ?? null;
    $category = $course->relationLoaded('category') ? $course->category : null;
    $instructor = $course->relationLoaded('instructor') ? $course->instructor : null;
@endphp
<article class="card course-card">
    <div class="thumb">
        @if($course->thumbnail)
            <img src="{{ asset('storage/'.$course->thumbnail) }}" alt="" loading="lazy" width="640" height="360">
        @else
            <div class="thumb-placeholder thumb-{{ $course->type }}">@include('partials.icon', ['name' => $icon])</div>
        @endif
        @if($badge)<span class="pill {{ $badge[1] }}">{{ $badge[0] }}</span>@endif
    </div>
    <div class="card-body">
        <div class="card-cat">{{ $category?->name ?? $course->typeLabel() }}@if($category) · {{ $course->typeLabel() }}@endif</div>
        <h3><a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a></h3>
        @if($instructor)<div class="by">{{ $instructor->name }}</div>@endif
        <div class="rating">
            @if($rating)
                <span class="star">@include('partials.icon', ['name' => 'star'])</span><b>{{ number_format($rating, 1) }}</b>
                <span>({{ number_format($course->rating_count) }} {{ __('تقييم') }})</span>
            @endif
            @if(($course->enrollments_count ?? 0) > 0)<span>{{ $rating ? '·' : '' }} {{ number_format($course->enrollments_count) }} {{ __('متدرب') }}</span>@endif
        </div>
        <div class="meta">
            @if($hours = $course->hoursLabel())<span class="meta-item">@include('partials.icon', ['name' => 'clock']) {{ $hours }}</span>@endif
            <span class="price">
                @if($course->isFree())<strong>{{ __('مجاناً') }}</strong>
                @else<strong>{{ money($course->effectivePrice(), $course->currency) }}</strong>@if($course->sale_price !== null && $course->sale_price < $course->price)<del>{{ money($course->price, $course->currency) }}</del>@endif
                @endif
            </span>
        </div>
    </div>
</article>
