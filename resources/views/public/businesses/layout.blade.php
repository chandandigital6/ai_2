<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title', $business->name . ' | Growya')</title>
    <meta name="description" content="@yield('meta_description', \Illuminate\Support\Str::limit(strip_tags($business->description ?: $business->name), 155))">
    <meta name="robots" content="index,follow">@include('public.partials.assets')
</head>

<body class="g-public">
    @php
        $logoUrl = $business->logo
            ? (\Illuminate\Support\Str::startsWith($business->logo, ['http://', 'https://'])
                ? $business->logo
                : asset('storage/' . ltrim($business->logo, '/')))
            : null;
        $phone = preg_replace('/[^0-9+]/', '', (string) $business->phone);
        $whatsapp = preg_replace('/\D/', '', $business->whatsapp ?: '');
        if (strlen($whatsapp) === 10) {
            $whatsapp = '91' . $whatsapp;
        }
        $menu = [
            'Home' => route('public.business.home', $business->slug),
            'Products' => route('public.business.products', $business->slug),
            'Services' => route('public.business.services', $business->slug),
            'Gallery' => route('public.business.gallery', $business->slug),
            'Offers' => route('public.business.offers', $business->slug),
            'Reviews' => route('public.business.reviews.index', $business->slug),
            'Contact' => route('public.business.contact', $business->slug),
        ];
    @endphp
    <a href="#main-content" class="g-skip">Skip to content</a>
    <div class="g-showroom-bar">
        <div class="g-container"><a href="{{ route('home') }}">Growya<x-growya.icon name="arrow-up-right"
                    style="width:12px;height:12px" /></a><a href="{{ route('public.marketplace.index') }}">Explore
                marketplace<x-growya.icon name="arrow-right" style="width:12px;height:12px" /></a></div>
    </div>
    <header class="g-site-header g-showroom-header">
        <div class="g-container g-site-header-inner"><a class="g-showroom-brand"
                href="{{ route('public.business.home', $business->slug) }}">
                @if ($logoUrl)
                <img class="g-showroom-logo" src="{{ $logoUrl }}" alt="{{ $business->name }} logo">@else<span
                        class="g-avatar"
                        style="width:43px;height:43px">{{ mb_strtoupper(mb_substr($business->name, 0, 2)) }}</span>
                @endif
                <div>
                    <p class="g-showroom-name">{{ $business->name }}</p><span
                        class="g-badge g-tone-green"><x-growya.icon name="shield"
                            style="width:10px;height:10px" />Approved on Growya</span>
                </div>
            </a>
            <nav class="g-showroom-nav" aria-label="Showroom navigation">
                @foreach ($menu as $label => $url)
                    <a href="{{ $url }}"
                        @if (url()->current() === $url) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </header>
    <main id="main-content" class="min-h-[65vh]"><x-growya.banners placement="showroom"
            :city="$business->city_id" />@yield('content')</main>
    <footer class="g-site-footer g-showroom-footer">
        <div class="g-container">
            <div class="g-site-footer-grid">
                <div>
                    <h3>{{ $business->name }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($business->description ?? ''), 180) }}</p><a
                        href="{{ route('home') }}" class="g-link" style="color:#afd0b6">Discovered on
                        Growya<x-growya.icon name="arrow-up-right" /></a>
                </div>
                <div>
                    <h3>Explore the showroom</h3>
                    <nav aria-label="Showroom footer">
                        @foreach ($menu as $label => $url)
                            <a href="{{ $url }}">{{ $label }}</a>
                        @endforeach
                    </nav>
                </div>
                <div>
                    <h3>Let’s connect</h3>
                    @if ($business->address)
                        <p>{{ $business->address }}</p>
                    @endif
                    <nav aria-label="Business contact">
                        @if ($phone)
                            <a href="tel:{{ $phone }}">{{ $business->phone }}</a>
                            @endif @if ($business->email)
                                <a href="mailto:{{ $business->email }}">{{ $business->email }}</a>
                            @endif
                    </nav>
                    @if ($whatsapp)
                        <a class="g-btn g-btn-glass g-btn-small" style="margin-top:16px"
                            href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">Message
                            on WhatsApp<x-growya.icon name="arrow-up-right" /></a>
                    @endif
                </div>
            </div>
            <div class="g-site-footer-bottom"><span>© {{ date('Y') }} {{ $business->name }}</span><span>Powered by
                    Growya · Built for local growth</span></div>
        </div>
    </footer>
    <x-growya-web-push />
</body>

</html>
