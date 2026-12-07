@php
    $isEditing = $editingVariant !== null;
    $useOld = (string) old('editing_variant', 'new') === ($isEditing ? (string) $editingVariant->id : 'new');
    $input = fn($key, $default = null) => $useOld ? old($key, $default) : $default;
    $savedMap = $isEditing ? $editingVariant->attributeValues->pluck('id', 'attribute_id')->all() : [];
    $mapped = $useOld ? old('attributes', $savedMap) : $savedMap;
@endphp
<form method="POST" enctype="multipart/form-data"
    action="{{ $isEditing ? route('businesses.products.variants.update', [$business, $product, $editingVariant]) : route('businesses.products.variants.store', [$business, $product]) }}"
    data-variant-form data-existing="{{ $isEditing ? 'true' : 'false' }}">
    @csrf @if ($isEditing)
        @method('PUT')
    @endif
    <input type="hidden" name="editing_variant" value="{{ $isEditing ? $editingVariant->id : 'new' }}">
    @if ($attributes->isNotEmpty())
        <div class="pc-grid" style="margin-bottom:20px">
            @foreach ($attributes as $attribute)
                <label class="pc-field">{{ $attribute->name }}<select name="attributes[{{ $attribute->id }}]"
                        data-variant-option>
                        <option value="">Not part of this combination</option>
                        @foreach ($attribute->values as $value)
                            <option value="{{ $value->id }}" @selected((string) ($mapped[$attribute->id] ?? '') === (string) $value->id)>{{ $value->value }}
                            </option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        </div>
        <p class="pc-help" style="margin-bottom:18px">Combination: <strong
                data-combination-preview>{{ $isEditing ? $editingVariant->attributeValues->pluck('value')->join(' / ') : 'Choose values above' }}</strong>
        </p>
    @endif
    <div class="pc-grid"><label class="pc-field">Variant name *<input name="name" required maxlength="255"
                value="{{ $input('name', $editingVariant?->name) }}" placeholder="e.g. Red / M or 22K / Size 12"
                data-variant-name><small>Suggested from your selected values. You can change it.</small></label><label
            class="pc-field">Variant SKU<input name="sku" maxlength="255"
                value="{{ $input('sku', $editingVariant?->sku) }}" placeholder="e.g. TSHIRT-RED-M"><small>Optional;
                unique within this product.</small></label>
        <label class="pc-field">Regular price (₹) *<input type="number" name="price" min="0"
                max="999999999999.99" step="0.01" required
                value="{{ $input('price', $editingVariant?->price ?? $product->price) }}"
                data-variant-price></label><label class="pc-field">Offer price (₹)<input type="number"
                name="offer_price" min="0" step="0.01"
                value="{{ $input('offer_price', $editingVariant?->offer_price ?? ($isEditing ? null : $product->offer_price)) }}"
                data-variant-offer><small>Leave blank to use regular price.</small></label>
        @if (!$isEditing)<label class="pc-field">Opening stock *<input
                    type="number" name="stock_quantity" step="1" min="0" max="2147483647" required
                    value="{{ $input('stock_quantity', 0) }}"><small>This variant’s stock is independent from
                main-product stock.</small></label>@else<div class="pc-field">Current
                stock<strong>{{ $editingVariant->stock_quantity }} units</strong><small>Use Stock to add, remove or set
                    quantity with a recorded reason.</small>
                @if (app(\App\Services\BusinessAccessService::class)->can(auth()->user(), $business, 'inventory.view'))
                    <a class="pc-link"
                        href="{{ route('businesses.products.inventory.index', [$business, $product]) }}">Manage stock
                        →</a>
                @endif
            </div>
        @endif
        <label class="pc-field">Status<select name="status">
                <option value="active" @selected($input('status', $editingVariant?->status ?? 'active') === 'active')>Active</option>
                <option value="inactive" @selected($input('status', $editingVariant?->status) === 'inactive')>Inactive</option>
            </select><small>Inactive variants cannot be purchased.</small></label><label
            class="pc-field pc-span">Variant image (optional)<input type="file" name="image"
                accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WebP up to 3 MB. Leave blank to keep the
                existing image.</small></label>
    </div>
    <div class="pc-actions" style="margin-top:20px"><button class="pc-button"
            type="submit">{{ $isEditing ? 'Save variant & values' : 'Add variant & values' }}</button></div>
</form>
