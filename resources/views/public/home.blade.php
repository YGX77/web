@extends('layouts.app')
@section('content')
@php
    $typeIcons = ['recorded' => 'video', 'live' => 'live', 'program' => 'layers'];
    $catIcons = ['brain', 'chart', 'users', 'megaphone', 'calculator', 'heart', 'globe', 'flask', 'palette', 'code'];
@endphp

{{-- Hero: promise + a live preview of the institute's leading course --}}
<section class="hero-band on-navy">
    <div class="container hero">
        <div>
            <h1>{{ __('رحلتك نحو النجاح') }} <span class="accent">{{ __('تبدأ من هنا') }}</span></h1>
            <p class="lead">{{ setting('home_intro', 'دورات وبرامج تدريبية عالية الجودة تبني مهاراتك وتطلق إمكاناتك — بالسرعة التي تناسبك.') }}</p>
            <div class="hero-actions">
                <a href="{{ route('courses.index') }}" class="btn btn-lg">{{ __('تصفح الدورات') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'icon-dir'])</a>
                @feature('founder')<a href="{{ route('founder') }}" class="btn btn-lg btn-outline">{{ __('تعرّف على الدكتور أحمد جاد') }}</a>@endfeature
            </div>
            @feature('home_search')
            <form action="{{ route('courses.index') }}" class="hero-search" role="search">
                <div class="search-field">@include('partials.icon', ['name' => 'search'])<input type="search" name="q" placeholder="{{ __('ابحث عن دورة أو برنامج...') }}" aria-label="{{ __('بحث') }}"></div>
                <button class="btn btn-lg btn-navy" style="border-color:rgba(255,255,255,.2)">{{ __('بحث') }}</button>
            </form>
            @endfeature
            @if($coursesCount > 0)
            <div class="hero-proof">
                <div><b>{{ number_format($coursesCount) }}</b>{{ __('دورة وبرنامج منشور') }}</div>
                @if($lessonsCount > 0)<div><b>{{ number_format($lessonsCount) }}</b>{{ __('درس تعليمي') }}</div>@endif
                @if($learnersCount > 0)<div><b>{{ number_format($learnersCount) }}</b>{{ __('متدرب مسجل') }}</div>@endif
            </div>
            @endif
        </div>

        <div class="hero-preview">
            @if($spotlight)
                @php($lessons = $spotlight->levels->flatMap->modules->flatMap->lessons)
                <span class="preview-tab">{{ $spotlight->is_featured ? __('الأكثر طلباً') : __('دورة مميزة') }}</span>
                <article class="preview-card">
                    <div class="thumb">
                        @if($spotlight->thumbnail)
                            <img src="{{ asset('storage/'.$spotlight->thumbnail) }}" alt="" width="640" height="340">
                        @else
                            <div class="thumb-placeholder thumb-{{ $spotlight->type }}">@include('partials.icon', ['name' => $typeIcons[$spotlight->type] ?? 'book'])</div>
                        @endif
                    </div>
                    <div class="preview-body">
                        <span class="tag">{{ $spotlight->category?->name ?? $spotlight->typeLabel() }}</span>
                        <h3><a href="{{ route('courses.show', $spotlight) }}">{{ $spotlight->title }}</a></h3>
                        <div class="preview-meta">
                            @if($spotlight->instructor)<span>@include('partials.icon', ['name' => 'user']) {{ $spotlight->instructor->name }}</span>@endif
                            @if($lessons->count())<span>@include('partials.icon', ['name' => 'list']) {{ $lessons->count() }} {{ __('درس') }}</span>@endif
                            @if($h = $spotlight->hoursLabel())<span>@include('partials.icon', ['name' => 'clock']) {{ $h }}</span>@endif
                        </div>
                        @if($lessons->count())
                            <div class="path path-compact">
                                <ol class="preview-path">
                                    @foreach($lessons->take(3) as $l)
                                        <li><span class="node"></span><span>{{ $l->title }}</span>@if($l->is_preview && feature('lesson_preview'))<span class="li-meta"><span class="pill pill-free">{{ __('معاينة') }}</span></span>@endif</li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                        <div class="preview-foot">
                            <span class="price">
                                @if($spotlight->isFree())<strong>{{ __('مجاناً') }}</strong>
                                @else<strong>{{ money($spotlight->effectivePrice(), $spotlight->currency) }}</strong>@if($spotlight->sale_price !== null && $spotlight->sale_price < $spotlight->price)<del>{{ money($spotlight->price, $spotlight->currency) }}</del>@endif
                                @endif
                            </span>
                            <a href="{{ route('courses.show', $spotlight) }}" class="btn btn-navy">{{ __('تفاصيل الدورة') }}</a>
                        </div>
                    </div>
                </article>
            @endif
        </div>
    </div>
</section>

<div class="home">
{{-- What the institute offers --}}
@feature('home_features')
<section class="values" aria-label="{{ __('مزايا المنصة') }}">
    <div class="value">@include('partials.icon', ['name' => 'layers'])<div><b>{{ __('دورات مسجلة ومباشرة') }}</b><span>{{ __('وبرامج متكاملة بمستويات ووحدات') }}</span></div></div>
    @feature('certificates')<div class="value">@include('partials.icon', ['name' => 'badge-check'])<div><b>{{ __('شهادات قابلة للتحقق') }}</b><span>{{ __('برمز فريد يمكن لأي جهة التحقق منه') }}</span></div></div>@endfeature
    <div class="value">@include('partials.icon', ['name' => 'devices'])<div><b>{{ __('تعلّم من أي جهاز') }}</b><span>{{ __('وتابع من حيث توقفت') }}</span></div></div>
    <div class="value">@include('partials.icon', ['name' => 'headset'])<div><b>{{ __('دعم ومتابعة') }}</b><span>{{ __('فريق المعهد معك خطوة بخطوة') }}</span></div></div>
</section>
@endfeature

{{-- Categories --}}
@if(feature('home_categories'))
<section class="section">
    <div class="section-head">
        <div><h2>{{ __('اختر المجال المناسب لأهدافك') }}</h2><p>{{ __('تصفح الدورات حسب المجال أو نوع البرنامج.') }}</p></div>
        <a href="{{ route('courses.index') }}" class="link-arrow">{{ __('كل الدورات') }}</a>
    </div>
    <div class="categories">
        @foreach(feature('categories') ? $categories : [] as $i => $category)
            <a class="category" href="{{ route('courses.index', ['category' => $category->slug]) }}">
                <span class="cat-icon">@include('partials.icon', ['name' => $catIcons[$i % count($catIcons)]])</span>
                <span><b>{{ $category->name }}</b><small>{{ $category->courses_count ? $category->courses_count.' '.__('دورة') : ($category->description ? \Illuminate\Support\Str::limit($category->description, 40) : __('قريباً')) }}</small></span>
            </a>
        @endforeach
        @foreach(\Illuminate\Support\Arr::only(\App\Models\Course::TYPES, app(\App\Support\Features::class)->courseTypes()) as $type => $label)
            <a class="category" href="{{ route('courses.index', ['type' => $type]) }}">
                <span class="cat-icon">@include('partials.icon', ['name' => $typeIcons[$type]])</span>
                <span><b>{{ $label }}</b><small>{{ __('حسب نوع البرنامج') }}</small></span>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- Popular courses --}}
