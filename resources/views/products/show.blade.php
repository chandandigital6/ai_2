<x-layouts::app :title="$product->name" :business="$business">
    @php
        $access = app(\App\Services\BusinessAccessService::class);
        $canUpdate = $access->can(auth()->user(), $business, 'products.update');
        $groups = $product->attributeValues->groupBy(fn($v) => $v->attribute?->name ?? 'Attribute');
    @endphp
    <div class="pc-workspace">@include('products.partials.header', [
        'heading' => $product->name,
        'intro' => 'Your product overview. Use the tabs above to update each section.',
    ])
        <section class="pc-card pc-summary">
            <div>
                @if ($product->featured_image)
                <img src="{{ asset('storage/' . $product->featured_image) }}" alt="{{ $product->name }}">@else<div
                        class="pc-picture">Main photo not added</div>
                @endif
            </div>
            <div>
                <div class="pc-chips"><span class="pc-badge">{{ ucfirst($product->status) }}</span>
                    @if ($product->category)
                        <span class="pc-badge">{{ $product->category->name }}</span>
                    @endif
                </div>
                <p class="pc-price">₹{{ number_format((float) ($product->offer_price ?? $product->price), 2) }}</p>
                @if ($product->offer_price !== null)
                    <p class="pc-muted">Regular price: ₹{{ number_format((float) $product->price, 2) }}</p>
                @endif
                <p class="pc-help">
                    SKU: {{ $product->sku ?: 'Not added' }}</p>
                <p class="pc-help">
                    {{ $product->variants->count() ? 'Variants have their own prices and stock. Check the Variants tab for each combination.' : 'No variants added. The main-product price and stock apply to the fixed product.' }}
                </p>
                @if ($canUpdate)
                    <a class="pc-button" style="margin-top:18px"
                        href="{{ route('businesses.products.edit', [$business, $product]) }}">Edit product details</a>
                @endif
            </div>
        </section>
        <div class="pc-stat-grid">
            <div class="pc-stat"><strong>{{ $product->stock_quantity }}</strong><span>Main-product units</span></div>
            <div class="pc-stat"><strong>{{ $product->variants->count() }}</strong><span>Variants · independent
                    stock</span></div>
            <div class="pc-stat"><strong>{{ $product->images->count() }}</strong><span>Additional gallery photos</span>
            </div>
        </div>
        <section class="pc-card">
            <h2>Complete your product</h2>
            <p class="pc-help" style="margin-bottom:20px">Only add what your product needs. Attributes, variants, tags
                and SEO are optional.</p>
            <div class="pc-grid">
                @foreach ([['Photos', 'businesses.products.gallery.index', $product->featured_image ? 'Main photo added' : 'Add a clear main photo', 'Add gallery photos for other angles.'], ['Attributes & options', 'businesses.products.attributes.index', $product->attributeValues->count() . ' values selected', 'e.g. Size: M, L or Purity: 18K, 22K.'], ['Variants', 'businesses.products.variants.index', $product->variants->count() . ' variants', 'Each sellable combination has its own price and stock.'], ['Tags', 'businesses.products.tags.index', $product->tags->count() . ' tags', 'Search labels such as Bridal or Gift. Tags do not change stock.']] as [$label, $route, $status, $help])
                    <a class="pc-card" style="padding:18px;display:block;background:#f8faf5"
                        href="{{ route($route, [$business, $product]) }}"><span
                            class="pc-kicker">{{ $status }}</span>
                        <h3 style="margin:6px 0">{{ $label }} →</h3>
                        <p class="pc-help">{{ $help }}</p>
                    </a>
                @endforeach
            </div>
        </section>
        @if ($groups->isNotEmpty())
            <section class="pc-card">
                <h2>Available attributes & options</h2>
                @foreach ($groups as $name => $values)
                    <div class="pc-options-group">
                        <h3>{{ $name }}</h3>
                        <div class="pc-chips">
                            @foreach ($values as $value)
                                <span class="pc-badge">{{ $value->value }}</span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>
        @endif
        @if ($product->variants->isNotEmpty())
            <section class="pc-card">
                <div class="pc-variant-header" style="margin-bottom:16px">
                    <h2>Variant overview</h2><a class="pc-link"
                        href="{{ route('businesses.products.variants.index', [$business, $product]) }}">Manage variants
                        →</a>
                </div>
                <div class="pc-scroll">
                    <table class="pc-table">
                        <thead>
                            <tr>
                                <th>Variant / combination</th>
                                <th>Selling price</th>
                                <th>Stock</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($product->variants->take(6) as $variant)
                                <tr>
                                    <td><strong>{{ $variant->name }}</strong>
                                        <p>{{ $variant->attributeValues->map(fn($v) => ($v->attribute?->name ? $v->attribute->name . ': ' : '') . $v->value)->join(' · ') ?: 'No combination mapped' }}
                                        </p>
                                    </td>
                                    <td>₹{{ number_format((float) ($variant->offer_price ?? $variant->price), 2) }}</td>
                                    <td>{{ $variant->stock_quantity }}</td>
                                    <td>{{ ucfirst($variant->status) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($product->variants->count() > 6)
                    <p class="pc-help">Showing 6 of {{ $product->variants->count() }} variants. Open Manage variants to
                        see all.</p>
                @endif
            </section>
        @endif
        <section class="pc-card">
            <h2>Description & specifications</h2>
            <p style="white-space:pre-wrap;margin:16px 0;font-size:14px;line-height:1.8">
                {{ $product->description ?: 'No description added yet.' }}</p>
            @if (count($product->specifications ?? []))
                <dl class="pc-grid">
                    @foreach ($product->specifications as $spec)
                        <div>
                            <dt class="pc-muted">{{ $spec['name'] }}</dt>
                            <dd style="font-size:14px;margin:5px 0">{{ $spec['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                @endif @if ($product->video)
                    <a class="pc-link" href="{{ $product->video }}" target="_blank" rel="noopener noreferrer">Open
                        product video ↗</a>
                @endif
        </section>
        @if ($product->tags->isNotEmpty())
            <section class="pc-card">
                <h2>Search tags</h2>
                <div class="pc-chips" style="margin-top:15px">
                    @foreach ($product->tags as $tag)
                        <span class="pc-badge">{{ $tag->name }}</span>
                    @endforeach
                </div>
            </section>
        @endif
        <details class="pc-details">
            <summary>Gallery photos <small>{{ $product->images->count() }} additional images</small></summary>
            <div class="pc-grid">
                @forelse($product->images as $image)
                    <img src="{{ asset('storage/' . $image->image) }}" alt="{{ $image->alt_text ?: $product->name }}"
                    style="width:100%;height:190px;object-fit:contain;border:1px solid #dce7df;border-radius:12px">@empty
                    <p class="pc-help">No additional photos. Open Photos above to upload more angles.</p>
                @endforelse
            </div>
        </details>
        <details class="pc-details">
            <summary>Marketing & search settings <small>Optional settings for product discovery.</small></summary>
            <div class="pc-grid">
                @foreach (['meta_title' => 'Search title', 'meta_description' => 'Search description', 'meta_keywords' => 'Search keywords'] as $field => $label)
                    <div><span class="pc-muted">{{ $label }}</span>
                        <p style="font-size:14px;overflow-wrap:anywhere">{{ $product->$field ?: 'Not added' }}</p>
                    </div>
                @endforeach
                <div><span class="pc-muted">Labels</span>
                    <p>{{ $product->is_featured ? 'Featured' : 'Not featured' }} ·
                        {{ $product->is_trending ? 'Trending' : 'Not trending' }}</p>
                </div>
            </div>
        </details>
        @include('products.partials.script')
    </div>
</x-layouts::app>
