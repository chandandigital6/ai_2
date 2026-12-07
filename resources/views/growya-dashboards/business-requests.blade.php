<x-layouts::app title="Business applications">
    <div class="g-page">
        <div class="g-page-heading">
            <div>
                <p class="g-kicker">Your business journey</p>
                <h1>Business applications</h1>
                <p>Track the approval status of your digital showrooms.</p>
            </div><a class="g-btn g-btn-primary" href="{{ route('businesses.create') }}"><x-growya.icon
                    name="plus" />New application</a>
        </div>
        <section class="g-hero">
            <div>
                <p class="g-kicker">Local roots. New possibilities.</p>
                <h2>Bring your business to Growya.</h2>
                <p>Submit your business details for review. Once approved, your showroom can welcome customers and
                    showcase products and services.</p><a class="g-btn g-btn-white"
                    href="{{ route('businesses.create') }}">Register a business<x-growya.icon name="arrow-right" /></a>
            </div>
            <div class="g-hero-figure" aria-hidden="true"><x-growya.icon name="store" /></div>
        </section>
        @if (session('success'))
            <div role="status" class="g-alert g-tone-green">{{ session('success') }}</div>
        @endif
        <section class="g-panel">
            <div class="g-panel-head">
                <div>
                    <h2>Your applications</h2>
                    <p>Review and update your submitted details</p>
                </div>
            </div>
            <div class="g-panel-body">
                @forelse($businesses as $business)
                    <div class="g-row">
                        <div class="g-row-main"><span
                                class="g-avatar">{{ mb_strtoupper(mb_substr($business->name, 0, 2)) }}</span>
                            <div>
                                <p class="g-row-title">{{ $business->name }}</p>
                                <p class="g-row-subtitle">Submitted {{ $business->created_at?->format('d M Y') }}</p>
                            </div>
                        </div>
                        <div class="g-actions"><x-growya.status :value="$business->verification_status" /><a class="g-link"
                                href="{{ route('businesses.show', $business) }}">Overview &amp; setup</a>
                            @can('update', $business)
                                <a class="g-link" href="{{ route('businesses.edit', $business) }}">Edit
                                    details<x-growya.icon name="arrow-up-right" /></a>
                            @endcan
                        </div>
                </div>@empty<x-growya.empty title="Make your business discoverable"
                        description="Submit your first application to get your digital showroom started." icon="store"
                        :href="route('businesses.create')" action="New business application" />
                @endforelse
            </div>
        </section>
        @foreach ($businesses as $business)
            @include('businesses.partials.setup-progress', [
                'setup' => $setups[$business->id] ?? null,
                'compact' => true,
            ])
        @endforeach
    </div>
</x-layouts::app>
