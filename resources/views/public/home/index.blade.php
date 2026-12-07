<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Growya — Good finds. Great local businesses.</title>
    <meta name="description"
        content="Discover verified local businesses, explore products and services, and connect directly on Growya.">
    @include('public.partials.assets')
</head>

<body class="g-public">
    @php
        $heroBusiness = $featuredBusinesses->first(fn($b) => filled($b->cover)) ?? $featuredBusinesses->first();
        $heroPath = $heroBusiness?->cover ?: $heroBusiness?->logo;
        $heroPhoto = $heroPath
            ? (\Illuminate\Support\Str::startsWith($heroPath, ['http://', 'https://'])
                ? $heroPath
                : asset('storage/' . ltrim($heroPath, '/')))
            : null;
    @endphp
    @include('public.partials.site-header')<main id="main-content"><x-growya.banners placement="home" :city="null" />
        <section class="g-home-hero">
            <div class="g-container g-home-hero-inner">
                <div><span class="g-eyebrow"><x-growya.icon name="sparkles" />A WORLD OF LOCAL DISCOVERIES</span>
                    <h1>Good finds.<br>Great local<br><em>businesses.</em></h1>
                    <p class="g-home-hero-description">The shop you’ll keep coming back to. The product you’ll tell a
                        friend about. Discover a little more of your neighbourhood.</p>
                    <form action="{{ route('public.search.index') }}" method="GET" class="g-search-box"><x-growya.icon
                            name="search" /><input type="hidden" name="type" value="businesses"><label
                            class="sr-only" for="home-search">Search businesses</label><input id="home-search"
                            type="search" name="q" maxlength="120"
                            placeholder="What would you like to discover?"><button class="g-btn g-btn-primary">Explore
                            <x-growya.icon name="arrow-right" /></button></form>
                    @if ($categories->isNotEmpty())
                        <div class="g-popular"><span>Popular searches</span>
                            @foreach ($categories->take(3) as $category)
                                <a
                                    href="{{ route('public.marketplace.index', ['category' => $category->slug]) }}">{{ $category->name }}</a>
                            @endforeach
                        </div>
                    @endif
                    <div class="g-home-stats">
                        <div><strong>{{ number_format($stats['businesses']) }}</strong><span>Verified businesses</span>
                        </div>
                        <div><strong>{{ number_format($stats['products']) }}</strong><span>Products to explore</span>
                        </div>
                        <div><strong>{{ number_format($stats['services']) }}</strong><span>Local services</span></div>
                    </div>
                </div>
                <div class="g-showcase">
                    <div class="g-showcase-card">
                        <div class="g-showcase-cover">
                            @if ($heroPhoto)
                                <img src="{{ $heroPhoto }}" alt="{{ $heroBusiness->name }}"
                                fetchpriority="high">@else<div
                                    class="absolute inset-0 grid place-items-center text-[160px] font-medium text-[#8aa769]"
                                    aria-hidden="true">g.</div>
                            @endif
                            <div class="g-showcase-cover-caption">
                                <small>{{ $heroBusiness?->category?->name ?? 'YOUR NEXT LOCAL FAVOURITE' }}</small>
                                <h2>{{ $heroBusiness?->name ?? 'Every business has a story.' }}</h2>
                            </div>
                        </div>
                        <div class="g-showcase-info">
                            <div>
                                <strong>{{ $heroBusiness ? 'Step inside their digital showroom' : 'Discover what’s around the corner' }}</strong><span>Real
                                    businesses. Direct connections.</span></div><a class="g-icon-button"
                                aria-label="Explore showroom"
                                href="{{ $heroBusiness ? route('public.business.home', $heroBusiness->slug) : route('public.marketplace.index') }}"><x-growya.icon
                                    name="arrow-up-right" /></a>
                        </div>
                    </div>
                    <div class="mt-5 flex items-center justify-between px-2 text-[10px] text-[#8a9b77]"><span>LOCAL
                            ROOTS. NEW POSSIBILITIES.</span><span>Curated by your neighbourhood ↗</span></div>
                </div>
            </div>
        </section>
        <div class="g-container">
            <div class="g-feature-grid">
                @foreach ([['shield', 'Verified businesses', 'Businesses reviewed before going live.'], ['chat', 'A direct connection', 'Talk to the people behind the business.'], ['store', 'Their own little corner', 'Products, services and stories in one place.']] as [$icon, $title, $text])
                    <div class="g-feature"><span class="g-icon-box"><x-growya.icon :name="$icon" /></span>
                        <div>
                            <h3>{{ $title }}</h3>
                            <p>{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <section class="g-section g-section-white" id="categories">
            <div class="g-container">
                <div class="g-section-heading">
                    <div>
                        <p class="g-kicker">FOLLOW YOUR CURIOSITY</p>
                        <h2>A little of everything local.</h2>
                    </div><a class="g-link" href="{{ route('public.marketplace.index') }}">Browse all <x-growya.icon
                            name="arrow-right" /></a>
                </div>
                <div class="g-category-grid">
                    @forelse($categories as $category)
                        <a class="g-category"
                            href="{{ route('public.marketplace.index', ['category' => $category->slug]) }}"><span
                                class="g-icon-box"><x-growya.icon
                                    :name="['store', 'bag', 'sparkles', 'box', 'grid', 'heart'][$loop->index % 6]" /></span><strong>{{ $category->name }}</strong><small>Find your
                            favourite ↗</small></a>@empty<div class="col-span-full"><x-growya.empty
                                title="More discoveries are coming"
                                description="Categories appear as verified businesses join." /></div>
                    @endforelse
                </div>
            </div>
        </section>
        <section class="g-section" id="businesses">
            <div class="g-container">
                <div class="g-section-heading">
                    <div>
                        <p class="g-kicker">THE NEIGHBOURHOOD EDIT</p>
                        <h2>Businesses worth knowing.</h2>
                        <p>Meet local favourites. Sponsored listings appear first.</p>
                    </div><a class="g-link" href="{{ route('public.marketplace.index') }}">Explore marketplace
                        <x-growya.icon name="arrow-right" /></a>
                </div>
                <div class="g-business-grid">
                    @forelse($featuredBusinesses as $business)
                        @include('public.partials.business-card', ['business' => $business])@empty
                        <div class="col-span-full"><x-growya.empty title="Your local marketplace is growing"
                                description="Verified business showrooms will appear here." /></div>
                    @endforelse
                </div>
            </div>
        </section>
        <section class="g-section g-section-white" id="products">
            <div class="g-container">
                <div class="g-section-heading">
                    <div>
                        <p class="g-kicker">LITTLE FINDS. BIG POSSIBILITIES.</p>
                        <h2>Something you’ll love.</h2>
                    </div><a class="g-link" href="{{ route('public.search.index', ['type' => 'products']) }}">All products
                        <x-growya.icon name="arrow-right" /></a>
                </div>
                <div class="g-product-grid">
                    @forelse($featuredProducts as $product)
                        @include('public.businesses.partials.product-card', [
                            'product' => $product,
                            'business' => $product->business,
                        ])@empty
                        <div class="col-span-full"><x-growya.empty title="Great finds are on their way"
                                description="Featured products will appear as businesses add their collections." />
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
        <section class="g-section" id="services">
            <div class="g-container">
                <div class="g-section-heading">
                    <div>
                        <p class="g-kicker">GOOD PEOPLE. GREAT EXPERTISE.</p>
                        <h2>A helping hand, close to home.</h2>
                    </div><a class="g-link" href="{{ route('public.search.index', ['type' => 'services']) }}">All services
                        <x-growya.icon name="arrow-right" /></a>
                </div>
                <div class="g-business-grid">
                    @forelse($popularServices as $service)
                        @include('public.businesses.partials.service-card', [
                            'service' => $service,
                            'business' => $service->business,
                        ])@empty
                        <div class="col-span-full"><x-growya.empty title="Expertise, closer to home"
                                description="Local service listings will appear here." /></div>
                    @endforelse
                </div>
            </div>
        </section>
        @include('public.offers.partials.home-promotions')
        <section class="g-section" id="about">
            <div class="g-container">
                <div class="g-business-cta">
                    <div>
                        <p class="g-kicker">BUILT FOR THE LOCALS BUILDING SOMETHING GREAT</p>
                        <h2>Your story.<br>Your own digital showroom.</h2>
                        <p>Bring your products, services and customer connections together. Let the right people
                            discover you.</p>
                    </div><a class="g-btn g-btn-white"
                        href="{{ auth()->check() ? route('businesses.create') : route('register') }}">Create your
                        showroom <x-growya.icon name="arrow-up-right" /></a>
                </div>
            </div>
        </section>
    </main>@include('public.partials.site-footer')</body>

</html>
