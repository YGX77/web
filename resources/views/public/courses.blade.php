@extends('layouts.app', ['title' => 'الدورات والبرامج التدريبية'])
@section('content')
<h1>الدورات والبرامج التدريبية</h1>
@feature('catalog_filters')
<form class="filters">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="بحث...">
    <select name="type"><option value="">كل الأنواع</option>@foreach(\Illuminate\Support\Arr::only(\App\Models\Course::TYPES, app(\App\Support\Features::class)->courseTypes()) as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select>
    @feature('categories')<select name="category"><option value="">كل التصنيفات</option>@foreach($categories as $c)<option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>@endforeach</select>@endfeature
    <select name="price"><option value="">كل الأسعار</option><option value="free" @selected(request('price') === 'free')>مجانية</option><option value="paid" @selected(request('price') === 'paid')>مدفوعة</option></select>
    <select name="sort"><option value="">الترتيب الافتراضي</option><option value="newest" @selected(request('sort') === 'newest')>الأحدث</option><option value="popular" @selected(request('sort') === 'popular')>الأكثر تسجيلاً</option><option value="price_asc" @selected(request('sort') === 'price_asc')>السعر: من الأقل</option><option value="price_desc" @selected(request('sort') === 'price_desc')>السعر: من الأعلى</option></select>
    <button class="btn">تصفية</button>
</form>
@endfeature
<div class="course-grid">
    @forelse($courses as $course) @include('partials.course-card') @empty <p>لا توجد نتائج مطابقة.</p> @endforelse
</div>
{{ $courses->links() }}
@endsection
