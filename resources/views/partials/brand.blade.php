{{-- Logo lockup: mark + Arabic name + English name. $large for the footer. --}}
<a href="{{ route('home') }}" @class(['brand', 'brand-lg' => $large ?? false]) aria-label="{{ setting('site_name', config('app.name')) }}">
    @include('partials.logo-mark', ['id' => $id ?? 'h'])
    <span class="brand-text">
        <b>{{ setting('site_name', config('app.name')) }}</b>
        <small>International Institute</small>
    </span>
</a>