@if($popular->isNotEmpty() && feature('home_popular'))
<section class="section">
    <div class="section-head">
        <div><h2>{{ __('الدورات الأكثر طلباً') }}</h2><p>{{ __('اختيارات المتدربين في المعهد.') }}</p></div>
        <a href="{{ route('courses.index', ['sort' => 'popular']) }}" class="link-arrow">{{ __('عرض كل الدورات') }}</a>
    </div>
    <div class="course-grid">@foreach($popular as $course) @include('partials.course-card') @endforeach</div>
</section>
@endif

{{-- Programs --}}
@if($programs->isNotEmpty() && feature('home_programs'))
<section class="band-white band-pad">
    <div class="section-head">
        <div><h2>{{ __('البرامج التدريبية المتكاملة') }}</h2><p>{{ __('مسارات متدرجة بمستويات ووحدات واختبارات، تنتهي بشهادة إتمام.') }}</p></div>
        <a href="{{ route('courses.index', ['type' => 'program']) }}" class="link-arrow">{{ __('كل البرامج') }}</a>
    </div>
    <div class="course-grid">@foreach($programs as $course) @include('partials.course-card') @endforeach</div>
</section>
@endif

{{-- Why choose us: product capabilities only --}}
<section class="band-navy band-pad on-navy">
    <div class="why">
        <div class="section-head" style="display:block">
            <h2>{{ __('لماذا تتعلم مع المعهد الدولي جاد؟') }}</h2>
            <p>{{ __('منصة صُممت لتتعلم بانتظام وتصل إلى نهاية البرنامج، لا لتجمع دورات لا تكملها.') }}</p>
            <a href="{{ route('courses.index') }}" class="btn" style="margin-top:20px">{{ __('ابدأ التصفح') }}</a>
        </div>
        <div class="why-list">
            <div class="why-item">@include('partials.icon', ['name' => 'layers'])<h3>{{ __('محتوى منظم ومتدرج') }}</h3><p>{{ __('مستويات ووحدات ودروس واختبارات، مع تتبع واضح لتقدمك.') }}</p></div>
            @feature('live_sessions')<div class="why-item">@include('partials.icon', ['name' => 'live'])<h3>{{ __('محاضرات مباشرة وتسجيلاتها') }}</h3><p>{{ __('يظهر رابط الحضور قبل الموعد، والتسجيل متاح بعد المحاضرة.') }}</p></div>@endfeature
            @feature('certificates')<div class="why-item">@include('partials.icon', ['name' => 'award'])<h3>{{ __('شهادة إتمام موثقة') }}</h3><p>{{ __('تصدر عند استيفاء شروط الدورة، ويمكن التحقق منها برمزها.') }}</p></div>@endfeature
            <div class="why-item">@include('partials.icon', ['name' => 'card'])<h3>{{ __('طرق دفع مرنة') }}</h3><p>{{ __('دفع إلكتروني أو تحويل بنكي، مع إمكانية التقسيط لبعض البرامج.') }}</p></div>
        </div>
    </div>
