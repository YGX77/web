<article class="card course-card">
    <a href="{{ route('courses.show', $course) }}">
        @if($course->thumbnail)<img src="{{ asset('storage/'.$course->thumbnail) }}" alt="{{ $course->title }}" loading="lazy">@else<div class="thumb-placeholder">{{ $course->typeLabel() }}</div>@endif
    </a>
    <div class="card-body">
        <span class="tag">{{ $course->typeLabel() }}</span>
        <h3><a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a></h3>
        <p class="muted">{{ \Illuminate\Support\Str::limit($course->summary, 110) }}</p>
        <div class="price">
            @if($course->isFree())<strong>مجاناً</strong>
            @else
                <strong>{{ money($course->effectivePrice(), $course->currency) }}</strong>
                @if($course->sale_price !== null && $course->sale_price < $course->price)<del>{{ money($course->price, $course->currency) }}</del>@endif
            @endif
        </div>
    </div>
</article>
