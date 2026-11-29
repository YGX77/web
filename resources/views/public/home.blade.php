@extends('layouts.app')
@section('content')
{{-- Hero --}}
<section class="hero">
    <div>
        <span class="hero-pill">@include('partials.icon', ['name' => 'star']) {{ __('منهج · تدريب · تطوير') }}</span>
        <h1>{{ __('رحلتك نحو النجاح') }} <span class="accent">{{ __('تبدأ من هنا.') }}</span></h1>
        <p class="lead">{{ setting('home_intro', 'دورات وبرامج تدريبية عالية الجودة تبني مهاراتك وتطلق إمكاناتك — بالسرعة التي تناسبك.') }}</p>
        <div class="hero-actions">
            <a href="{{ route('courses.index') }}" class="btn btn-lg">{{ __('تصفح الدورات') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'icon-arrow'])</a>
            @feature('founder')<a href="{{ route('founder') }}" class="btn btn-lg btn-ghost">@include('partials.icon', ['name' => 'play']) {{ __('تعرّف على الدكتور أحمد جاد') }}</a>@endfeature
        </div>
        @feature('home_search')
        <form action="{{ route('courses.index') }}" class="hero-search" role="search">
            <input type="search" name="q" placeholder="{{ __('ابحث عن دورة أو برنامج...') }}" aria-label="{{ __('بحث') }}">
            <button class="btn btn-ghost" aria-label="{{ __('بحث') }}">@include('partials.icon', ['name' => 'search'])</button>
        </form>
        @endfeature
    </div>
    <div class="hero-art" aria-hidden="true">
        <svg viewBox="0 0 520 400" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="g-book" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#16336a"/><stop offset="1" stop-color="#0a1d3d"/></linearGradient>
                <linearGradient id="g-page" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fbf7ee"/><stop offset="1" stop-color="#d9c9a6"/></linearGradient>
                <linearGradient id="g-cap" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#173a75"/><stop offset="1" stop-color="#0b2048"/></linearGradient>
                <linearGradient id="g-tassel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e3c68a"/><stop offset="1" stop-color="#a8823e"/></linearGradient>
            </defs>
            <path d="M40 330c40-200 180-300 330-260" fill="none" stroke="#1a3563" stroke-width="2"/>
            <path d="M120 70l6 14 14 6-14 6-6 14-6-14-14-6 14-6Z" fill="#c9a25a" opacity=".7"/>
            <path d="M80 130l4 9 9 4-9 4-4 9-4-9-9-4 9-4Z" fill="#c9a25a" opacity=".5"/>
            <ellipse cx="290" cy="352" rx="210" ry="22" fill="#000" opacity=".35"/>
            {{-- books --}}
            <rect x="110" y="268" width="330" height="70" rx="10" fill="url(#g-book)"/>
            <rect x="120" y="280" width="140" height="46" rx="6" fill="url(#g-page)"/>
            <path d="M126 292h128M126 303h128M126 314h128" stroke="#a8936a" stroke-width="1.4"/>
            <rect x="150" y="212" width="290" height="62" rx="10" fill="url(#g-book)"/>
            <rect x="160" y="224" width="120" height="40" rx="6" fill="url(#g-page)"/>
            <path d="M166 236h108M166 246h108M166 256h108" stroke="#a8936a" stroke-width="1.4"/>
            {{-- cap --}}
            <path d="M240 168c0 36 25 52 70 52s70-16 70-52v-26H240Z" fill="#0d2550"/>
            <path d="M150 120 310 62l160 58-160 58Z" fill="url(#g-cap)" stroke="#2a4a80" stroke-width="1.5"/>
            <circle cx="310" cy="120" r="8" fill="#c9a25a"/>
            <path d="M310 120c40 8 78 18 98 34v62" fill="none" stroke="#c9a25a" stroke-width="5" stroke-linecap="round"/>
            <path d="M398 214h20l6 58c-10 6-22 6-32 0Z" fill="url(#g-tassel)"/>
        </svg>
    </div>
</section>

{{-- Features strip --}}
@feature('home_features')
<section class="features">
    <div class="feature">@include('partials.icon', ['name' => 'zap'])<div><b>{{ __('وصول مرن') }}</b><span>{{ __('تعلّم في أي وقت يناسبك') }}</span></div></div>
    <div class="feature">@include('partials.icon', ['name' => 'badge-check'])<div><b>{{ __('شهادات معتمدة') }}</b><span>{{ __('قابلة للتحقق برمز فريد') }}</span></div></div>
    <div class="feature">@include('partials.icon', ['name' => 'devices'])<div><b>{{ __('من أي جهاز') }}</b><span>{{ __('الحاسوب أو الجوال أو اللوحي') }}</span></div></div>
    <div class="feature">@include('partials.icon', ['name' => 'headset'])<div><b>{{ __('دعم ومتابعة') }}</b><span>{{ __('فريقنا معك خطوة بخطوة') }}</span></div></div>
</section>
@endfeature

