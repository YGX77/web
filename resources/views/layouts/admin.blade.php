<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'لوحة الإدارة' }} | {{ setting('site_name', config('app.name')) }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
</head>
<body class="admin">
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a href="{{ route('admin.dashboard') }}" class="logo">لوحة الإدارة</a>
        <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>الرئيسية</a>
        @foreach(config('admin.menu') as $group => $items)
            @php($visible = collect($items)->filter(fn ($i) => auth()->user()->can($i[2])))
            @if($visible->isNotEmpty())
                <div class="menu-group">{{ $group }}</div>
                @foreach($visible as $label => [$route, $params, $perm])
                    @php($url = route($route, $params))
                    <a href="{{ $url }}" @class(['active' => url()->current() === $url])>{{ $label }}</a>
                @endforeach
            @endif
        @endforeach
        <div class="menu-group">—</div>
        <a href="{{ route('home') }}">عرض الموقع</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="link">تسجيل الخروج</button></form>
    </aside>
    <main class="admin-main">
        <div class="admin-top">
            <h1>{{ $title ?? '' }}</h1>
            <div>{{ auth()->user()->name }} — {{ auth()->user()->role?->label }}</div>
        </div>
        @include('partials.flash')
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/app.js') }}?v=1"></script>
@stack('scripts')
</body>
</html>
