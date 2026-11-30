@php($locales = config('app.locales'))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $locales[app()->getLocale()]['dir'] ?? 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' | ' : '' }}{{ setting('site_name', config('app.name')) }}</title>
    <meta name="description" content="{{ $metaDescription ?? setting('site_description') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:title" content="{{ $title ?? setting('site_name', config('app.name')) }}">
    <meta property="og:description" content="{{ $metaDescription ?? setting('site_description') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @isset($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endisset
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Playfair+Display:wght@800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=16">
    <meta name="theme-color" content="#0b1f3f">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @stack('head')
</head>
<body>
<a href="#main" class="sr-only">{{ __('تخطَّ إلى المحتوى') }}</a>
@if(session('impersonator_id'))
    <div class="impersonating">
        {{ __('تتصفح المنصة بحساب') }} {{ auth()->user()->name }}
        <form method="post" action="{{ route('admin.stop-impersonating') }}" class="inline">@csrf<button class="btn btn-sm btn-navy">{{ __('العودة لحسابي') }}</button></form>
    </div>
@endif
@if(config('app.static_export'))
    <div class="static-banner">
        {{ __('هذه نسخة عرض للموقع. التسجيل والدفع وقاعة التعلم ولوحة الإدارة تعمل في النسخة الكاملة من المنصة.') }}
        @if(config('app.full_app_url'))<a href="{{ config('app.full_app_url') }}">{{ __('افتح المنصة الكاملة') }}</a>@endif
    </div>
@endif
<header class="site-header">
    <div class="container header-inner">
        @include('partials.brand', ['id' => 'h'])
        <nav class="main-nav" id="main-nav" aria-label="{{ __('القائمة الرئيسية') }}">
            <form action="{{ route('courses.index') }}" class="nav-search mobile-only" role="search">
                <div class="search-field">@include('partials.icon', ['name' => 'search'])<input type="search" name="q" placeholder="{{ __('ابحث عن دورة أو برنامج...') }}" aria-label="{{ __('بحث') }}"></div>
            </form>
            @foreach([
                'home' => ['الرئيسية', 'home', null],
                'courses.index' => ['الدورات', 'courses.*', null],
                'certificates.verify' => ['تحقق من شهادات', 'certificates.verify', 'certificate_verify'],
                'about' => ['من نحن', 'about', 'about'],
                'blog.index' => ['المدونة', 'blog.*', 'blog'],
            ] as $route => [$label, $pattern, $flag])
                @continue($flag && ! feature($flag))
                <a href="{{ route($route) }}" @class(['active' => request()->routeIs($pattern)]) @if(request()->routeIs($pattern)) aria-current="page" @endif>{{ __($label) }}</a>
            @endforeach
            @guest
                <a href="{{ route('login') }}" class="mobile-only">{{ __('تسجيل الدخول') }}</a>
            @else
                @if(auth()->user()->isStaff())<a href="{{ route('admin.dashboard') }}" class="mobile-only">{{ __('لوحة الإدارة') }}</a>@endif
            @endguest
        </nav>
        <div class="header-end">
        <form action="{{ route('courses.index') }}" class="header-search" role="search">
            @include('partials.icon', ['name' => 'search'])
            <input type="search" name="q" value="{{ request()->routeIs('courses.index') ? request('q') : '' }}" placeholder="{{ __('ابحث عن دورة...') }}" aria-label="{{ __('بحث') }}">
        </form>
        <div class="user-nav">
            @auth
                @php($unread = feature('notify_database') ? auth()->user()->unreadNotifications()->count() : 0)
                @feature('notify_database')<a href="{{ route('student.notifications') }}" class="icon-btn" aria-label="{{ __('الإشعارات') }}">@include('partials.icon', ['name' => 'bell'])@if($unread)<span class="badge">{{ $unread }}</span>@endif</a>@endfeature
                @if(auth()->user()->isStaff())<a href="{{ route('admin.dashboard') }}" class="hide-sm">{{ __('لوحة الإدارة') }}</a>@endif
                <a href="{{ route('student.dashboard') }}" class="btn btn-sm">@include('partials.icon', ['name' => 'user']) {{ __('حسابي') }}</a>
            @else
                <a href="{{ route('login') }}" class="hide-sm">{{ __('تسجيل الدخول') }}</a>
                @feature('registration')<a href="{{ route('register') }}" class="btn btn-sm">{{ __('إنشاء حساب') }}</a>@else<a href="{{ route('login') }}" class="btn btn-sm show-sm-inline">{{ __('دخول') }}</a>@endfeature
            @endauth
            @if(count(config('app.enabled_locales')) > 1 && feature('language_switch'))
                <span class="lang hide-sm">
                    @foreach(config('app.enabled_locales') as $code)<a href="?lang={{ $code }}">{{ $locales[$code]['name'] ?? $code }}</a> @endforeach
                </span>
            @endif
            <button class="nav-toggle icon-btn" type="button" aria-label="{{ __('القائمة') }}" aria-controls="main-nav" aria-expanded="false" data-toggle-nav>@include('partials.icon', ['name' => 'menu'])</button>
        </div>
        </div>
    </div>
