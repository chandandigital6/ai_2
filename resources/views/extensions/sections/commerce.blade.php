@php $policy=$data['policy']; @endphp
<section class="ex-card">
    <h2>Shipping and tax rules</h2>
    <p class="ex-note">Shipping and GST are disabled by default. The configured GST rate is added to the discounted
        merchandise and shipping amount. These rules apply to new orders; existing orders keep their stored totals. This
        screen supports one exclusive GST rate per business.</p>
    @if ($can('commerce.manage'))
        <form method="POST" action="{{ route('extensions.commerce.save', $business) }}">@csrf @method('PUT')
            <div class="ex-grid">
                <div><input type="hidden" name="shipping_enabled" value="0"><label class="ex-field"><input
                            type="checkbox" name="shipping_enabled" value="1" @checked(old('shipping_enabled', $policy?->shipping_enabled))> Charge
                        shipping</label><label class="ex-field">Shipping charge (₹)<input name="shipping_rupees"
                            type="number" step="0.01" min="0" max="100000"
                            value="{{ old('shipping_rupees', ($policy?->shipping_paise ?? 0) / 100) }}"
                            required></label><label class="ex-field">Free shipping above (₹, optional)<input
                            name="free_above_rupees" type="number" min="0" step="0.01"
                            value="{{ old('free_above_rupees', $policy?->free_above_paise !== null ? $policy?->free_above_paise / 100 : '') }}"></label>
                </div>
                <div><input type="hidden" name="tax_enabled" value="0"><label class="ex-field"><input
                            type="checkbox" name="tax_enabled" value="1" @checked(old('tax_enabled', $policy?->tax_enabled))> Add
                        GST</label><label class="ex-field">GST rate (%)<input name="tax_percent" type="number"
                            min="0" max="40" step="0.01" required
                            value="{{ old('tax_percent', ($policy?->tax_basis_points ?? 0) / 100) }}"></label><label
                        class="ex-field">Seller state<select name="seller_state">
                            <option value="">Select state</option>
                            @foreach ($data['states'] as $state)
                                <option @selected(old('seller_state', $policy?->seller_state) === $state)>{{ $state }}</option>
                            @endforeach
                        </select>
                    </label>
                    <p class="ex-note">Business GSTIN:
                        {{ $business->gst_number ?: 'Set GSTIN on the business profile first.' }}</p>
                </div>
                <div><input type="hidden" name="delivery_otp_required" value="0"><label class="ex-field"><input
                            type="checkbox" name="delivery_otp_required" value="1" @checked(old('delivery_otp_required', $policy?->delivery_otp_required))>
                        Require customer OTP at delivery</label><input type="hidden" name="delivery_proof_required"
                        value="0"><label class="ex-field"><input type="checkbox" name="delivery_proof_required"
                            value="1" @checked(old('delivery_proof_required', $policy?->delivery_proof_required))> Require delivery photo and recipient
                        name</label>
                    <p class="ex-note">OTP requires your SMS service to be configured.</p>
                </div>
            </div><button class="g-btn g-btn-primary">Save rules</button>
    </form>@else<p class="ex-note">You have read access. Ask the owner for permission to change these rules.</p>
    @endif
</section>
