<footer class="g-site-footer">
    <div class="g-container">
        <div class="g-site-footer-grid">
            <div><a class="g-brand" href="{{ route('home') }}"><span class="g-brand-mark">g</span>growya.</a>
                <p>Good businesses. Great discoveries.<br>A little closer to home.</p>
            </div>
            <div>
                <h3>Discover</h3>
                <nav><a href="{{ route('public.marketplace.index') }}">Local businesses</a><a
                        href="{{ route('public.search.index', ['type' => 'products']) }}">Products</a><a
                        href="{{ route('public.search.index', ['type' => 'services']) }}">Services</a><a
                        href="{{ route('public.offers.index') }}">Latest offers</a></nav>
            </div>
            <div>
                <h3>For your business</h3>
                <p>Your own digital showroom.<br>A new way to be discovered.</p><a class="g-btn g-btn-glass"
                    href="{{ auth()->check() ? route('businesses.create') : route('register') }}">Create your showroom
                    <x-growya.icon name="arrow-up-right" /></a>
            </div>
        </div>
        <div class="g-site-footer-bottom"><span>© {{ date('Y') }} Growya. Made for local
                discovery.</span><span>Explore · Connect · Grow</span></div>
    </div>
</footer>
