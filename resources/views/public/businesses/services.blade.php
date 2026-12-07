@extends('public.businesses.layout')
@section('title', 'Services | ' . $business->name)
@section('content')<div class="g-detail-shell">
        <div class="g-results-heading">
            <div>
                <p class="g-kicker">EXPERTISE YOU CAN CONNECT WITH</p>
                <h1 class="g-detail-title">Good people. Great services.</h1>
                <p>Explore the services offered by {{ $business->name }}.</p>
            </div>
        </div>
        <div class="g-business-grid">
            @forelse($services as $service)
                @include('public.businesses.partials.service-card')@empty
                <div class="col-span-full"><x-growya.empty title="More to discover, soon"
                        description="This business has not listed any services yet." /></div>
            @endforelse
        </div>
        <div class="g-pagination">{{ $services->withQueryString()->links('pagination.growya') }}</div>
</div>@endsection
