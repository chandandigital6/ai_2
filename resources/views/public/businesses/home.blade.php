@extends('public.businesses.layout')
@section('title', $business->name . ' | Growya Showroom')
@section('content')
    @php
        $photo = $business->cover
            ? (\Illuminate\Support\Str::startsWith($business->cover, ['http://', 'https://'])
                ? $business->cover
                : asset('storage/' . ltrim($business->cover, '/')))
            : null;
        $phone = preg_replace('/[^0-9+]/', '', (string) $business->phone);
        $wa = preg_replace('/\D/', '', (string) $business->whatsapp);
        if (strlen($wa) === 10) {
            $wa = '91' . $wa;
        }
        $days = $business->hours->keyBy('day_of_week');
        $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    @endphp
    <section class="g-showroom-hero">
        @if ($photo)
            <img src="{{ $photo }}" alt="{{ $business->name }} showroom" fetchpriority="high">
        @endif
        <div class="g-showroom-hero-shade">
        </div>
        <div class="g-showroom-hero-content"><span class="g-eyebrow"><x-growya.icon name="shield" /> VERIFIED LOCAL
                BUSINESS</span>
            <h1>{{ $business->name }}</h1>
            <p>{{ $business->category?->name ?? 'Your local business' }} @if ($business->city?->name)
                    · {{ $business->city->name }}
                @endif
                <br>
                {{ \Illuminate\Support\Str::limit(strip_tags($business->description ?? ''), 150) }}
            </p>
            <div class="mt-7 flex flex-wrap items-center gap-3"><a class="g-btn g-btn-white" href="#products">Explore
                    collection <x-growya.icon name="arrow-right" /></a>
                @if ($phone)
                    <a class="g-btn g-btn-glass" href="tel:{{ $phone }}"><x-growya.icon name="phone" />Call
                        business</a>
                @endif @include('public.businesses.partials.follow-button')
            </div>
        </div>
    </section>
    <div class="g-detail-shell">
        <div class="grid items-start gap-9 lg:grid-cols-[minmax(0,1fr)_290px]">
            <div class="min-w-0">
                <section id="products" class="scroll-mt-24">
                    <div class="g-section-heading">
                        <div>
                            <p class="g-kicker">THE COLLECTION</p>
                            <h2>Something to catch your eye.</h2>
                            <p>Explore products from {{ $business->name }}.</p>
                        </div><a class="g-link" href="{{ route('public.business.products', $business->slug) }}">View all
                            <x-growya.icon name="arrow-right" /></a>
                    </div>
                    <div class="g-product-grid g-showroom-product-grid">
                        @forelse($products as $product)
                            @include('public.businesses.partials.product-card')@empty
                            <div class="col-span-full"><x-growya.empty title="Good things are coming"
                                    description="This business is preparing its collection." /></div>
                        @endforelse
                    </div>
                </section>
                <section id="services" class="mt-14">
                    <div class="g-section-heading">
                        <div>
                            <p class="g-kicker">AT YOUR SERVICE</p>
                            <h2>Local expertise.</h2>
                        </div><a class="g-link" href="{{ route('public.business.services', $business->slug) }}">All services
                            <x-growya.icon name="arrow-right" /></a>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        @forelse($services as $service)
                            @include('public.businesses.partials.service-card')@empty
                            <p class="text-sm text-[#8a977d]">Services will appear here when added.</p>
                        @endforelse
                    </div>
                </section>
                <section id="gallery" class="mt-14">
                    <div class="g-section-heading">
                        <div>
                            <p class="g-kicker">A CLOSER LOOK</p>
                            <h2>Inside the business.</h2>
                        </div><a class="g-link" href="{{ route('public.business.gallery', $business->slug) }}">View gallery
                            <x-growya.icon name="arrow-right" /></a>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        @forelse($gallery as $media)
                            <figure class="overflow-hidden rounded-2xl border border-[#e0e7d7] bg-white">
                                @if ($media->is_video)
                                    <video src="{{ $media->media_url }}" controls preload="metadata" playsinline
                                    class="aspect-video w-full bg-black object-contain"></video>@else<a
                                        href="{{ $media->media_url }}" target="_blank" rel="noopener noreferrer"><img
                                            src="{{ $media->media_url }}" alt="{{ $media->title ?: $business->name }}"
                                            loading="lazy" class="aspect-video w-full object-cover"></a>
                                    @endif @if ($media->title)
                                        <figcaption class="p-3 text-xs text-[#788b65]">{{ $media->title }}</figcaption>
                                    @endif
                            </figure>
                        @empty<p class="col-span-full text-sm text-[#8a977d]">Gallery photos are coming soon.</p>
                        @endforelse
                    </div>
                </section>
                <section id="about" class="g-panel mt-14">
                    <p class="g-kicker">THE PEOPLE BEHIND THE BUSINESS</p>
                    <h2 class="mt-3 text-2xl font-medium tracking-tight">About {{ $business->name }}</h2>
                    <p class="mt-5 whitespace-pre-line text-sm leading-7 text-[#859478]">
                        {{ $business->description ?: 'Welcome to our digital showroom. Connect with us to learn more about our products and services.' }}
                    </p>
                </section>
            </div>
            <aside class="space-y-5 lg:sticky lg:top-28">
                <section class="g-panel">
                    <p class="g-kicker">LET’S CONNECT</p>
                    <h2 class="mt-3 text-xl font-medium tracking-tight">Your local connection.</h2>
                    @if ($business->address)
                        <p class="mt-5 flex gap-2 text-xs leading-6 text-[#839274]"><x-growya.icon
                                name="pin" />{{ $business->address }} {{ $business->pincode }}</p>
                    @endif
                    <div class="mt-5 flex items-center gap-2 text-xs text-[#62804c]">
                        <x-growya.icon
                            name="clock" />{{ $isOpen === true ? 'Open now' : ($isOpen === false ? 'Currently closed' : 'Opening hours not listed') }}
                    </div><a class="g-btn g-btn-primary mt-6 w-full"
                        href="{{ route('public.business.contact', $business->slug) }}">Get in touch <x-growya.icon
                            name="arrow-up-right" /></a>
                    @if (strlen($wa) >= 11 && strlen($wa) <= 15)
                        <a class="g-btn g-btn-secondary mt-3 w-full" href="https://wa.me/{{ $wa }}"
                            target="_blank" rel="noopener noreferrer">Message on WhatsApp</a>
                    @endif
                </section>
                @if ($business->hours->isNotEmpty())
                    <section class="g-panel">
                        <h2 class="text-sm font-semibold">Opening hours</h2>
                        <dl class="mt-5 space-y-3">
                            @foreach ($dayNames as $index => $day)
                                <div
                                    class="flex justify-between gap-2 text-[11px] {{ now()->dayOfWeek === $index ? 'font-semibold text-[#3b6535]' : 'text-[#8d987e]' }}">
                                    <dt>{{ $day }}</dt>
                                    <dd>
                                        @if (isset($days[$index]) && !$days[$index]->is_closed && $days[$index]->open_time && $days[$index]->close_time)
                                            {{ substr($days[$index]->open_time, 0, 5) }} –
                                            {{ substr($days[$index]->close_time, 0, 5) }}
                                        @else
                                            Closed
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif
                @if ($business->socialLinks->isNotEmpty())
                    <section class="g-panel">
                        <h2 class="text-sm font-semibold">Find us online</h2>
                        <nav class="mt-4 flex flex-wrap gap-2">
                            @foreach ($business->socialLinks as $social)
                                @if (filter_var($social->url, FILTER_VALIDATE_URL) &&
                                        in_array(strtolower(parse_url($social->url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true))
                                    <a class="g-filter-chip capitalize" href="{{ $social->url }}" target="_blank"
                                        rel="noopener noreferrer nofollow">{{ $social->platform }} ↗</a>
                                @endif
                            @endforeach
                        </nav>
                    </section>
                @endif
            </aside>
        </div>
    </div>
@endsection
