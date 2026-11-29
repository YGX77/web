@extends('layouts.app', [
    'title' => $course->meta_title ?: $course->title,
    'metaDescription' => $course->meta_description ?: $course->summary,
    'ogImage' => $course->thumbnail ? asset('storage/'.$course->thumbnail) : null,
])
@push('head')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org', '@type' => 'Course', 'name' => $course->title, 'description' => $course->summary,
    'provider' => ['@type' => 'Organization', 'name' => setting('site_name', config('app.name')), 'sameAs' => url('/')],
    'offers' => ['@type' => 'Offer', 'price' => $course->effectivePrice(), 'priceCurrency' => $course->currency, 'category' => $course->isFree() ? 'Free' : 'Paid'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush
@section('content')
<div class="learn-layout">
    <div class="stack">
        <span class="tag">{{ $course->typeLabel() }}</span> @if($course->category)<span class="tag">{{ $course->category->name }}</span>@endif
        @if($course->status !== 'published')<span class="status status-draft">{{ \App\Models\Course::STATUSES[$course->status] }} — معاينة</span>@endif
        <h1>{{ $course->title }}</h1>
        <p class="muted">{{ $course->summary }}</p>
        @if($course->promo_video_url)
            <div class="player"><iframe src="{{ (new \App\Models\Lesson)->embedUrl($course->promo_video_url) }}" allowfullscreen></iframe></div>
        @elseif($course->thumbnail)
            <img src="{{ asset('storage/'.$course->thumbnail) }}" alt="{{ $course->title }}">
        @endif

        <div class="box">
            <h2>عن الدورة</h2>
            <div>{!! $course->description !!}</div>
        </div>

        @if(lines($course->outcomes))
            <div class="box"><h2>محاور الدورة وما ستتعلمه</h2><ul>@foreach(lines($course->outcomes) as $o)<li>{{ $o }}</li>@endforeach</ul></div>
        @endif
        @if(lines($course->requirements))
            <div class="box"><h2>المتطلبات</h2><ul>@foreach(lines($course->requirements) as $r)<li>{{ $r }}</li>@endforeach</ul></div>
        @endif

        <div class="box curriculum">
            <h2>محتوى {{ $course->type === 'program' ? 'البرنامج' : 'الدورة' }}</h2>
            <p class="muted">{{ $lessonCount }} درس @if($course->quizzes->count() && feature('quizzes')) · {{ $course->quizzes->count() }} اختبار @endif</p>
            @foreach($course->levels as $level)
                @if($course->levels->count() > 1)<div class="level-title">{{ $level->title }}</div>@endif
                @foreach($level->modules as $module)
                    <div class="module-title">{{ $module->title }}</div>
                    <ul>
                        @foreach($module->lessons as $lesson)
                            <li>
                                <span>{{ $lesson->typeLabel() }} · {{ $lesson->title }}</span>
                                @if($lesson->is_preview && feature('lesson_preview'))<a href="{{ route('learn.lesson', [$course, $lesson]) }}">معاينة مجانية</a>
                                @elseif($lesson->duration_seconds)<span class="muted">{{ gmdate($lesson->duration_seconds >= 3600 ? 'H:i:s' : 'i:s', $lesson->duration_seconds) }}</span>@endif
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            @endforeach
        </div>

        @if($course->instructor)
            <div class="box"><h2>المدرب</h2><strong>{{ $course->instructor->name }}</strong><div class="muted">{{ $course->instructor->headline }}</div><p>{{ $course->instructor->bio }}</p></div>
        @endif

        @if($testimonials->isNotEmpty() && feature('testimonials'))
            <div class="box"><h2>آراء المتدربين</h2>@foreach($testimonials as $t)<blockquote>"{{ $t->body }}" — <b>{{ $t->name }}</b> {{ str_repeat('★', $t->rating) }}</blockquote>@endforeach</div>
        @endif
    </div>

    <aside class="stack">
        <div class="box stack">
            <div class="price">
                @if($course->isFree())<strong>مجاناً</strong>
                @else
                    <strong>{{ money($course->effectivePrice(), $course->currency) }}</strong>
                    @if($course->sale_price !== null && $course->sale_price < $course->price)<del>{{ money($course->price, $course->currency) }}</del>@endif
                @endif
            </div>
            @if($maxInstallments > 1 && ! $hasAccess && feature('paid_enrollment'))<div class="muted">يمكن التقسيط حتى {{ $maxInstallments }} دفعات</div>@endif

            @if($hasAccess)
                <a class="btn btn-block" href="{{ route('learn.course', $course) }}">الدخول إلى قاعة التعلم</a>
            @elseif($subscription)
                <form method="post" action="{{ route('learn.enroll', $course) }}">@csrf<button class="btn btn-block">ابدأ التعلم (ضمن اشتراكك)</button></form>
            @elseif($course->seatsLeft() === 0)
                <div class="alert error">اكتمل العدد</div>
            @elseif($course->isFree() && ! feature('free_enrollment'))
                <div class="alert info">التسجيل مغلق حالياً</div>
            @elseif($course->isFree())
                <form method="post" action="{{ route('learn.enroll', $course) }}">@csrf<button class="btn btn-block">سجّل مجاناً</button></form>
            @elseif(! feature('paid_enrollment'))
                <div class="alert info">التسجيل مغلق حالياً</div>
            @else
                <a class="btn btn-block" href="{{ route('checkout.show', ['course', $course->id]) }}">سجّل الآن</a>
            @endif

            <ul class="muted small">
                @if($course->duration)<li>المدة: {{ $course->duration }}</li>@endif
                @if($course->difficulty)<li>المستوى: {{ $course->difficulty }}</li>@endif
                @if($course->audience)<li>الفئة المستهدفة: {{ $course->audience }}</li>@endif
                <li>الوصول: {{ $course->access_days ? $course->access_days.' يوماً من تاريخ التسجيل' : 'وصول دائم' }}</li>
                @if($course->starts_on)<li>تاريخ البدء: {{ $course->starts_on->format('Y-m-d') }}</li>@endif
                @if($course->schedule_note)<li>المواعيد: {{ $course->schedule_note }}</li>@endif
                @if($course->seatsLeft() !== null)<li>المقاعد المتبقية: {{ $course->seatsLeft() }}</li>@endif
                @if($course->certificate_enabled && feature('certificates'))<li>شهادة إتمام قابلة للتحقق</li>@endif
            </ul>
        </div>
        @foreach($packages as $package)
            <div class="box">ضمن <a href="{{ route('packages.show', $package) }}">{{ $package->title }}</a> — {{ money($package->effectivePrice(), $package->currency) }}</div>
        @endforeach
    </aside>
</div>

@if($related->isNotEmpty())
<section class="section"><h2>دورات ذات صلة</h2><div class="course-grid">@foreach($related as $course) @include('partials.course-card') @endforeach</div></section>
@endif
@endsection