</header>

<main class="container page" id="main">
    @include('partials.flash')
    @hasSection('student')
        <div class="student-layout">
            <aside class="student-nav" aria-label="{{ __('قائمة حسابي') }}">
                <div class="who">
                    <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <div><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->email }}</small></div>
                </div>
                @foreach(array_filter([
                    ['student.dashboard', 'student.dashboard', 'لوحة التحكم', 'home', true],
                    ['student.courses', 'student.courses', 'دوراتي وقاعة التعلم', 'book', true],
                    ['student.schedule', 'student.schedule', 'المواعيد والتسجيلات', 'calendar', feature('live_sessions')],
                    ['student.favorites', 'student.favorites', 'الدروس المفضلة', 'heart', feature('favorites')],
                    ['student.certificates', 'student.certificates', 'شهاداتي', 'award', feature('certificates')],
                    ['student.orders', 'student.orders*', 'تسجيلاتي ومدفوعاتي', 'receipt', true],
                    ['student.notifications', 'student.notifications', 'الإشعارات', 'bell', feature('notify_database')],
                    ['student.support', 'student.support*', 'الدعم الفني والإداري', 'headset', feature('support_tickets')],
                    ['student.affiliate', 'student.affiliate', 'التسويق بالعمولة', 'percent', feature('affiliates')],
                    ['student.profile', 'student.profile', 'الملف الشخصي', 'settings', true],
                    ['security', 'security', 'الأمان والتحقق بخطوتين', 'shield', feature('two_factor')],
                ], fn ($i) => $i[4]) as [$route, $pattern, $label, $icon])
                    <a href="{{ route($route) }}" @class(['active' => request()->routeIs($pattern)]) @if(request()->routeIs($pattern)) aria-current="page" @endif>@include('partials.icon', ['name' => $icon]) {{ __($label) }}</a>
                @endforeach
            </aside>
            <section class="student-content">@yield('student')</section>
        </div>
    @else
        @yield('content')
    @endif
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            @include('partials.brand', ['id' => 'f', 'large' => true])
            <div class="brand-motto">KNOWLEDGE · PRACTICE · IMPACT</div>
            <p>{{ setting('site_tagline') }}</p>
            <div class="socials">
                @foreach(['x' => 'x', 'youtube' => 'youtube', 'facebook' => 'facebook', 'instagram' => 'instagram', 'telegram' => 'telegram'] as $key => $icon)
                    @if(setting('social_'.$key))<a href="{{ setting('social_'.$key) }}" target="_blank" rel="noopener" aria-label="{{ $key }}">@include('partials.icon', ['name' => $icon])</a>@endif
                @endforeach
                @if(setting('contact_whatsapp'))<a href="https://wa.me/{{ setting('contact_whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp">@include('partials.icon', ['name' => 'whatsapp'])</a>@endif
                @if(setting('contact_email'))<a href="mailto:{{ setting('contact_email') }}" aria-label="Email">@include('partials.icon', ['name' => 'mail'])</a>@endif
            </div>
        </div>
        <div>
            <h4>{{ __('التعلم') }}</h4>
            <a href="{{ route('courses.index') }}">{{ __('الدورات والبرامج') }}</a>
            @if(feature('packages') || feature('subscriptions'))<a href="{{ route('packages.index') }}">{{ __('الباقات والاشتراكات') }}</a>@endif
            @feature('events')<a href="{{ route('events.index') }}">{{ __('الفعاليات والمحاضرات') }}</a>@endfeature
            @feature('library')<a href="{{ route('library.index') }}">{{ __('المكتبة التعليمية') }}</a>@endfeature
        </div>
        <div>
            <h4>{{ __('المعهد') }}</h4>
            @feature('about')<a href="{{ route('about') }}">{{ __('من نحن') }}</a>@endfeature
            @feature('founder')<a href="{{ route('founder') }}">{{ __('الدكتور أحمد جاد') }}</a>@endfeature
            @feature('blog')<a href="{{ route('blog.index') }}">{{ __('المدونة') }}</a>@endfeature
            @feature('testimonials')<a href="{{ route('testimonials.index') }}">{{ __('آراء المتدربين') }}</a>@endfeature
        </div>
        <div>
            <h4>{{ __('الدعم') }}</h4>
            @feature('faq')<a href="{{ route('faq') }}">{{ __('الأسئلة الشائعة') }}</a>@endfeature
            @feature('contact')<a href="{{ route('contact') }}">{{ __('اتصل بنا') }}</a>@endfeature
            @feature('certificate_verify')<a href="{{ route('certificates.verify') }}">{{ __('التحقق من الشهادات') }}</a>@endfeature
            @auth @feature('support_tickets')<a href="{{ route('student.support') }}">{{ __('الدعم الفني') }}</a>@endfeature @endauth
        </div>
        @feature('newsletter')
        <div>
            <h4>{{ __('اشترك في النشرة البريدية') }}</h4>
            <p style="margin-top:0">{{ __('احصل على أحدث الدورات والفعاليات والعروض.') }}</p>
            <form method="post" action="{{ route('newsletter.subscribe') }}" class="newsletter">
                @csrf
                <input type="email" name="email" placeholder="{{ __('بريدك الإلكتروني') }}" required aria-label="{{ __('بريدك الإلكتروني') }}">
                <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
                <button class="btn" aria-label="{{ __('اشترك') }}">@include('partials.icon', ['name' => 'arrow', 'class' => 'icon-dir'])</button>
            </form>
        </div>
        @endfeature
    </div>
    <div class="container copyright">
        <span>© {{ date('Y') }} {{ setting('site_name', config('app.name')) }} · {{ __('أسسه الدكتور أحمد جاد أبو الوفا') }}</span>
        @feature('faq')<span><a href="{{ route('faq') }}">{{ __('سياسة الخصوصية') }}</a><a href="{{ route('faq') }}">{{ __('شروط الاستخدام') }}</a></span>@endfeature
    </div>
</footer>
@if(setting('contact_whatsapp') && feature('whatsapp_button'))
    <a class="wa-float" href="https://wa.me/{{ setting('contact_whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp">@include('partials.icon', ['name' => 'whatsapp'])</a>
@endif
@if(config('app.static_export'))
<script>
    // Static preview: there is no server to receive forms.
    document.addEventListener('submit', function (e) {
        e.preventDefault();
        alert(@json(__('هذه نسخة عرض ثابتة من الموقع، والنماذج (التسجيل، الدخول، الدفع، البحث) تعمل في النسخة الكاملة من المنصة.')));
    }, true);
</script>
@endif
<script src="{{ asset('js/app.js') }}?v=16"></script>
@stack('scripts')
</body>
</html>
