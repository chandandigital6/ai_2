<x-layouts::app :title="'Variants - ' . $product->name" :business="$business">
    @php $canEdit=app(\App\Services\BusinessAccessService::class)->can(auth()->user(),$business,'products.update'); @endphp
    <div class="pc-workspace">@include('products.partials.header', [
        'heading' => 'Variants, made simple',
        'intro' => $product->name . ' · Each variant has its own combination, price and stock.',
    ])
        <div class="pc-alert"><strong>Example:</strong> A T-shirt is the product. Red / M and Blue / L are two variants.
            For jewellery, 18K / Size 12 and 22K / Size 14 can be variants. If you sell only one fixed item, variants
            are optional.</div>
        @if ($attributes->isEmpty())
            <div class="pc-alert pc-warning"><strong>No product option values selected yet.</strong>
                <p>Use Attributes & options to select sizes, colours or purity values. You can still add a named variant
                    below without mapping values.</p><a class="pc-link"
                    href="{{ route('businesses.products.attributes.index', [$business, $product]) }}">Choose available
                    values →</a>
            </div>
        @endif
        @if ($canEdit)
            <section class="pc-card">
                <div class="pc-section-title"><span class="pc-step">+</span>
                    <div>
                        <h2>Add a variant</h2>
                        <p class="pc-help">Choose one value per relevant attribute. Leave a descriptive attribute blank
                            if it does not vary.</p>
                    </div>
                </div>
                @php $editingVariant=null; @endphp
                @include('products.variants.form', ['editingVariant' => null])
            </section>
        @endif
        <section class="pc-card">
            <div class="pc-variant-header" style="margin-bottom:18px">
                <div>
                    <h2>Your variants <span class="pc-badge">{{ $variants->total() }}</span></h2>
                    <p class="pc-help">Price and stock below belong to each variant, not the main product.</p>
                </div><a class="pc-link"
                    href="{{ route('businesses.products.attributes.index', [$business, $product]) }}">Change available
                    values</a>
            </div>
            <div class="pc-form-list">
                @forelse($variants as $variant)
                    <article class="pc-card">
                        <div class="pc-variant-header">
                            <div>
                                <h3>{{ $variant->name }}</h3>
                                <div class="pc-chips" style="margin-top:8px">
                                    @forelse($variant->attributeValues as $value)
                                        <span class="pc-badge">{{ $value->attribute?->name }}:
                                        {{ $value->value }}</span>@empty<span class="pc-muted">Named variant · no
                                            option combination mapped</span>
                                    @endforelse
                                </div>
                                <p class="pc-help">{{ $variant->sku ?: 'No SKU' }} · {{ ucfirst($variant->status) }} ·
                                    Stock: {{ $variant->stock_quantity }}</p>
                            </div>
                            <div>
                                <strong>₹{{ number_format((float) ($variant->offer_price ?? $variant->price), 2) }}</strong>
                                @if ($variant->image)
                                    <img src="{{ asset('storage/' . $variant->image) }}" alt="{{ $variant->name }}"
                                        style="width:58px;height:58px;object-fit:contain;margin-top:8px">
                                @endif
                            </div>
                        </div>
                        @if ($canEdit)
                            <details style="margin-top:16px" @if ((string) old('editing_variant') === (string) $variant->id) open @endif>
                                <summary class="pc-link" style="cursor:pointer">Edit variant details & values</summary>
                                <div style="margin-top:20px">@include('products.variants.form', ['editingVariant' => $variant])</div>
                            </details>
                            <form method="POST"
                                action="{{ route('businesses.products.variants.destroy', [$business, $product, $variant]) }}"
                                style="margin-top:12px" data-confirm-delete>@csrf @method('DELETE')<button
                                    type="submit" class="pc-link" style="color:#a14435">Delete variant</button><span
                                    class="pc-muted"> · Variants used in carts/orders cannot be deleted.</span></form>
                        @endif
                    </article>
                @empty<div class="pc-alert"><strong>No variants yet.</strong>
                        <p>For a single fixed product, you can skip this section. Otherwise, add the first combination
                            above.</p>
                    </div>
                @endforelse
            </div>
            <div style="margin-top:18px">{{ $variants->withQueryString()->links('pagination.growya') }}</div>
        </section>
        @include('products.partials.script')
    </div>
</x-layouts::app>
