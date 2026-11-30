@if ($paginator->hasPages())
    <nav class="pagination" aria-label="{{ __('التنقل بين الصفحات') }}">
        @if ($paginator->onFirstPage())<span class="disabled" aria-disabled="true">{{ __('السابق') }}</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('السابق') }}</a>@endif
        @foreach ($elements as $element)
            @if (is_string($element))<span class="disabled">{{ $element }}</span>@endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())<span class="current" aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('التالي') }}</a>@else<span class="disabled" aria-disabled="true">{{ __('التالي') }}</span>@endif
    </nav>
@endif
