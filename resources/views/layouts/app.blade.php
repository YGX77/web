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
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=2">
    <meta name="theme-color" content="#0c0a13">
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
        <a href="{{ route('home') }}" class="logo">@include('partials.icon', ['name' => 'logo', 'class' => 'logo-mark']) {{ setting('site_name', config('app.name')) }}</a>
        <nav class="main-nav" id="main-nav">
            @foreach([
                'home' => ['الرئيسية', 'home'],
                'courses.index' => ['الدورات', 'courses.*'],
                'packages.index' => ['الباقات', 'packages.*'],
                'events.index' => ['الفعاليات', 'events.*'],
                'founder' => ['الدكتور أحمد جاد', 'founder'],
                'about' => ['من نحن', 'about'],
                'blog.index' => ['المدونة', 'blog.*'],
            ] as $route => [$label, $pattern])
                <a href="{{ route($route) }}" @class(['active' => request()->routeIs($pattern)])>{{ __($label) }}</a>
            @endforeach
            @guest<a href="{{ route('login') }}" class="show-sm">{{ __('تسجيل الدخول') }}</a>@endguest
        </nav>
        <div class="user-nav">
            <a href="{{ route('courses.index') }}" class="icon-btn hide-sm" aria-label="{{ __('بحث') }}">@include('partials.icon', ['name' => 'search'])</a>
            @auth
                @php($unread = auth()->user()->unreadNotifications()->count())
                <a href="{{ route('student.notifications') }}" class="icon-btn" aria-label="{{ __('الإشعارات') }}">@include('partials.icon', ['name' => 'bell'])@if($unread)<span class="badge">{{ $unread }}</span>@endif</a>
                @if(auth()->user()->isStaff())<a href="{{ route('admin.dashboard') }}" class="hide-sm">{{ __('لوحة الإدارة') }}</a>@endif
                <a href="{{ route('student.dashboard') }}" class="btn btn-sm">{{ __('حسابي') }}</a>
            @else
                <a href="{{ route('login') }}" class="hide-sm">{{ __('تسجيل الدخول') }}</a>
                <a href="{{ route('register') }}" class="btn btn-sm">{{ __('ابدأ الآن') }}</a>
            @endauth
            @if(count(config('app.enabled_locales')) > 1)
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
                <a href="{{ route('student.schedule') }}" @class(['active' => request()->routeIs('student.schedule')])>{{ __('المواعيد والتسجيلات') }}</a>
                <a href="{{ route('student.favorites') }}" @class(['active' => request()->routeIs('student.favorites')])>{{ __('الدروس المفضلة') }}</a>
                <a href="{{ route('student.certificates') }}" @class(['active' => request()->routeIs('student.certificates')])>{{ __('شهاداتي') }}</a>
                <a href="{{ route('student.orders') }}" @class(['active' => request()->routeIs('student.orders*')])>{{ __('تسجيلاتي ومدفوعاتي') }}</a>
                <a href="{{ route('student.notifications') }}" @class(['active' => request()->routeIs('student.notifications')])>{{ __('الإشعارات') }}</a>
                <a href="{{ route('student.support') }}" @class(['active' => request()->routeIs('student.support*')])>{{ __('الدعم الفني والإداري') }}</a>
                <a href="{{ route('student.affiliate') }}" @class(['active' => request()->routeIs('student.affiliate')])>{{ __('التسويق بالعمولة') }}</a>
                <a href="{{ route('student.profile') }}" @class(['active' => request()->routeIs('student.profile')])>{{ __('الملف الشخصي') }}</a>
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
            <a href="{{ route('home') }}" class="logo">@include('partials.icon', ['name' => 'logo', 'class' => 'logo-mark']) {{ setting('site_name', config('app.name')) }}</a>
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
            <a href="{{ route('packages.index') }}">{{ __('الباقات والاشتراكات') }}</a>
            <a href="{{ route('events.index') }}">{{ __('الفعاليات والمحاضرات') }}</a>
            <a href="{{ route('library.index') }}">{{ __('المكتبة التعليمية') }}</a>
        </div>
        <div>
            <h4>{{ __('المعهد') }}</h4>
            <a href="{{ route('about') }}">{{ __('من نحن') }}</a>
            <a href="{{ route('founder') }}">{{ __('الدكتور أحمد جاد') }}</a>
            <a href="{{ route('blog.index') }}">{{ __('المدونة') }}</a>
            <a href="{{ route('testimonials.index') }}">{{ __('آراء المتدربين') }}</a>
        </div>
        <div>
            <h4>{{ __('الدعم') }}</h4>
            <a href="{{ route('faq') }}">{{ __('الأسئلة الشائعة') }}</a>
            <a href="{{ route('contact') }}">{{ __('اتصل بنا') }}</a>
            <a href="{{ route('certificates.verify') }}">{{ __('التحقق من الشهادات') }}</a>
            @auth<a href="{{ route('student.support') }}">{{ __('الدعم الفني') }}</a>@endauth
        </div>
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
    </div>
    <div class="container copyright">
        <span>© {{ date('Y') }} {{ setting('site_name', config('app.name')) }}. {{ __('جميع الحقوق محفوظة.') }}</span>
        <span><a href="{{ route('faq') }}">{{ __('سياسة الخصوصية') }}</a><a href="{{ route('faq') }}">{{ __('شروط الاستخدام') }}</a></span>
    </div>
</footer>
@if(setting('contact_whatsapp'))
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
