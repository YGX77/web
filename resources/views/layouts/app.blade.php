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
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Playfair+Display:wght@700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=3">
    <meta name="theme-color" content="#06132b">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @stack('head')
</head>
<body>
@if(session('impersonator_id'))
    <div class="impersonating">
        تتصفح المنصة بحساب {{ auth()->user()->name }}
        <form method="post" action="{{ route('admin.stop-impersonating') }}" class="inline">@csrf<button class="btn btn-sm">العودة لحسابي</button></form>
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
        <nav class="main-nav" id="main-nav">
            @foreach([
                'home' => ['الرئيسية', 'home', null],
                'courses.index' => ['الدورات', 'courses.*', null],
                'packages.index' => ['الباقات', 'packages.*', feature('packages') || feature('subscriptions') ? null : 'packages'],
                'events.index' => ['الفعاليات', 'events.*', 'events'],
                'founder' => ['الدكتور أحمد جاد', 'founder', 'founder'],
                'about' => ['من نحن', 'about', 'about'],
                'blog.index' => ['المدونة', 'blog.*', 'blog'],
            ] as $route => [$label, $pattern, $flag])
                @continue($flag && ! feature($flag))
                <a href="{{ route($route) }}" @class(['active' => request()->routeIs($pattern)])>{{ __($label) }}</a>
            @endforeach
            @guest<a href="{{ route('login') }}" class="show-sm">{{ __('تسجيل الدخول') }}</a>@endguest
        </nav>
        <div class="user-nav">
            <a href="{{ route('courses.index') }}" class="icon-btn hide-sm" aria-label="{{ __('بحث') }}">@include('partials.icon', ['name' => 'search'])</a>
            @auth
                @php($unread = feature('notify_database') ? auth()->user()->unreadNotifications()->count() : 0)
                @feature('notify_database')<a href="{{ route('student.notifications') }}" class="icon-btn" aria-label="{{ __('الإشعارات') }}">@include('partials.icon', ['name' => 'bell'])@if($unread)<span class="badge">{{ $unread }}</span>@endif</a>@endfeature
                @if(auth()->user()->isStaff())<a href="{{ route('admin.dashboard') }}" class="hide-sm">{{ __('لوحة الإدارة') }}</a>@endif
                <a href="{{ route('student.dashboard') }}" class="btn btn-sm">{{ __('حسابي') }}</a>
            @else
                <a href="{{ route('login') }}" class="hide-sm">{{ __('تسجيل الدخول') }}</a>
                @feature('registration')<a href="{{ route('register') }}" class="btn btn-sm">{{ __('ابدأ الآن') }}</a>@else<a href="{{ route('login') }}" class="btn btn-sm show-sm-inline">{{ __('دخول') }}</a>@endfeature
            @endauth
            @if(count(config('app.enabled_locales')) > 1 && feature('language_switch'))
                <span class="lang hide-sm">
                    @foreach(config('app.enabled_locales') as $code)<a href="?lang={{ $code }}">{{ $locales[$code]['name'] ?? $code }}</a> @endforeach
                </span>
            @endif
            <button class="nav-toggle" type="button" aria-label="{{ __('القائمة') }}" aria-controls="main-nav" data-toggle-nav>@include('partials.icon', ['name' => 'menu'])</button>
        </div>
    </div>
</header>

<main class="container page">
    @include('partials.flash')
    @hasSection('student')
        <div class="student-layout">
            <aside class="student-nav">
                <a href="{{ route('student.dashboard') }}" @class(['active' => request()->routeIs('student.dashboard')])>{{ __('لوحة التحكم') }}</a>
                <a href="{{ route('student.courses') }}" @class(['active' => request()->routeIs('student.courses')])>{{ __('دوراتي وقاعة التعلم') }}</a>
                @feature('live_sessions')<a href="{{ route('student.schedule') }}" @class(['active' => request()->routeIs('student.schedule')])>{{ __('المواعيد والتسجيلات') }}</a>@endfeature
                @feature('favorites')<a href="{{ route('student.favorites') }}" @class(['active' => request()->routeIs('student.favorites')])>{{ __('الدروس المفضلة') }}</a>@endfeature
                @feature('certificates')<a href="{{ route('student.certificates') }}" @class(['active' => request()->routeIs('student.certificates')])>{{ __('شهاداتي') }}</a>@endfeature
                <a href="{{ route('student.orders') }}" @class(['active' => request()->routeIs('student.orders*')])>{{ __('تسجيلاتي ومدفوعاتي') }}</a>
                @feature('notify_database')<a href="{{ route('student.notifications') }}" @class(['active' => request()->routeIs('student.notifications')])>{{ __('الإشعارات') }}</a>@endfeature
                @feature('support_tickets')<a href="{{ route('student.support') }}" @class(['active' => request()->routeIs('student.support*')])>{{ __('الدعم الفني والإداري') }}</a>@endfeature
                @feature('affiliates')<a href="{{ route('student.affiliate') }}" @class(['active' => request()->routeIs('student.affiliate')])>{{ __('التسويق بالعمولة') }}</a>@endfeature
                <a href="{{ route('student.profile') }}" @class(['active' => request()->routeIs('student.profile')])>{{ __('الملف الشخصي') }}</a>
                @feature('two_factor')<a href="{{ route('security') }}" @class(['active' => request()->routeIs('security')])>{{ __('الأمان والتحقق بخطوتين') }}</a>@endfeature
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
            <p>{{ __('احصل على أحدث الدورات والفعاليات والعروض.') }}</p>
            <form method="post" action="{{ route('newsletter.subscribe') }}" class="newsletter">
                @csrf
                <input type="email" name="email" placeholder="{{ __('بريدك الإلكتروني') }}" required aria-label="{{ __('بريدك الإلكتروني') }}">
                <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
                <button class="btn" aria-label="{{ __('اشترك') }}">@include('partials.icon', ['name' => 'arrow'])</button>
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
<script src="{{ asset('js/app.js') }}?v=2"></script>
@stack('scripts')
</body>
</html>