{{-- Categories --}}
@if(feature('home_categories'))
<section class="section">
    <div class="section-head">
        <div><div class="eyebrow">{{ __('استكشف المجالات') }}</div><h2>{{ __('اختر الدورة المناسبة لأهدافك') }}</h2></div>
        <a href="{{ route('courses.index') }}" class="link-arrow">{{ __('كل الدورات') }}</a>
    </div>
    @php($catIcons = ['brain', 'chart', 'users', 'megaphone', 'calculator', 'heart', 'globe', 'flask', 'palette', 'code'])
    <div class="categories">
        @foreach(feature('categories') ? $categories : [] as $i => $category)
            <a class="category" href="{{ route('courses.index', ['category' => $category->slug]) }}">
                @include('partials.icon', ['name' => $catIcons[$i % count($catIcons)]])
                <span>{{ $category->name }}</span>
            </a>
        @endforeach
        @foreach(\Illuminate\Support\Arr::only(\App\Models\Course::TYPES, app(\App\Support\Features::class)->courseTypes()) as $type => $label)
            <a class="category" href="{{ route('courses.index', ['type' => $type]) }}">
                @include('partials.icon', ['name' => ['recorded' => 'video', 'live' => 'live', 'program' => 'layers'][$type]])
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- Popular courses --}}
@if($popular->isNotEmpty() && feature('home_popular'))
<section class="section">
    <div class="section-head">
        <div><div class="eyebrow">{{ __('الأكثر طلباً') }}</div><h2>{{ __('الدورات الأكثر شعبية') }}</h2></div>
        <a href="{{ route('courses.index', ['sort' => 'popular']) }}" class="link-arrow">{{ __('عرض كل الدورات') }}</a>
    </div>
    <div class="course-grid">@foreach($popular as $course) @include('partials.course-card') @endforeach</div>
</section>
@endif

{{-- Programs --}}
@if($programs->isNotEmpty() && feature('home_programs'))
<section class="section">
    <div class="section-head">
        <div><div class="eyebrow">{{ __('مسارات متكاملة') }}</div><h2>{{ __('البرامج التدريبية المتكاملة') }}</h2></div>
        <a href="{{ route('courses.index', ['type' => 'program']) }}" class="link-arrow">{{ __('كل البرامج') }}</a>
    </div>
    <div class="course-grid">@foreach($programs as $course) @include('partials.course-card') @endforeach</div>
</section>
@endif

{{-- Events --}}
@if($events->isNotEmpty() && feature('home_events'))
<section class="section">
    <div class="section-head">
        <div><div class="eyebrow">{{ __('لقاءات مباشرة') }}</div><h2>{{ __('الفعاليات القادمة') }}</h2></div>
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

{{-- Testimonials --}}
@if($testimonials->isNotEmpty() && feature('home_testimonials'))
<section class="section">
    <div class="section-head">
        <div><div class="eyebrow">{{ __('قصص نجاح') }}</div><h2>{{ __('ماذا يقول متدربونا') }}</h2></div>
        <a href="{{ route('testimonials.index') }}" class="link-arrow">{{ __('المزيد من الآراء') }}</a>
    </div>
    <div class="grid">
        @foreach($testimonials as $t)
            <blockquote class="quote">
                <div class="stars">{{ str_repeat('★', $t->rating) }}</div>
                <p>"{{ $t->body }}"</p>
                <footer>— {{ $t->name }}{{ $t->title ? '، '.$t->title : '' }}</footer>
            </blockquote>
        @endforeach
    </div>
</section>
@endif

{{-- Blog --}}
@if($posts->isNotEmpty() && feature('home_blog'))
<section class="section">
    <div class="section-head">
        <div><div class="eyebrow">{{ __('المدونة') }}</div><h2>{{ __('أحدث المقالات') }}</h2></div>
        <a href="{{ route('blog.index') }}" class="link-arrow">{{ __('كل المقالات') }}</a>
    </div>
    <div class="grid">@foreach($posts as $post)<a class="box" href="{{ route('blog.show', $post) }}"><h3>{{ $post->title }}</h3><p class="muted small" style="margin:0">{{ $post->excerpt }}</p></a>@endforeach</div>
</section>
@endif

{{-- CTA --}}
@feature('home_cta')
<section class="section cta-band">
    <h2>{{ __('مستعد لبدء رحلة التعلم؟') }}</h2>
    <p>{{ __('انضم إلى متدربي المعهد وخذ الخطوة الأولى نحو أهدافك.') }}</p>
    <div class="row" style="justify-content:center">
        @auth
            <a href="{{ route('courses.index') }}" class="btn btn-lg">{{ __('تصفح الدورات') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'icon-arrow'])</a>
        @elseif(feature('registration'))
            <a href="{{ route('register') }}" class="btn btn-lg">{{ __('أنشئ حسابك مجاناً') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'icon-arrow'])</a>
        @endauth
        @feature('certificate_verify')<a href="{{ route('certificates.verify') }}" class="btn btn-lg btn-ghost">{{ __('التحقق من شهادة') }}</a>@endfeature
    </div>
    @if($learnersCount > 0)
        <div class="learners">
            <div class="avatars">
                <span style="background:#e3c68a">م</span><span style="background:#93c5fd">س</span><span style="background:#86efac">خ</span>
            </div>
            <div><b>+{{ number_format($learnersCount) }}</b><small>{{ __('متدرب نشط') }} · {{ $coursesCount }} {{ __('دورة') }}</small></div>
        </div>
    @endif
</section>
@endfeature
@endsection
