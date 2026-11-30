<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'لوحة الإدارة' }} | {{ setting('site_name', config('app.name')) }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Playfair+Display:wght@800&display=swap">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=16">
</head>
<body class="admin">
@php
    $me = auth()->user();
    // One icon per menu destination, keyed by route + first parameter.
    $menuIcons = [
        'courses' => 'book', 'categories' => 'grid', 'enrollments' => 'list', 'certificates' => 'award', 'events' => 'calendar',
        'students' => 'users', 'staff' => 'cap', 'admins' => 'lock', 'roles' => 'shield',
        'admin.orders.index' => 'receipt', 'admin.payments.index' => 'card', 'packages' => 'layers', 'subscriptions' => 'badge-check',
        'coupons' => 'percent', 'affiliates' => 'megaphone', 'commissions' => 'trend',
        'posts' => 'file', 'testimonials' => 'message', 'faqs' => 'question', 'campaigns' => 'send', 'subscribers' => 'mail',
        'admin.tickets.index' => 'headset', 'admin.messages.index' => 'inbox',
        'admin.reports' => 'chart', 'admin.features' => 'toggle', 'admin.settings' => 'settings', 'activity' => 'activity',
    ];
    $currentLabel = null;
    $currentGroup = null;
    $currentUrl = null;
    $alerts = [];
    if ($me->can('orders.manage')) {
        $n = \App\Models\Payment::where('status', 'pending_review')->count();
        if ($n) $alerts[] = ['تحويلات بانتظار المراجعة', $n, route('admin.payments.index'), 'card'];
    }
    if ($me->can('support.manage') && feature('support_tickets')) {
        $n = \App\Models\Ticket::where('status', 'open')->count();
        if ($n) $alerts[] = ['تذاكر دعم مفتوحة', $n, route('admin.tickets.index'), 'headset'];
    }
    $alertTotal = array_sum(array_column($alerts, 1));
@endphp
<a href="#admin-content" class="skip-link">تخطَّ إلى المحتوى</a>
<div class="admin-layout">
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="قائمة الإدارة">
        <a href="{{ route('admin.dashboard') }}" class="side-brand">@include('partials.logo-mark', ['id' => 'a'])<span>لوحة الإدارة<small>{{ setting('site_name', config('app.name')) }}</small></span></a>
        <nav>
            <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')]) @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>@include('partials.icon', ['name' => 'home']) الرئيسية</a>
            @foreach(config('admin.menu') as $group => $items)
                @php($visible = collect($items)->filter(fn ($i) => $me->can($i[2]) && (! isset($i[3]) || feature($i[3]))))
                @if($visible->isNotEmpty())
                    <div class="menu-group">{{ $group }}</div>
                    @foreach($visible as $label => $item)
                        @php([$route, $params] = $item)
                        @php($url = route($route, $params))
                        @php($active = request()->url() === $url || str_starts_with(request()->url(), $url . '/'))
                        @if($active && ! $currentLabel) @php([$currentLabel, $currentGroup, $currentUrl] = [$label, $group, $url]) @endif
                        <a href="{{ $url }}" @class(['active' => $active]) @if($active) aria-current="page" @endif>@include('partials.icon', ['name' => $menuIcons[$params[0] ?? $route] ?? 'list']) {{ $label }}</a>
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="side-foot">
            <a href="{{ route('student.profile') }}">@include('partials.icon', ['name' => 'user']) حسابي (البريد وكلمة المرور)</a>
            @feature('two_factor')<a href="{{ route('security') }}">@include('partials.icon', ['name' => 'shield']) الأمان والتحقق بخطوتين</a>@endfeature
            <a href="{{ route('home') }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'external']) عرض الموقع</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="link">@include('partials.icon', ['name' => 'logout']) تسجيل الخروج</button></form>
        </div>
    </aside>
    <div class="scrim" data-scrim="admin-sidebar"></div>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="icon-btn sidebar-toggle" data-toggle-nav aria-controls="admin-sidebar" aria-expanded="false" aria-label="فتح القائمة">@include('partials.icon', ['name' => 'menu'])</button>
            <nav class="crumbs" aria-label="مسار التنقل">
                <a href="{{ route('admin.dashboard') }}">الإدارة</a>
                @if($currentGroup && ! request()->routeIs('admin.dashboard'))<span aria-hidden="true">/</span> <span>{{ $currentGroup }}</span>@endif
                @if($currentLabel && $currentLabel !== ($title ?? null))<span aria-hidden="true">/</span> <a href="{{ $currentUrl }}">{{ $currentLabel }}</a>@endif
                @if(! request()->routeIs('admin.dashboard'))<span aria-hidden="true">/</span> <b>{{ $title ?? '' }}</b>@endif
            </nav>
            @can('students.manage')
            <form class="search-field" method="get" action="{{ route('admin.resources.index', 'students') }}" role="search">
                @include('partials.icon', ['name' => 'search'])
                <input type="search" name="q" placeholder="ابحث عن متدرب بالاسم أو البريد" aria-label="البحث عن متدرب" value="{{ request()->is('admin/resources/students*') ? request('q') : '' }}">
            </form>
            @endcan
            <details class="menu">
                <summary class="icon-btn" aria-label="التنبيهات">@include('partials.icon', ['name' => 'bell'])@if($alertTotal)<span class="badge">{{ $alertTotal > 99 ? '99+' : $alertTotal }}</span>@endif</summary>
                <div class="menu-pop">
                    <div class="menu-head"><b>التنبيهات</b><small>{{ $alertTotal ? 'عناصر تحتاج إلى إجراء' : 'لا يوجد ما يحتاج إلى إجراء الآن' }}</small></div>
                    @foreach($alerts as [$label, $count, $href, $icon])
                        <a href="{{ $href }}">@include('partials.icon', ['name' => $icon]) {{ $label }} <span class="pill pill-warn item-count">{{ $count }}</span></a>
                    @endforeach
                </div>
            </details>
            <details class="menu">
                <summary aria-label="قائمة الحساب"><span class="avatar">{{ mb_substr($me->name, 0, 1) }}</span></summary>
                <div class="menu-pop">
                    <div class="menu-head"><b>{{ $me->name }}</b><small>{{ $me->role?->label }}</small></div>
                    <a href="{{ route('student.profile') }}">@include('partials.icon', ['name' => 'user']) الملف الشخصي</a>
                    <a href="{{ route('home') }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'external']) عرض الموقع</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="link">@include('partials.icon', ['name' => 'logout']) تسجيل الخروج</button></form>
                </div>
            </details>
        </header>
        <main class="admin-content" id="admin-content">
            <div class="admin-top">
                <div>
                    <h1>{{ $title ?? '' }}</h1>
                    @hasSection('subtitle')<p>@yield('subtitle')</p>@endif
                </div>
                @hasSection('actions')<div class="row">@yield('actions')</div>@endif
            </div>
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('js/app.js') }}?v=16"></script>
@stack('scripts')
</body>
</html>
