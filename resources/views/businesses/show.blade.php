<x-layouts::app :title="$business->name" :business="$business">
    @php
        $access = app(\App\Services\BusinessAccessService::class);
        $storageUrl = static fn($path) => !$path
            ? null
            : (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])
                ? $path
                : asset('storage/' . ltrim($path, '/')));
        $canStaff = $access->canManageStaff(auth()->user(), $business);
    @endphp
    <div class="g-page">
        <div class="g-page-heading">
            <div>
                <p class="g-kicker">Business profile</p>
                <h1>{{ $business->name }}</h1>
                <p>Your business details and management tools.</p>
            </div>
            <div class="g-actions"><a class="g-btn g-btn-secondary" href="{{ route('businesses.index') }}">All
                    businesses</a>
                @can('update', $business)
                    <a class="g-btn g-btn-primary" href="{{ route('businesses.edit', $business) }}">Edit
                        business<x-growya.icon name="arrow-up-right" /></a>
                @endcan
            </div>
        </div>
        @if (session('success'))
            <div role="status" class="g-alert g-tone-green">{{ session('success') }}</div>
        @endif
        <section class="g-panel">
            <div class="g-business-profile-cover">
                @if ($business->cover)
                    <img src="{{ $storageUrl($business->cover) }}" alt="{{ $business->name }} cover">
                @endif
            </div>
            <div class="g-business-profile"><span class="g-business-profile-logo">
                    @if ($business->logo)
                        <img src="{{ $storageUrl($business->logo) }}"
                            alt="{{ $business->name }} logo">@else{{ mb_strtoupper(mb_substr($business->name, 0, 2)) }}
                    @endif
                </span>
                <div>
                    <h2>{{ $business->name }}</h2>
                    <p>{{ $business->category?->name ?? 'Local business' }} ·
                        {{ $business->city?->name ?? 'City not set' }}</p>
                </div>
                <div class="g-actions"><x-growya.status :value="$business->status" /><x-growya.status :value="$business->verification_status" /></div>
            </div>
        </section>
        @include('businesses.partials.setup-progress', ['setup' => $setup ?? null])
        <section data-business-share class="g-panel">
            <div class="g-panel-body space-y-3">
                <h2 class="font-bold">Share your business</h2>
                @if ($business->business_username)
                <p>Business ID: <strong>{{ '@' . $business->business_username }}</strong></p>@else<p class="text-sm">
                        Choose your unique business username from Edit business. Your existing showroom link still
                        works.</p>
                @endif
                <input data-share-url readonly aria-label="Public business share link"
                    value="{{ $business->public_share_url }}"
                    class="w-full rounded-xl border px-3 py-2 dark:bg-zinc-900">
                <div class="flex gap-3"><button data-copy-share type="button" class="g-btn g-btn-secondary">Copy
                        Link</button><button data-share-business type="button" class="g-btn g-btn-primary">Share
                        Business</button></div>
                <p data-share-status role="status" aria-live="polite" class="text-sm"></p>
                @if ($business->verification_status !== 'approved' || $business->status !== 'active')
                    <p class="text-sm text-amber-700">This link opens publicly after your business is approved and
                        active.</p>
                @endif
            </div>
        </section>
        <script src="{{ asset('js/growya-business-setup.js') }}?v=20261205-1" data-navigate-once defer></script>
        @if ($business->verification_status === 'approved')
            <section class="g-panel">
                <div class="g-panel-head">
                    <div>
                        <h2>Business management</h2>
                        <p>Your available tools</p>
                    </div>
                    @if ($business->status === 'active')
                        <a class="g-link" href="{{ route('public.business.home', $business->slug) }}">View public
                            showroom<x-growya.icon name="arrow-up-right" /></a>
                    @endif
                </div>
                <div class="g-quick-grid" style="grid-template-columns:repeat(auto-fit,minmax(130px,1fr))">
                    @foreach ([['Products', 'businesses.products.index', 'products.view', 'box'], ['Services', 'businesses.services.index', 'services.view', 'sparkles'], ['Orders', 'businesses.orders.index', 'orders.view', 'bag'], ['Business hours', 'businesses.hours.index', 'business.hours.manage', 'clock'], ['Social links', 'businesses.social-links.index', 'business.social.manage', 'link'], ['Gallery', 'businesses.gallery.index', 'gallery.view', 'photo']] as [$label, $routeName, $permission, $icon])
                        @if ($access->can(auth()->user(), $business, $permission))
                            <a class="g-quick" href="{{ route($routeName, $business) }}"><span
                                    class="g-icon-box"><x-growya.icon
                                        :name="$icon" /></span>{{ $label }}</a>
                        @endif
                        @endforeach @if ($canStaff)
                            <a class="g-quick" href="{{ route('businesses.staff.index', $business) }}"><span
                                    class="g-icon-box"><x-growya.icon name="users" /></span>Staff management</a>
                        @endif
                        @foreach (['ai' => ['AI studio', 'ai.view'], 'social' => ['Social publishing', 'social.view'], 'analytics' => ['Daily analytics', 'analytics.view'], 'commerce' => ['Shipping & GST', 'commerce.view'], 'accounting' => ['Accounting', 'accounting.view'], 'delivery' => ['Delivery confirmation', 'delivery.view'], 'payments' => ['Gateway payments', 'payments.view']] as $key => [$label, $permission])
                            @if ($access->can(auth()->user(), $business, $permission))
                                <a class="g-quick" href="{{ route('extensions.workspace', [$business, $key]) }}"><span
                                        class="g-icon-box"><x-growya.icon
                                            name="sparkles" /></span>{{ $label }}</a>
                            @endif
                        @endforeach
                </div>
        </section>@else<div class="g-alert g-tone-amber" role="status">Your showroom becomes public after approval.
                You can review and update your application details here.</div>
        @endif
        <div class="g-split">
            <section class="g-panel">
                <div class="g-panel-head">
                    <h2>Business details</h2>
                </div>
                <div class="g-panel-body">
                    <dl class="grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach (['Owner' => $business->owner?->name, 'Category' => $business->category?->name, 'Phone' => $business->phone, 'Email' => $business->email, 'WhatsApp' => $business->whatsapp, 'Country' => $business->country?->name, 'State' => $business->state?->name, 'City' => $business->city?->name, 'Pincode' => $business->pincode, 'GST' => $business->gst_number, 'UPI ID' => $business->upi_id] as $label => $value)
                            <div class="min-w-0">
                                <dt class="g-row-subtitle">{{ $label }}</dt>
                                <dd class="g-row-title mt-1">{{ $value ?: '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>
            <section class="g-panel">
                <div class="g-panel-head">
                    <h2>About your business</h2>
                </div>
                <div class="g-panel-body">
                    <p class="g-row-subtitle">Address</p>
                    <p class="g-row-title mt-2">{{ $business->address ?: 'Not provided' }}</p>
                    <p class="g-row-subtitle mt-6">Description</p>
                    <p class="mt-2 whitespace-pre-line text-xs leading-7 g-muted">
                        {{ $business->description ?: 'Not provided' }}</p>
                </div>
            </section>
        </div>
    </div>
</x-layouts::app>
