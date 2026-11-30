@extends('layouts.app', ['title' => 'الدورات والبرامج التدريبية'])
@section('content')
@php
    $types = \Illuminate\Support\Arr::only(\App\Models\Course::TYPES, app(\App\Support\Features::class)->courseTypes());
    $sorts = ['' => 'الترتيب الافتراضي', 'newest' => 'الأحدث', 'popular' => 'الأكثر تسجيلاً', 'price_asc' => 'السعر: من الأقل', 'price_desc' => 'السعر: من الأعلى'];
    $prices = ['free' => 'مجانية', 'paid' => 'مدفوعة'];
    $active = array_filter([
        'q' => request('q') ? '«'.request('q').'»' : null,
        'type' => $types[request('type')] ?? null,
        'category' => optional($categories->firstWhere('slug', request('category')))->name,
        'price' => $prices[request('price')] ?? null,
    ]);
@endphp
<header class="page-head">
    <nav class="crumbs" aria-label="{{ __('مسار التنقل') }}"><a href="{{ route('home') }}">{{ __('الرئيسية') }}</a><span aria-hidden="true">/</span><span>{{ __('الدورات') }}</span></nav>
    <h1>{{ __('الدورات والبرامج التدريبية') }}</h1>
    <p>{{ __('دورات مسجلة ومباشرة وبرامج متكاملة. ابحث وصفِّ النتائج حسب المجال ونوع البرنامج والسعر.') }}</p>
</header>

<div class="catalog">
    @feature('catalog_filters')
    <aside class="filter-panel" id="filters" aria-label="{{ __('تصفية النتائج') }}">
        <form method="get" data-autosubmit>
            <h2>{{ __('تصفية النتائج') }}</h2>
            <div class="filter-group">
                <label for="cq" class="sr-only">{{ __('بحث') }}</label>
                <div class="search-field">@include('partials.icon', ['name' => 'search'])<input id="cq" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث في الدورات...') }}"></div>
            </div>
            @if(count($types) > 1)
            <div class="filter-group">
                <b>{{ __('نوع البرنامج') }}</b>
                <label class="choice"><input type="radio" name="type" value="" @checked(! request('type'))> {{ __('الكل') }}</label>
                @foreach($types as $k => $v)<label class="choice"><input type="radio" name="type" value="{{ $k }}" @checked(request('type') === $k)> {{ $v }}</label>@endforeach
            </div>
            @endif
            @feature('categories')
            @if($categories->isNotEmpty())
            <div class="filter-group">
                <b>{{ __('المجال') }}</b>
                <label class="choice"><input type="radio" name="category" value="" @checked(! request('category'))> {{ __('كل المجالات') }}</label>
                @foreach($categories as $c)<label class="choice"><input type="radio" name="category" value="{{ $c->slug }}" @checked(request('category') === $c->slug)> {{ $c->name }}</label>@endforeach
            </div>
            @endif
            @endfeature
            <div class="filter-group">
                <b>{{ __('السعر') }}</b>
                <label class="choice"><input type="radio" name="price" value="" @checked(! request('price'))> {{ __('كل الأسعار') }}</label>
                @foreach($prices as $k => $v)<label class="choice"><input type="radio" name="price" value="{{ $k }}" @checked(request('price') === $k)> {{ __($v) }}</label>@endforeach
            </div>
            @if(request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
            <div class="row" style="margin-top:6px">
                <button class="btn btn-navy btn-block">{{ __('تطبيق') }}</button>
                @if($active)<a href="{{ route('courses.index') }}" class="btn btn-outline btn-block">{{ __('مسح الكل') }}</a>@endif
            </div>
        </form>
    </aside>
    @endfeature

    <div>
        <div class="catalog-bar">
            <div class="row">
                @feature('catalog_filters')<button type="button" class="btn btn-outline btn-sm filter-toggle" aria-controls="filters" aria-expanded="false" data-toggle-nav>@include('partials.icon', ['name' => 'filter']) {{ __('تصفية') }}@if($active) ({{ count($active) }})@endif</button>@endfeature
                <span class="count"><b>{{ number_format($courses->total()) }}</b> {{ __('نتيجة') }}</span>
            </div>
            @feature('catalog_filters')
            <form method="get" data-autosubmit>
                @foreach(request()->only(['q', 'type', 'category', 'price']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <label for="sort" class="sr-only">{{ __('ترتيب حسب') }}</label>
                <select id="sort" name="sort">@foreach($sorts as $k => $v)<option value="{{ $k }}" @selected((string) request('sort') === $k)>{{ __($v) }}</option>@endforeach</select>
                <noscript><button class="btn btn-sm">{{ __('ترتيب') }}</button></noscript>
            </form>
            @endfeature
        </div>

        @if($active)
            <div class="active-filters">
                @foreach($active as $key => $label)
                    <span class="chip">{{ $label }}<a href="{{ request()->fullUrlWithoutQuery([$key, 'page']) }}" aria-label="{{ __('إزالة') }} {{ $label }}">&times;</a></span>
                @endforeach
            </div>
        @endif

        @if($courses->isEmpty())
            <div class="box empty-state">
                @include('partials.icon', ['name' => 'search'])
                <h3>{{ __('لا توجد نتائج مطابقة') }}</h3>
                <p>{{ __('جرّب كلمات بحث أخرى أو أزل بعض عوامل التصفية.') }}</p>
                <a href="{{ route('courses.index') }}" class="btn btn-outline">{{ __('عرض كل الدورات') }}</a>
            </div>
        @else
            <div class="course-grid">@foreach($courses as $course) @include('partials.course-card') @endforeach</div>
        @endif
        {{ $courses->links() }}
    </div>
</div>
@endsection
