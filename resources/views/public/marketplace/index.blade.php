<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Discover local businesses | Growya</title>
    <meta name="description"
        content="Discover verified businesses, find your next favourite store and connect directly on Growya.">
    @include('public.partials.assets')
</head>

<body class="g-public">@include('public.partials.site-header')
    <main id="main-content" class="g-container"><x-growya.banners placement="marketplace" :city="request('city_id')" />
        <section class="g-market-hero">
            <div class="g-market-hero-content">
                <p class="g-kicker"><span class="g-live-dot"></span> THE LOCAL DISCOVERY EDIT</p>
                <h1>Find your next<br><em>local favourite.</em></h1>
                <p>Extraordinary businesses, right around the corner.<br>Explore their stories, products and services.
                </p>
            </div>
            <div class="g-market-hero-art" aria-hidden="true"><span class="g-market-ring"></span><span
                    class="g-market-ring g-market-ring-small"></span>
                <div class="g-market-art-label"><x-growya.icon name="store" /><span>Local roots.<br><b>New
                            discoveries.</b></span></div>
            </div>
        </section>
        <form class="g-marketplace-search" method="GET" action="{{ route('public.marketplace.index') }}"><label
                for="market-query"><x-growya.icon name="search" /><span class="sr-only">Business or
                    category</span><input id="market-query" type="search" name="q" value="{{ request('q') }}"
                    maxlength="120" placeholder="Business, category or something you love"></label><label
                for="market-city"><x-growya.icon name="pin" /><span class="sr-only">City</span><input
                    id="market-city" name="city" value="{{ request('city') }}" maxlength="120"
                    placeholder="Choose your city"></label>
            @if (request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <input type="hidden" name="sort" value="{{ request('sort', 'newest') }}">
            <button class="g-btn g-btn-primary">Find businesses <x-growya.icon name="arrow-right" /></button>
        </form>
        @if ($errors->any())
            <div class="g-alert g-tone-rose" role="alert">{{ $errors->first() }}</div>
        @endif
        <nav class="g-filter-chips" aria-label="Business categories"><a
                class="g-filter-chip {{ !request('category') ? 'is-current' : '' }}"
                href="{{ route('public.marketplace.index', request()->except(['category', 'page'])) }}">All businesses</a>
            @foreach ($categories as $category)
                <a class="g-filter-chip {{ request('category') === $category->slug ? 'is-current' : '' }}"
                    href="{{ route('public.marketplace.index', array_merge(request()->except('page'), ['category' => $category->slug])) }}">{{ $category->name }}</a>
            @endforeach
        </nav>
        <div class="g-results-heading">
            <div>
                <p class="g-kicker">CURATED BY YOUR NEIGHBOURHOOD</p>
                <h2>Businesses to discover<span class="g-count-pill">{{ number_format($businesses->total()) }}</span>
                </h2>
                <p>Verified local businesses{{ request('city') ? ' in ' . request('city') : ', ready to connect' }}.
                    Sponsored listings appear first.</p>
            </div>
            <form method="GET">
                @foreach (['q', 'city', 'category'] as $filter)
                    @if (request($filter))
                        <input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">
                    @endif
                @endforeach
                <label class="sr-only" for="market-sort">
                    Sort within sponsored and regular results</label><select id="market-sort" name="sort"
                    onchange="this.form.submit()">
                    <option value="newest" @selected(request('sort', 'newest') === 'newest')>Recently added</option>
                    <option value="popular" @selected(request('sort') === 'popular')>Most viewed</option>
                    <option value="name" @selected(request('sort') === 'name')>Name A–Z</option>
                </select><noscript><button class="g-btn g-btn-secondary">Apply</button></noscript>
            </form>
        </div>
        <div class="g-business-grid">
            @forelse($businesses as $business)
                @include('public.partials.business-card', ['business' => $business])@empty
                <div class="col-span-full"><x-growya.empty title="A fresh search, a new discovery"
                        description="Try another business name, category or city." icon="search" :href="route('public.marketplace.index')"
                        action="Clear filters" /></div>
            @endforelse
        </div>
        <div class="g-pagination">{{ $businesses->withQueryString()->links('pagination.growya') }}</div>
        <section class="g-business-cta g-market-cta">
            <div>
                <p class="g-kicker">FOR THE LOCALS BUILDING SOMETHING GREAT</p>
                <h2>Your business belongs here.</h2>
                <p>Create a digital showroom and let your neighbourhood find you.</p>
            </div><a class="g-btn g-btn-white"
                href="{{ auth()->check() ? route('businesses.create') : route('register') }}">Create your showroom
                <x-growya.icon name="arrow-up-right" /></a>
        </section>
    </main>@include('public.partials.site-footer')
</body>

</html>
