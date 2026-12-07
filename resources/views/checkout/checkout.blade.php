@extends('public.businesses.layout')
@section('title', 'Checkout | ' . $business->name)
@section('content')
    @include('products.partials.style')
    @include('checkout.public-style')
    @php
        $selectedAddressId = old('address_id', $addresses->firstWhere('is_default', true)?->id);
        $useSaved = $addresses->isNotEmpty() && filled($selectedAddressId);
        $subtotal = $cart->cart_items->sum(
            fn($i) => (float) ($i->variant
                ? $i->variant->offer_price ?? $i->variant->price
                : $i->product?->offer_price ?? ($i->product?->price ?? 0)) * (int) $i->quantity,
        );
        $fields = [
            'customer_name' => ['Full name', 'text', 'name'],
            'customer_phone' => ['Mobile number', 'tel', 'tel'],
            'address' => ['Street / house address', 'text', 'street-address'],
            'city' => ['City', 'text', 'address-level2'],
            'state' => ['State', 'text', 'address-level1'],
            'pincode' => ['PIN code', 'text', 'postal-code'],
        ];
    @endphp
    <div class="g-container checkout-public">
        <div class="pc-workspace">
            <header class="pc-heading">
                <div><span class="pc-kicker">{{ $business->name }} · YOUR ORDER</span>
                    <h1>Checkout</h1>
                    <p>Review your delivery address, discount and final total before placing the order.</p>
                </div><a class="pc-button pc-secondary" href="{{ route('growya.cart.index', $business) }}">← Back to cart</a>
            </header>
            @if ($errors->any())
                <div class="pc-alert pc-error" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif
            <form id="checkout-order" method="POST" action="{{ route('growya.checkout.place', $business) }}"
                data-quote-url="{{ route('extensions.checkout.quote', $business) }}" class="pc-checkout-layout">@csrf
                <input type="hidden" name="quoted_total_paise" value="" data-quoted-total disabled>
                <div class="pc-stack">
                    <section class="pc-card">
                        <div class="pc-section-title"><span class="pc-step">01</span>
                            <div>
                                <h2>Delivery address</h2>
                                <p class="pc-help">Select a saved address or enter a new one.</p>
                            </div>
                        </div>
                        @if ($addresses->isNotEmpty())<label class="pc-field"
                                style="margin-bottom:18px">Saved address<select name="address_id" id="address_id">
                                    <option value="">Enter a new address</option>
                                    @foreach ($addresses as $saved)
                                        <option value="{{ $saved->id }}" @selected((string) $selectedAddressId === (string) $saved->id)>{{ $saved->label }}
                                            — {{ $saved->recipient_name }} — {{ $saved->address }} ({{ $saved->pincode }})
                                        </option>
                                    @endforeach
                                </select>
                            </label>@endif
                        <fieldset id="manual-address" @if ($useSaved) hidden disabled @endif
                            style="border:0;padding:0;margin:0;min-width:0">
                            <div class="pc-grid">
                                @foreach ($fields as $key => [$label, $type, $autocomplete])
                                    <label class="pc-field {{ $key === 'address' ? 'pc-span' : '' }}">{{ $label }}
                                        *<input name="{{ $key }}" type="{{ $type }}"
                                            autocomplete="{{ $autocomplete }}"
                                            @if ($key === 'customer_phone') inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" @elseif($key === 'pincode') inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" @else maxlength="{{ $key === 'address' ? 500 : ($key === 'customer_name' ? 255 : 100) }}" @endif
                                            value="{{ old($key, $key === 'customer_name' ? auth()->user()->name : '') }}"
                                            required @if ($key === 'state') data-destination-state @endif>
                                        @error($key)
                                            <span class="pc-field-error">{{ $message }}</span>
                                        @enderror
                                    </label>
                                @endforeach
                            </div>
                            <label class="pc-chip" style="margin:18px 0"><input type="checkbox" name="save_address"
                                    value="1" @checked(old('save_address'))>Save this delivery address</label><label
                                class="pc-field">Address label<select name="address_label">
                                    @foreach (['Home', 'Office', 'Other'] as $label)
                                        <option value="{{ $label }}" @selected(old('address_label', 'Home') === $label)>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                                <small>Check your city, state and PIN code before saving.</small></label>
                        </fieldset>
                    </section>
                    <section class="pc-card">
                        <div class="pc-section-title"><span class="pc-step">02</span>
                            <div>
                                <h2>Payment method</h2>
                                <p class="pc-help">Your payment status is confirmed separately after the order is placed.
                                </p>
                            </div>
                        </div>
                        <div class="pc-grid">
                            @foreach (['cod' => ['Cash on delivery', 'Pay when your order arrives.'], 'upi_manual' => ['Manual UPI', 'Payment proof is reviewed by the seller.']] as $value => [$label, $help])
                                <label class="pc-payment"><input type="radio" name="payment_method"
                                        value="{{ $value }}" @checked(old('payment_method', 'cod') === $value)
                                        required><span><strong>{{ $label }}</strong><small>{{ $help }}</small></span></label>
                                @endforeach @if (config('growya_extensions.razorpay.enabled'))
                                    <label class="pc-payment"><input type="radio" name="payment_method" value="razorpay"
                                            @checked(old('payment_method') === 'razorpay')><span><strong>Pay online</strong><small>Continue to
                                                Razorpay after order creation.</small></span></label>
                                @endif
                        </div>
                    </section>
                    <section class="pc-card"><label class="pc-field">Order notes (optional)
                            <textarea name="notes" maxlength="2000" rows="3" placeholder="Any delivery instructions?">{{ old('notes') }}</textarea>
                        </label></section>
                </div>
                <aside class="pc-card pc-checkout-summary"><span class="pc-kicker">REVIEW BEFORE PLACING</span>
                    <h2 style="margin:6px 0 15px">Order summary</h2>
                    @foreach ($cart->cart_items as $item)
                        @php $unit=(float)($item->variant ? ($item->variant->offer_price ?? $item->variant->price) : ($item->product?->offer_price ?? $item->product?->price ?? 0)); @endphp<div class="pc-cart-line">
                            <div><strong>{{ $item->product?->name ?? 'Unavailable product' }}</strong>
                                @if ($item->variant)
                                    <p class="pc-muted">{{ $item->variant->name }}</p>
                                @endif
                                <p class="pc-muted">Qty {{ $item->quantity }} × ₹{{ number_format($unit, 2) }}</p>
                            </div><strong>₹{{ number_format($unit * $item->quantity, 2) }}</strong>
                        </div>
                    @endforeach
                    <div class="pc-coupon-row" style="margin-top:23px"><label class="pc-field">Coupon code<input
                                type="text" name="coupon_code" maxlength="40" value="{{ old('coupon_code') }}"
                                placeholder="e.g. WELCOME10" autocomplete="off" data-coupon-input></label><button
                            type="button" class="pc-button pc-secondary" data-coupon-apply>Apply</button></div>
                    <div style="margin:10px 0"><span class="pc-badge" data-coupon-applied hidden></span> <button
                            type="button" data-coupon-remove hidden>Remove coupon</button></div>
                    <p class="pc-quote-status" data-quote-status role="status" aria-live="polite">Enter your delivery state
                        to calculate discount, shipping and GST.</p>
                    <div data-quote-breakdown>
                        <div class="pc-total-row"><span>Regular item total</span><strong
                                data-total="regular_subtotal_paise">—</strong></div>
                        <div class="pc-total-row"><span>Product offer savings</span><strong
                                data-total="product_savings_paise">—</strong></div>
                        <div class="pc-total-row"><span>Merchandise subtotal</span><strong
                                data-total="subtotal_paise">₹{{ number_format($subtotal, 2) }}</strong></div>
                        <div class="pc-total-row"><span>Coupon discount</span><strong data-total="discount_paise">—</strong>
                        </div>
                        <div class="pc-total-row"><span>Shipping</span><strong data-total="shipping_paise">—</strong></div>
                        <div class="pc-total-row"><span>GST</span><strong data-total="tax_paise">—</strong></div>
                        <div class="pc-total-row pc-total-final"><span>Total payable</span><strong
                                data-total="total_paise">—</strong></div>
                    </div>
                    <button class="pc-button pc-secondary pc-review-button" type="button" data-refresh-quote>Update
                        total</button><button class="pc-button pc-review-button" type="submit" data-place-order>Review
                        final total</button>
                    <p class="pc-help" style="margin-top:14px">Prices, coupon eligibility and stock are checked again when
                        you place the order.</p><noscript>
                        <p class="pc-alert pc-warning">Enable JavaScript to preview the final total before ordering.</p>
                    </noscript>
                </aside>
            </form>
            <div class="pc-toast" role="alert" data-checkout-toast hidden></div>
        </div>
    </div>
    @include('checkout.script')
@endsection
