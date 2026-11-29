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
@php
    $kindIcons = ['video' => 'play', 'live' => 'live', 'text' => 'file', 'file' => 'file'];
    $ratingAvg = $testimonials->avg('rating');
    $unit = $course->type === 'program' ? 'البرنامج' : 'الدورة';
@endphp

<section class="course-hero on-navy">
    <div class="course-hero-grid">
        <div>
            <nav class="crumbs" aria-label="{{ __('مسار التنقل') }}">
                <a href="{{ route('courses.index') }}">{{ __('الدورات') }}</a>
                @if($course->category)<span aria-hidden="true">/</span><a href="{{ route('courses.index', ['category' => $course->category->slug]) }}">{{ $course->category->name }}</a>@endif
            </nav>
            <div class="row" style="gap:8px">
                <span class="tag">{{ $course->typeLabel() }}</span>
                @if($course->status !== 'published')<span class="status status-draft">{{ \App\Models\Course::STATUSES[$course->status] }} — {{ __('معاينة') }}</span>@endif
            </div>
            <h1>{{ $course->title }}</h1>
            @if($course->summary)<p class="summary">{{ $course->summary }}</p>@endif
            <div class="facts">
                @if($course->instructor)<span>@include('partials.icon', ['name' => 'user']) {{ $course->instructor->name }}</span>@endif
                @if($ratingAvg)<span>@include('partials.icon', ['name' => 'star']) {{ number_format($ratingAvg, 1) }} ({{ $testimonials->count() }} {{ __('تقييم') }})</span>@endif
                <span>@include('partials.icon', ['name' => 'list']) {{ $lessonCount }} {{ __('درس') }}</span>
                @if($course->duration)<span>@include('partials.icon', ['name' => 'clock']) {{ $course->duration }}</span>@endif
                @if($course->difficulty)<span>@include('partials.icon', ['name' => 'chart']) {{ $course->difficulty }}</span>@endif
            </div>
        </div>
    </div>
</section>

