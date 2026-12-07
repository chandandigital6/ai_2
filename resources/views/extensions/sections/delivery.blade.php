<p class="ex-note mt-5">OTP {{ $data['policy']?->delivery_otp_required ? 'required' : 'optional' }} · Photo proof
    {{ $data['policy']?->delivery_proof_required ? 'required' : 'optional' }}. Verification expires after 30 minutes.</p>
@foreach ($data['orders'] as $order)
    <section class="ex-card">
        <div class="ex-row">
            <h2>{{ $order->order_number }}</h2><span
                class="ex-status">{{ $order->status }}</span><strong>{{ $order->customer_name }}</strong>
        </div>
        @if ($order->status === 'shipped' && $can('delivery.manage'))
            <div class="ex-grid">
                <div>
                    <form method="POST" action="{{ route('extensions.delivery.send', [$business, $order]) }}">@csrf<button
                            class="g-btn g-btn-secondary">Send customer OTP</button></form>
                    <form method="POST" action="{{ route('extensions.delivery.verify', [$business, $order]) }}">@csrf<label
                            class="ex-field">Customer OTP<input name="code" inputmode="numeric" pattern="[0-9]{6}"
                                maxlength="6" required autocomplete="one-time-code"></label><button
                            class="g-btn g-btn-primary">Verify OTP</button></form>
                </div>
                <form method="POST" enctype="multipart/form-data"
                    action="{{ route('extensions.delivery.upload', [$business, $order]) }}">@csrf<label
                        class="ex-field">Received by<input name="recipient_name" required maxlength="120"></label><label
                        class="ex-field">Delivery photo<input name="proof" type="file"
                            accept="image/jpeg,image/png,image/webp" required></label><button
                        class="g-btn g-btn-secondary">Save proof</button></form>
            </div>
            <form method="POST" action="{{ route('extensions.delivery.complete', [$business, $order]) }}">@csrf<button
                    class="g-btn g-btn-primary">Confirm delivered</button></form>
        @endif
        <a class="g-btn g-btn-secondary" href="{{ route('extensions.delivery.file', $order) }}">View saved proof</a>
    </section>
@endforeach {{ $data['orders']->withQueryString()->links('pagination.growya') }}