</section>

{{-- Instructor highlight --}}
@if($instructor && feature('founder'))
<section class="section">
    <div class="instructor">
        @if($instructor->avatar)
            <img src="{{ asset('storage/'.$instructor->avatar) }}" alt="{{ $instructor->name }}" class="avatar avatar-xl">
        @else
            <span class="avatar avatar-xl" aria-hidden="true">{{ mb_substr($instructor->name, 0, 1) }}</span>
        @endif
        <div>
            <h3>{{ $instructor->name }}</h3>
            @if($instructor->headline)<div class="role">{{ $instructor->headline }}</div>@endif
            @if($instructor->bio)<p class="lead" style="max-width:68ch">{{ \Illuminate\Support\Str::limit($instructor->bio, 320) }}</p>@endif
            <div class="row">
                <span class="tag">{{ $instructor->teaching_courses_count }} {{ __('دورة منشورة') }}</span>
                <a href="{{ route('founder') }}" class="link-arrow">{{ __('اقرأ السيرة الكاملة') }}</a>
            </div>
        </div>
    </div>
</section>
@endif

{{-- Events --}}
@if($events->isNotEmpty() && feature('home_events'))
<section class="section">
    <div class="section-head">
        <div><h2>{{ __('الفعاليات القادمة') }}</h2><p>{{ __('لقاءات وندوات مباشرة مع المعهد.') }}</p></div>
        <a href="{{ route('events.index') }}" class="link-arrow">{{ __('كل الفعاليات') }}</a>
    </div>
    <div class="grid">
        @foreach($events as $event)
            <a class="event-card" href="{{ route('events.show', $event) }}">
                <div class="event-date"><b>{{ $event->starts_at->format('d') }}</b>{{ $event->starts_at->translatedFormat('M') }}</div>
                <div><span class="tag">{{ $event->typeLabel() }}</span><h3>{{ $event->title }}</h3><div class="muted small">{{ $event->starts_at->format('H:i') }} · {{ $event->location }}</div></div>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- Testimonials (approved and featured only) --}}
