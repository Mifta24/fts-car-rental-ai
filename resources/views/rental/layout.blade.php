{{-- The stage shell: one fixed screen with a dark studio backdrop, a slim top bar, the scene itself (agent line + content) and the always-on "ask the agent" dock. Nothing here scrolls. --}}
@php
    $pageTitle = trim($__env->yieldContent('title')) ?: null;
    $pageDescription = trim($__env->yieldContent('description')) ?: null;
    $navScene = ['showroom' => 'home', 'vehicles' => 'fleet', 'vehicle' => 'fleet', 'services' => 'services', 'service' => 'services', 'info' => 'info', 'reservation' => 'reservation', 'staff' => 'contact'][$scene] ?? 'home';
    $navItems = [
        'home' => [$site['nav_home'], route('rental.show', ['rentalSlug' => $rental->slug, 'lang' => $locale]), 'home'],
        'fleet' => [$site['nav_fleet'], route('rental.vehicles', ['rentalSlug' => $rental->slug, 'lang' => $locale]), 'vehicles'],
        'services' => [$site['nav_services'], route('rental.services', ['rentalSlug' => $rental->slug, 'lang' => $locale]), 'services'],
        'info' => [$site['nav_info'], route('rental.info', ['rentalSlug' => $rental->slug, 'lang' => $locale]), 'info'],
        'reservation' => [$site['nav_reservation'], route('rental.reservation', ['rentalSlug' => $rental->slug, 'lang' => $locale]), 'reservation'],
        'contact' => [$site['nav_contact'], route('rental.staff', ['rentalSlug' => $rental->slug, 'lang' => $locale]), 'staff'],
    ];
    $heroImage = file_exists(public_path('images/hero-car.webp')) ? asset('images/hero-car.webp') : null;
    $sceneBackdrop = ['showroom' => 'showroom', 'vehicles' => 'fleet', 'vehicle' => 'fleet', 'services' => 'services', 'service' => 'services', 'info' => 'info', 'reservation' => 'reservation', 'staff' => 'staff'][$scene] ?? null;
    $bodyStyle = collect([
        $heroImage ? "--hero-image: url('{$heroImage}')" : null,
        $sceneBackdrop ? "--scene-image: url('".asset("images/scenes/{$sceneBackdrop}.webp")."')" : null,
    ])->filter()->implode('; ');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale === 'zh' ? 'zh-TW' : str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $pageDescription ?? $rental->translatedDescription($locale) }}">
    <title>{{ $pageTitle ?? $rental->name.' · '.$labels['chat_heading'] }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="stage" data-showroom data-scene="{{ $scene }}" data-ai-character=".hero-figure, .agent-figure" @if($bodyStyle) style="{{ $bodyStyle }}" @endif>
    <a href="#content" class="skip-link">{{ $site['skip'] }}</a>
    <div class="stage-bg" aria-hidden="true"></div>

    <header class="stage-top">
        <a href="{{ $navItems['home'][1] }}" class="brand" data-menu-key="home">
            <span class="rental-monogram" aria-hidden="true">{{ mb_substr($rental->name, 0, 1) }}</span>
            <span class="brand-text"><strong>{{ $rental->name }}</strong><small>{{ $rental->city }}</small></span>
        </a>

        <nav class="stage-nav" aria-label="{{ $site['nav_label'] }}">
            @foreach ($navItems as $key => [$label, $href, $icon])
                <a href="{{ $href }}" class="stage-nav-link" data-nav="{{ $key }}" data-menu-key="{{ $navItems[$key][2] }}" @if($key === $navScene) aria-current="page" @endif>
                    <x-menu-icon :name="$icon" width="18" height="18" /><span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <div class="stage-tools">
            <x-sound-toggle :on="$showroom['sound_on']" :off="$showroom['sound_off']" />
            <button type="button" class="nav-mic" data-nav-mic hidden aria-pressed="false"
                data-label="{{ $showroom['nav_mic'] }}" data-label-on="{{ $showroom['nav_mic_on'] }}"
                data-opening="{{ $showroom['nav_opening'] }}" data-here="{{ $showroom['nav_here'] }}" data-hint="{{ $showroom['nav_hint'] }}"
                aria-label="{{ $showroom['nav_mic'] }}" title="{{ $showroom['nav_mic'] }}">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
            </button>
            <nav aria-label="Language" class="lang-switch">
                @foreach ($supportedLocales as $code)
                    <a href="?lang={{ $code }}" lang="{{ $code }}" aria-label="{{ ['id' => 'Bahasa Indonesia', 'en' => 'English', 'ja' => '日本語', 'th' => 'ภาษาไทย', 'zh' => '繁體中文'][$code] }}" @if($code === $locale) aria-current="true" @endif>{{ $code }}</a>
                @endforeach
            </nav>
            <a href="{{ $navItems['contact'][1] }}" class="btn btn-primary btn-sm stage-cta">{{ $navItems['contact'][0] }}</a>
        </div>
    </header>

    <main id="content" class="stage-main">
        <div class="scene scene-{{ $scene }}">
            @yield('content')
        </div>
    </main>

    <form class="ask-dock" data-ask-form autocomplete="off">
        <div class="ask-dock-inner">
            <input type="text" class="ask-dock-input" data-ask-input maxlength="4000" aria-label="{{ $labels['chat_placeholder'] }}" placeholder="{{ $labels['chat_placeholder'] }}">
            <button type="submit" class="ask-dock-send" data-ask-send>{{ $labels['chat_send'] }}</button>
        </div>
    </form>

    <div data-chat-widget>
        @include('rental.chat')
    </div>
    <noscript><p class="noscript-note">{{ $site['noscript'] }} {{ $rental->phone }}</p></noscript>
</body>
</html>
