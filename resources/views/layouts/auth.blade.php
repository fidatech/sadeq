<!DOCTYPE html>
{{-- The sign-in screen of the fida-sarafi template. --}}
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" data-bs-theme="light" data-primary="blue" data-icons="{{ asset_v('fida/icons.svg') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2160d8">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('ui.login') }} | {{ $setting->company_name ?? config('app.name') }}</title>
    @if (! empty($setting?->logo))
        <link rel="icon" href="{{ asset('images/' . $setting->logo) }}">
    @endif
    <link rel="stylesheet" href="{{ asset_v($isRtl ? 'fida/css/app.rtl.css' : 'fida/css/app.css') }}">
    @include('layouts.admin.font')
</head>
<body class="auth-body">
<div class="auth-shell">
    <aside class="auth-hero">
        <span class="brand-link"><x-brand-logo :size="36" inverse /><span class="brand-text">{{ $setting->company_name ?? config('app.name') }}</span></span>
        <div>
            <span class="ah-kicker"><x-icon name="right-to-bracket" /> {{ __('ui.welcome_back') }}</span>
            <h1>{{ $setting->company_name ?? config('app.name') }}</h1>
            @if (! empty($setting?->address))<p>{{ $setting->address }}</p>@endif
        </div>
        <div></div>
    </aside>
    <main class="auth-main">
        <div class="auth-mobile-hero">
            @if (! empty($setting?->logo))
                <img src="{{ asset('images/' . $setting->logo) }}" alt="{{ $setting->company_name }}" style="max-height:64px;max-width:220px">
            @else
                <span class="amh-logo"><x-brand-logo :size="44" /></span>
            @endif
            <strong>{{ $setting->company_name ?? config('app.name') }}</strong>
        </div>
        @yield('content')
        <footer class="mt-4 small text-muted">© {{ date('Y') }} {{ $setting->company_name ?? config('app.name') }} · <a href="https://fida.af" target="_blank" rel="noopener">Fida Technologies</a></footer>
    </main>
</div>
<script src="{{ asset_v('fida/js/app.js') }}" defer></script>
</body>
</html>
