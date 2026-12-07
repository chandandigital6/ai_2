<section class="ex-card">
    <h2>Gateway payment history</h2>
    <p class="ex-note">Orders become paid after server verification of a captured payment. An unknown or review state
        requires reconciliation before a new payment is attempted.</p>
    <div class="ex-scroll">
        <table class="ex-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Amount</th>
                    <th>Provider order</th>
                    <th>Status</th>
                    <th>Reconcile</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['payments'] as $p)
                    <tr>
                        <td>{{ $p->order_number }}</td>
                        <td>₹{{ number_format($p->amount_paise / 100, 2) }}</td>
                        <td>{{ $p->provider_order_id ?: 'Not confirmed' }}</td>
                        <td>{{ $p->status }}</td>
                        <td>
                            @if ($can('payments.manage'))
                                <form method="POST" action="{{ route('extensions.gateway.reconcile', $business) }}">
                                    @csrf<input type="hidden" name="gateway_payment_id" value="{{ $p->id }}"><label
                                        class="ex-field">Razorpay payment ID<input name="payment_id" required
                                            placeholder="pay_..."></label><button class="g-btn g-btn-secondary">Verify
                                        captured payment</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>{{ $data['payments']->withQueryString()->links('pagination.growya') }}
</section>
