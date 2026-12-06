<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Checkout') · Kahawa Corner</title>
    <link rel="stylesheet" href="{{ asset('css/checkout.css') }}">
</head>
<body>
<div class="wrap">
    <header class="shop">
        <a href="{{ route('checkout.index') }}" class="shop-name">
            <svg class="shop-mark" width="40" height="40" viewBox="0 0 40 40" aria-hidden="true">
                <rect width="40" height="40" rx="11" fill="#1d1a16"/>
                <path d="M14 11v18M14 21l9-10M17.5 18l6.5 11" stroke="#f4f1ea" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                <circle cx="28.5" cy="12.5" r="2.2" fill="#d99a4e"/>
            </svg>
            <span><span class="brand">Kahawa Corner</span><small>Moi Avenue, Nairobi · open 6am–8pm</small></span>
        </a>
        @if ($simulate)
            <span class="badge" title="MPESA_SIMULATE=true — no requests are sent to Safaricom">Demo mode</span>
        @endif
    </header>

    @yield('content')

    <p class="foot">A demo shop for <a href="https://github.com/Sumukwo12/laravel-mpesa-payments-api">laravel-mpesa-payments-api</a>, built by Lawrence Kimasar</p>
</div>
@stack('scripts')
</body>
</html>
