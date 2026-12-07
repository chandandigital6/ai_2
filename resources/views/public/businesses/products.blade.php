@extends('public.businesses.layout')
@section('title', 'Products | ' . $business->name)
@section('content')<div class="g-detail-shell">
        <div class="g-results-heading">
            <div>
                <p class="g-kicker">THE {{ $business->name }} COLLECTION</p>
                <h1 class="g-detail-title">Find your next favourite.</h1>
                <p>{{ number_format($products->total()) }} products to explore. Sponsored products appear first.</p>
            </div><a class="g-btn g-btn-secondary" href="{{ route('public.business.contact', $business->slug) }}">Contact the
                business <x-growya.icon name="arrow-up-right" /></a>
        </div>
        <div class="g-product-grid">
            @forelse($products as $product)
                @include('public.businesses.partials.product-card')@empty
                <div class="col-span-full"><x-growya.empty title="A new collection is on its way"
                        description="No products are available at the moment. Check back soon." /></div>
            @endforelse
        </div>
        <div class="g-pagination">{{ $products->withQueryString()->links('pagination.growya') }}</div>
</div>@endsection
