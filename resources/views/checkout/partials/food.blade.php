{{-- Small line drawings for the demo menu. 40x40, stroke uses currentColor. --}}
<svg width="40" height="40" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($item)
    @case('chai')
        <path d="M9 17h18v7a8 8 0 0 1-8 8h-2a8 8 0 0 1-8-8z" fill="#c9884c" fill-opacity=".25"/>
        <path d="M27 19h2.5a3 3 0 0 1 0 6H27"/>
        <path d="M14 8c-1.2 1.5 1.2 2.5 0 4M18 7c-1.2 1.5 1.2 2.5 0 4M22 8c-1.2 1.5 1.2 2.5 0 4"/>
        <path d="M7 34h22"/>
        @break
    @case('mandazi')
        <path d="M6 30L18 9l14 21z" fill="#e0a548" fill-opacity=".3"/>
        <path d="M13 24.5l2.5-.5M19 20l2 .8M21 26.5l2-1"/>
        <path d="M12 33h22L24 15"/>
        @break
    @case('samosa')
        <path d="M5 29L16 10l12 19z" fill="#b8763d" fill-opacity=".28"/>
        <path d="M9 25l9-1M12 19.5l8 .5"/>
        <path d="M22 31h13L26 16"/>
        <circle cx="31" cy="11" r="3" fill="#e8d84a" fill-opacity=".5"/>
        @break
    @case('coffee')
        <path d="M11 14h16l-2 17a2 2 0 0 1-2 2h-8a2 2 0 0 1-2-2z" fill="#5a3a24" fill-opacity=".22"/>
        <path d="M10 14h18"/>
        <path d="M13 9h12l1 5H12z"/>
        <path d="M17 22a2.5 3.5 0 0 0 4 0"/>
        @break
@endswitch
</svg>
