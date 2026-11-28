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
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
    @stack('head')
</head>
<body>
@if(session('impersonator_id'))
    <div class="impersonating">
        تتصفح المنصة بحساب {{ auth()->user()->name }}
        <form method="post" action="{{ route('admin.stop-impersonating') }}" class="inline">@csrf<button class="btn btn-sm">العودة لحسابي</button></form>
    </div>
@endif
<header class="site-header">
    <div class="container header-inner">
        <a href="{{ route('home') }}" class="logo">{{ setting('site_name', config('app.name')) }}</a>
        <nav class="main-nav">
            <a href="{{ route('courses.index') }}">{{ __('الدورات والبرامج') }}</a>
            <a href="{{ route('packages.index') }}">{{ __('الباقات') }}</a>
            <a href="{{ route('events.index') }}">{{ __('الفعاليات') }}</a>
            <a href="{{ route('blog.index') }}">{{ __('المدونة') }}</a>
            <a href="{{ route('library.index') }}">{{ __('المكتبة') }}</a>
            <a href="{{ route('founder') }}">{{ __('الدكتور أحمد جاد') }}</a>
            <a href="{{ route('about') }}">{{ __('من نحن') }}</a>
            <a href="{{ route('contact') }}">{{ __('اتصل بنا') }}</a>
        </nav>
        <div class="user-nav">
            @auth
                @php($unread = auth()->user()->unreadNotifications()->count())
                <a href="{{ route('student.notifications') }}">🔔 @if($unread)<span class="badge">{{ $unread }}</span>@endif</a>
                <a href="{{ route('student.dashboard') }}">{{ __('حسابي') }}</a>
                @if(auth()->user()->isStaff())<a href="{{ route('admin.dashboard') }}">{{ __('لوحة الإدارة') }}</a>@endif
                <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="link">{{ __('خروج') }}</button></form>
            @else
                <a href="{{ route('login') }}">{{ __('تسجيل الدخول') }}</a>
                <a href="{{ route('register') }}" class="btn btn-sm">{{ __('إنشاء حساب') }}</a>
            @endauth
            @if(count(config('app.enabled_locales')) > 1)
                <span class="lang">
                    @foreach(config('app.enabled_locales') as $code)
                        <a href="?lang={{ $code }}">{{ $locales[$code]['name'] ?? $code }}</a>
                    @endforeach
                </span>
            @endif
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
            <strong>{{ setting('site_name', config('app.name')) }}</strong>
            <p>{{ setting('site_tagline') }}</p>
        </div>
        <div>
            <a href="{{ route('testimonials.index') }}">{{ __('آراء المتدربين') }}</a>
            <a href="{{ route('certificates.verify') }}">{{ __('التحقق من الشهادات') }}</a>
            <a href="{{ route('faq') }}">{{ __('الأسئلة الشائعة') }}</a>
            <a href="{{ route('contact') }}">{{ __('اتصل بنا') }}</a>
        </div>
        <div>
            @if(setting('contact_email'))<div>✉ {{ setting('contact_email') }}</div>@endif
            @if(setting('contact_phone'))<div>☎ <span dir="ltr">{{ setting('contact_phone') }}</span></div>@endif
            @if(setting('contact_whatsapp'))<div><a href="https://wa.me/{{ setting('contact_whatsapp') }}" target="_blank" rel="noopener">WhatsApp</a></div>@endif
        </div>
    </div>
    <div class="container copyright">© {{ date('Y') }} {{ setting('site_name', config('app.name')) }}</div>
</footer>
@if(setting('contact_whatsapp'))
    <a class="wa-float" href="https://wa.me/{{ setting('contact_whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp">💬</a>
@endif
<script src="{{ asset('js/app.js') }}?v=1"></script>
@stack('scripts')
</body>
</html>