@if($testimonials->isNotEmpty() && feature('home_testimonials'))
<section class="section">
    <div class="section-head">
        <div><h2>{{ __('ماذا يقول متدربونا') }}</h2><p>{{ __('آراء منشورة بعد مراجعة المعهد.') }}</p></div>
        <a href="{{ route('testimonials.index') }}" class="link-arrow">{{ __('المزيد من الآراء') }}</a>
    </div>
    <div class="grid">
        @foreach($testimonials as $t)
            <blockquote class="quote">
                <div class="stars" aria-label="{{ $t->rating }} / 5">@for($s = 0; $s < $t->rating; $s++)@include('partials.icon', ['name' => 'star'])@endfor</div>
                <p>{{ $t->body }}</p>
                <footer><span class="avatar" aria-hidden="true">{{ mb_substr($t->name, 0, 1) }}</span><span><b>{{ $t->name }}</b>{{ $t->title }}</span></footer>
            </blockquote>
        @endforeach
    </div>
</section>
@endif

{{-- Numbers straight from the database; zero values are not shown --}}
@php($numbers = array_filter([
    [__('دورة وبرنامج'), $coursesCount],
    [__('درس تعليمي'), $lessonsCount],
    [__('متدرب مسجل'), $learnersCount],
    [__('شهادة صادرة'), $certificatesCount],
], fn ($n) => $n[1] > 0))
@if(count($numbers) >= 2)
<section class="section">
    <div class="stat-row" style="grid-template-columns:repeat({{ count($numbers) }},1fr)">
        @foreach($numbers as [$label, $value])<div><b>{{ number_format($value) }}</b><span>{{ $label }}</span></div>@endforeach
    </div>
</section>
@endif

{{-- FAQ --}}
@if($faqs->isNotEmpty())
<section class="section">
    <div class="section-head">
        <div><h2>{{ __('الأسئلة الشائعة') }}</h2><p>{{ __('إجابات سريعة قبل أن تبدأ.') }}</p></div>
        <a href="{{ route('faq') }}" class="link-arrow">{{ __('كل الأسئلة') }}</a>
    </div>
    <div class="faq-list">
        @foreach($faqs as $faq)
            <details><summary>{{ $faq->question }}</summary><div class="answer">{!! nl2br(e($faq->answer)) !!}</div></details>
        @endforeach
    </div>
</section>
@endif

{{-- Blog --}}
@if($posts->isNotEmpty() && feature('home_blog'))
<section class="section">
    <div class="section-head">
        <div><h2>{{ __('أحدث المقالات') }}</h2></div>
        <a href="{{ route('blog.index') }}" class="link-arrow">{{ __('كل المقالات') }}</a>
    </div>
    <div class="grid">@foreach($posts as $post)<a class="box event-card" style="display:block" href="{{ route('blog.show', $post) }}"><h3 style="margin-top:0">{{ $post->title }}</h3><p class="muted small" style="margin:0">{{ $post->excerpt }}</p></a>@endforeach</div>
</section>
@endif

{{-- Closing call to action --}}
@feature('home_cta')
<section class="section">
    <div class="cta-band">
        <div style="position:relative;z-index:1">
            <h2>{{ __('مستعد لبدء رحلة التعلم؟') }}</h2>
            <p>{{ __('أنشئ حسابك واختر دورتك الأولى، وتابع تقدمك حتى تحصل على شهادتك.') }}</p>
        </div>
        <div class="row on-navy">
            @auth
                <a href="{{ route('courses.index') }}" class="btn btn-lg">{{ __('تصفح الدورات') }}</a>
            @elseif(feature('registration'))
                <a href="{{ route('register') }}" class="btn btn-lg">{{ __('أنشئ حسابك مجاناً') }}</a>
            @endauth
            @feature('certificate_verify')<a href="{{ route('certificates.verify') }}" class="btn btn-lg btn-outline">{{ __('التحقق من شهادة') }}</a>@endfeature
        </div>
    </div>
</section>
@endfeature
</div>
@endsection