<div class="course-body">
    <div class="course-main">
        <section>
            <h2>{{ __('عن') }} {{ __($unit) }}</h2>
            <div class="prose">{!! $course->description !!}</div>
        </section>

        @if(lines($course->outcomes))
            <section>
                <h2>{{ __('ما ستتعلمه') }}</h2>
                <ul class="outcomes">@foreach(lines($course->outcomes) as $o)<li>@include('partials.icon', ['name' => 'check']) <span>{{ $o }}</span></li>@endforeach</ul>
            </section>
        @endif

        <section>
            <div class="panel-head">
                <h2 style="margin:0">{{ __('محتوى') }} {{ __($unit) }}</h2>
                <span class="muted small">{{ $lessonCount }} {{ __('درس') }}@if($course->quizzes->count() && feature('quizzes')) · {{ $course->quizzes->count() }} {{ __('اختبار') }}@endif</span>
            </div>
            <div class="path">
                @php($moduleIndex = 0)
                @foreach($course->levels as $level)
                    @if($course->levels->count() > 1)<div class="path-level">{{ $level->title }}</div>@endif
                    @foreach($level->modules as $module)
                        <details class="path-module" @if($moduleIndex++ === 0) open @endif>
                            <summary><span>{{ $module->title }}</span><span class="row" style="gap:8px"><span class="count">{{ $module->lessons->count() }} {{ __('درس') }}</span>@include('partials.icon', ['name' => 'chevron', 'class' => 'chev'])</span></summary>
                            <ol>
                                @foreach($module->lessons as $lesson)
                                    <li>
                                        <span class="node"></span>
                                        <span class="kind" title="{{ $lesson->typeLabel() }}">@include('partials.icon', ['name' => $kindIcons[$lesson->type] ?? 'file'])</span>
                                        <span>{{ $lesson->title }}</span>
                                        <span class="li-meta">
                                            @if($lesson->is_preview && feature('lesson_preview'))<a class="preview-link" href="{{ route('learn.lesson', [$course, $lesson]) }}">{{ __('معاينة مجانية') }}</a>
                                            @elseif($lesson->duration_seconds){{ gmdate($lesson->duration_seconds >= 3600 ? 'H:i:s' : 'i:s', $lesson->duration_seconds) }}
                                            @else @include('partials.icon', ['name' => 'lock'])@endif
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        </details>
                    @endforeach
                @endforeach
            </div>
        </section>

        @if(lines($course->requirements) || $course->audience)
            <section>
                <h2>{{ __('المتطلبات والفئة المستهدفة') }}</h2>
                @if(lines($course->requirements))<ul class="bullets">@foreach(lines($course->requirements) as $r)<li>{{ $r }}</li>@endforeach</ul>@endif
                @if($course->audience)<p class="prose" style="margin-top:12px"><b>{{ __('الفئة المستهدفة:') }}</b> {{ $course->audience }}</p>@endif
            </section>
        @endif

        @if($course->instructor)
            <section>
                <h2>{{ __('المدرب') }}</h2>
                <div class="instructor-card">
                    @if($course->instructor->avatar)<img class="avatar" src="{{ asset('storage/'.$course->instructor->avatar) }}" alt="">@else<span class="avatar" aria-hidden="true">{{ mb_substr($course->instructor->name, 0, 1) }}</span>@endif
                    <div>
                        <b>{{ $course->instructor->name }}</b>
                        @if($course->instructor->headline)<div class="muted">{{ $course->instructor->headline }}</div>@endif
                        @if($course->instructor->bio)<p class="prose" style="margin-top:10px">{{ $course->instructor->bio }}</p>@endif
                    </div>
                </div>
            </section>
        @endif

        @if($testimonials->isNotEmpty() && feature('testimonials'))
            <section>
                <h2>{{ __('آراء المتدربين') }}</h2>
                <div class="grid-2">
                    @foreach($testimonials as $t)
                        <blockquote class="quote">
                            <div class="stars" aria-label="{{ $t->rating }} / 5">@for($s = 0; $s < $t->rating; $s++)@include('partials.icon', ['name' => 'star'])@endfor</div>
                            <p>{{ $t->body }}</p>
                            <footer><span class="avatar" aria-hidden="true">{{ mb_substr($t->name, 0, 1) }}</span><b>{{ $t->name }}</b></footer>
                        </blockquote>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <aside>
        <div class="buy-card">
            <div class="media">
                @if($course->promo_video_url)
                    <iframe src="{{ (new \App\Models\Lesson)->embedUrl($course->promo_video_url) }}" allowfullscreen title="{{ $course->title }}"></iframe>
                @elseif($course->thumbnail)
                    <img src="{{ asset('storage/'.$course->thumbnail) }}" alt="{{ $course->title }}">
                @else
                    <div class="thumb-placeholder thumb-{{ $course->type }}" style="position:absolute;inset:0">@include('partials.icon', ['name' => ['recorded' => 'video', 'live' => 'live', 'program' => 'layers'][$course->type] ?? 'book'])</div>
                @endif
            </div>
            <div class="buy-body">
                <div class="price">
                    @if($course->isFree())<strong>{{ __('مجاناً') }}</strong>
                    @else
                        <strong>{{ money($course->effectivePrice(), $course->currency) }}</strong>
                        @if($course->sale_price !== null && $course->sale_price < $course->price)<del>{{ money($course->price, $course->currency) }}</del>@endif
                    @endif
                </div>
                @if($maxInstallments > 1 && ! $hasAccess && feature('paid_enrollment'))<div class="note">{{ __('يمكن التقسيط حتى') }} {{ $maxInstallments }} {{ __('دفعات') }}</div>@else<div class="note"></div>@endif

                @if($hasAccess)
                    <a class="btn btn-lg btn-block" href="{{ route('learn.course', $course) }}">{{ __('الدخول إلى قاعة التعلم') }}</a>
                @elseif($subscription)
                    <form method="post" action="{{ route('learn.enroll', $course) }}">@csrf<button class="btn btn-lg btn-block">{{ __('ابدأ التعلم (ضمن اشتراكك)') }}</button></form>
                @elseif($course->seatsLeft() === 0)
                    <div class="alert error">{{ __('اكتمل العدد') }}</div>
                @elseif($course->isFree() && ! feature('free_enrollment'))
                    <div class="alert info">{{ __('التسجيل مغلق حالياً') }}</div>
                @elseif($course->isFree())
                    <form method="post" action="{{ route('learn.enroll', $course) }}">@csrf<button class="btn btn-lg btn-block">{{ __('سجّل مجاناً') }}</button></form>
                @elseif(! feature('paid_enrollment'))
                    <div class="alert info">{{ __('التسجيل مغلق حالياً') }}</div>
                @else
                    <a class="btn btn-lg btn-block" href="{{ route('checkout.show', ['course', $course->id]) }}">{{ __('سجّل الآن') }}</a>
                @endif

                <ul class="fact-list">
                    <li>{{ __('الدروس') }} <b>{{ $lessonCount }}</b></li>
                    @if($course->duration)<li>{{ __('المدة') }} <b>{{ $course->duration }}</b></li>@endif
                    @if($course->difficulty)<li>{{ __('المستوى') }} <b>{{ $course->difficulty }}</b></li>@endif
                    <li>{{ __('الوصول') }} <b>{{ $course->access_days ? $course->access_days.' '.__('يوماً من تاريخ التسجيل') : __('وصول دائم') }}</b></li>
                    @if($course->starts_on)<li>{{ __('تاريخ البدء') }} <b>{{ $course->starts_on->format('Y-m-d') }}</b></li>@endif
                    @if($course->schedule_note)<li>{{ __('المواعيد') }} <b>{{ $course->schedule_note }}</b></li>@endif
                    @if($course->seatsLeft() !== null)<li>{{ __('المقاعد المتبقية') }} <b>{{ $course->seatsLeft() }}</b></li>@endif
                    @if($course->certificate_enabled && feature('certificates'))<li>{{ __('الشهادة') }} <b>{{ __('شهادة إتمام قابلة للتحقق') }}</b></li>@endif
                </ul>
                @foreach($packages as $package)
                    <div class="pkg-note">{{ __('ضمن') }} <a href="{{ route('packages.show', $package) }}">{{ $package->title }}</a> — {{ money($package->effectivePrice(), $package->currency) }}</div>
                @endforeach
            </div>
        </div>
    </aside>
</div>

@if($related->isNotEmpty())
<section class="section">
    <div class="section-head"><div><h2>{{ __('دورات ذات صلة') }}</h2></div><a href="{{ route('courses.index', $course->category ? ['category' => $course->category->slug] : []) }}" class="link-arrow">{{ __('المزيد') }}</a></div>
    <div class="course-grid">@foreach($related as $course) @include('partials.course-card') @endforeach</div>
</section>
@endif
@endsection
