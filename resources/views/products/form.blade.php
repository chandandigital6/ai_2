<x-layouts::app :title="$product->exists ? 'Edit Product' : 'Add Product'" :business="$business">
    @php
        $access = app(\App\Services\BusinessAccessService::class);
        $canUpdate = $access->can(auth()->user(), $business, 'products.update');
    @endphp
    <div class="pc-workspace">
        @include('products.partials.header', [
            'heading' => $product->exists ? 'Edit product details' : 'Let’s add your product',
            'intro' => 'Start with the essentials. Add photos, available options and variants as needed.',
        ])
        <form method="POST" enctype="multipart/form-data"
            action="{{ $product->exists ? route('businesses.products.update', [$business, $product]) : route('businesses.products.store', $business) }}"
            data-product-form>
            @csrf @if ($product->exists)
                @method('PUT')
            @endif
            <div class="pc-layout">
                <div class="pc-stack">
                    <section class="pc-card" id="product-basics">
                        <div class="pc-section-title"><span class="pc-step">01</span>
                            <div>
                                <h2>What are you selling?</h2>
                                <p class="pc-help">A clear name and category help customers find your product.</p>
                            </div>
                        </div>
                        <div class="pc-grid"><label class="pc-field pc-span">Product name *<input name="name"
                                    value="{{ old('name', $product->name) }}" required maxlength="255"
                                    placeholder="e.g. Cotton T-shirt / Gold Ring / Solar Lantern" data-product-name>
                                @error('name')
                                    <span class="pc-field-error">{{ $message }}</span>
                                @enderror
                            </label>
                            <label class="pc-field">Category<select name="category_id">
                                    <option value="">Choose a category (optional)</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                                            {{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @if ($access->can(auth()->user(), $business, 'categories.manage'))
                                    <a class="pc-link"
                                        href="{{ route('businesses.catalog.index', [$business, 'categories']) }}"
                                        target="_blank" rel="noopener">Create a category ↗</a>
                                @endif
                            </label>
                            <label class="pc-field">SKU / product code<input name="sku" maxlength="255"
                                    value="{{ old('sku', $product->sku) }}" placeholder="e.g. TSHIRT-001"><small>Optional
                                    internal code. Use a unique code within your business.</small></label>
                            <label class="pc-field pc-span">Description
                                <textarea name="description" rows="4" maxlength="20000"
                                    placeholder="Describe the product, materials, benefits and what is included.">{{ old('description', $product->description) }}</textarea>
                            </label>
                        </div>
                    </section>
                    <section class="pc-card" id="product-price">
                        <div class="pc-section-title"><span class="pc-step">02</span>
                            <div>
                                <h2>Price & availability</h2>
                                <p class="pc-help">Prices are in rupees. Each variant can have its own price and stock
                                    later.</p>
                            </div>
                        </div>
                        <div class="pc-grid"><label class="pc-field">Regular price (₹) *<input type="number"
                                    name="price" step="0.01" min="0" max="999999999999.99" required
                                    value="{{ old('price', $product->price ?? '') }}" placeholder="999.00"
                                    data-product-price>
                                @error('price')
                                    <span class="pc-field-error">{{ $message }}</span>
                                @enderror
                            </label>
                            <label class="pc-field">Offer / selling price (₹)<input type="number" name="offer_price"
                                    step="0.01" min="0"
                                    value="{{ old('offer_price', $product->offer_price) }}"
                                    placeholder="Leave blank for regular price" data-product-offer><small>Optional;
                                    cannot be higher than the regular price.</small></label>
                            @if (!$product->exists)<label
                                    class="pc-field">Opening stock *<input type="number" name="stock_quantity"
                                        min="0" max="2147483647" step="1" required
                                        value="{{ old('stock_quantity', 0) }}"><small>Enter 0 if unavailable. This is
                                    main-product stock, separate from variant stock.</small></label>@else<div
                                    class="pc-field">Main-product stock<strong>{{ $product->stock_quantity }}
                                        units</strong><small>Product details do not change existing stock.</small>
                                    @if ($access->can(auth()->user(), $business, 'inventory.view'))
                                        <a class="pc-link"
                                            href="{{ route('businesses.products.inventory.index', [$business, $product]) }}">Open
                                            stock management →</a>
                                    @endif
                                </div>
                            @endif
                            <label class="pc-field">Visibility *<select name="status">
                                    <option value="active" @selected(old('status', $product->status ?? 'active') === 'active')>Active — available in your
                                        showroom</option>
                                    <option value="inactive" @selected(old('status', $product->status) === 'inactive')>Inactive — hidden from
                                        customers</option>
                                </select><small>Visibility and stock availability are separate.</small></label>
                        </div>
                    </section>
                    <section class="pc-card" id="product-photos">
                        <div class="pc-section-title"><span class="pc-step">03</span>
                            <div>
                                <h2>Main photo</h2>
                                <p class="pc-help">This is the first image customers see. You can add more gallery
                                    photos after saving.</p>
                            </div>
                        </div><label class="pc-field">Choose a product photo<input type="file" name="featured_image"
                                accept="image/jpeg,image/png,image/webp" data-image-input><small>JPG, PNG or WebP.
                                Maximum 3 MB. On edit, leave blank to keep the current image.</small></label><label
                            class="pc-field" style="margin-top:18px">Product video link<input type="url"
                                name="video" maxlength="255" value="{{ old('video', $product->video) }}"
                                placeholder="https://…"><small>Optional link; this does not upload a video
                                file.</small></label>
                    </section>
                    <details class="pc-details" id="product-options" @if (count(old('attribute_values', $selectedValues)) || $errors->has('attribute_values')) open @endif>
                        <summary>Sizes, colours & other options <small>Optional · Choose values here, then create
                                sellable variants after saving.</small></summary>
                        <input type="hidden" name="attribute_values_present" value="1">
                        <div class="pc-alert" style="margin-bottom:16px">Attribute = a choice type, such as Size. Value
                            = M or L. Variant = a sellable combination, such as Blue / M, with its own price and stock.
                        </div>
                        @include('products.partials.options', [
                            'optionInput' => 'attribute_values',
                            'canEdit' => true,
                        ])
                        @if ($access->can(auth()->user(), $business, 'attributes.manage'))
                            <p class="pc-help"><a class="pc-link"
                                    href="{{ route('businesses.catalog.index', [$business, 'attributes']) }}"
                                    target="_blank" rel="noopener">Create attributes / values ↗</a> · Save your current
                                work before refreshing to load newly created values.</p>
                        @endif
                    </details>
                    <details class="pc-details" @if ($errors->has('specifications*')) open @endif>
                        <summary>Extra specifications <small>Optional · Descriptive details such as Warranty: 1 year.
                                These do not create variants.</small></summary>
                        <div data-spec-rows>
                            @foreach (old('specifications', $product->specifications ?? []) as $i => $spec)
                                <div class="pc-spec-row" data-spec-row><label class="pc-field">Detail name<input
                                            name="specifications[{{ $i }}][name]" maxlength="255"
                                            value="{{ $spec['name'] ?? '' }}" placeholder="Warranty"></label><label
                                        class="pc-field">Detail value<input
                                            name="specifications[{{ $i }}][value]" maxlength="1000"
                                            value="{{ $spec['value'] ?? '' }}" placeholder="1 year"></label><button
                                        type="button" class="pc-button pc-secondary" data-remove-spec>Remove</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="pc-button pc-secondary" style="margin-top:14px" data-add-spec>+
                            Add specification</button>
                    </details>
                    <details class="pc-details">
                        <summary>Marketing & search appearance <small>Optional · Featured, trending and SEO
                                settings.</small></summary>
                        <div class="pc-chips" style="margin-bottom:20px">
                            @foreach (['is_featured' => 'Featured product', 'is_trending' => 'Trending product'] as $field => $label)
                                <input type="hidden" name="{{ $field }}" value="0"><label
                                    class="pc-chip"><input type="checkbox" name="{{ $field }}"
                                        value="1" @checked(old($field, $product->$field ?? false))>{{ $label }}</label>
                            @endforeach
                        </div>
                        <p class="pc-help" style="margin-bottom:18px">Featured/trending labels do not purchase a
                            sponsored placement.</p>
                        <div class="pc-grid"><label class="pc-field pc-span">Search title<input name="meta_title"
                                    maxlength="255"
                                    value="{{ old('meta_title', $product->meta_title) }}"></label><label
                                class="pc-field pc-span">Search description
                                <textarea name="meta_description" maxlength="1000" rows="2">{{ old('meta_description', $product->meta_description) }}</textarea>
                            </label><label class="pc-field pc-span">Search keywords<input name="meta_keywords"
                                    maxlength="1000" value="{{ old('meta_keywords', $product->meta_keywords) }}"
                                    placeholder="Separate keywords with commas"></label></div>
                    </details>
                    <div class="pc-savebar">
                        <div><strong>{{ $product->exists ? 'Save your changes' : 'Ready to save?' }}</strong>
                            <p class="pc-help">You can complete optional sections later.</p>
                        </div>
                        <div class="pc-actions"><button class="pc-button" type="submit" name="after_save"
                                value="overview">{{ $product->exists ? 'Save changes' : 'Save product' }}</button>
                            @if (!$product->exists && $canUpdate)
                                <button class="pc-button pc-secondary" type="submit" name="after_save"
                                    value="options">Save & add variants →</button>
                            @endif
                        </div>
                    </div>
                </div>
                <aside class="pc-card pc-aside"><span class="pc-kicker">PRODUCT PREVIEW</span>
                    <h2 style="margin:8px 0 14px" data-preview-name>
                        {{ old('name', $product->name) ?: 'Your product name' }}</h2>
                    <div class="pc-picture" data-image-preview>
                        @if ($product->featured_image)
                            <img src="{{ asset('storage/' . $product->featured_image) }}"
                            alt="Current product image">@else<span>Choose a clear product photo</span>
                        @endif
                    </div>
                    <p class="pc-price" data-preview-price>
                        ₹{{ number_format((float) old('offer_price', $product->offer_price ?? old('price', $product->price ?? 0)), 2) }}
                    </p>
                    <p class="pc-help">Preview of your current input.</p>
                    <hr style="margin:22px 0;border-color:var(--pc-border)">
                    <h3>Keep it simple</h3>
                    <ol>
                        <li>Name, price and opening stock</li>
                        <li>Main photo and description</li>
                        <li>Optional attributes and variants</li>
                    </ol>
                    <p class="pc-help">One fixed product? Skip attributes and variants. Selling sizes/colours? Select
                        the available values, then add each combination as a variant.</p>
                </aside>
            </div>
        </form>
        @include('products.partials.script')
    </div>
</x-layouts::app>
