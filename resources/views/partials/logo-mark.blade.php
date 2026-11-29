{{-- GAD mark: serif monogram with the gold swoosh (vector redraw of the brand logo for dark backgrounds). --}}
<svg class="brand-mark {{ $class ?? '' }}" viewBox="0 0 136 64" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="GAD">
    <defs>
        <linearGradient id="gad-gold-{{ $id ?? 'm' }}" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0" stop-color="#a8823e"/><stop offset=".55" stop-color="#e3c68a"/><stop offset="1" stop-color="#b8924c"/>
        </linearGradient>
    </defs>
    <text x="68" y="50" text-anchor="middle" font-family="'Playfair Display', 'Times New Roman', Georgia, serif" font-weight="800" font-size="54" letter-spacing="1" fill="{{ $ink ?? '#ffffff' }}">GAD</text>
    <path d="M6 46 C 38 44, 74 36, 130 14 C 96 36, 56 49, 6 46 Z" fill="url(#gad-gold-{{ $id ?? 'm' }})"/>
</svg>
