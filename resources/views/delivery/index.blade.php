<x-layouts::app title="Delivery Dashboard">
    <div class="mx-auto max-w-6xl space-y-5 p-6">
        <h1 class="text-2xl font-bold">{{ $business->name }} — Delivery Management</h1>
        <div class="flex flex-wrap gap-3">
            @foreach (['all' => 'All', 'dispatch' => 'Pending Dispatch', 'transit' => 'In Transit', 'delivered' => 'Delivered'] as $key => $label)
                <a class="rounded border px-4 py-2 {{ $filter === $key ? 'bg-emerald-700 text-white' : '' }}"
                    href="{{ route('businesses.delivery.index', ['business' => $business, 'filter' => $key]) }}">{{ $label }}</a>
            @endforeach
        </div>
        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr>
                        <th class="p-3">Order</th>
                        <th class="p-3">Customer</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr class="border-t">
                            <td class="p-3">{{ $order->order_number }}</td>
                            <td class="p-3">{{ $order->customer_name }}</td>
                            <td class="p-3">{{ ucfirst($order->status) }}</td>
                            <td class="p-3"><a class="text-emerald-700 underline"
                                    href="{{ route('businesses.orders.delivery.show', [$business, $order]) }}">Manage
                                    Delivery</a></td>
                    </tr>@empty<tr>
                            <td colspan="4" class="p-6 text-center">No orders found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $orders->withQueryString()->links('pagination.growya') }}
    </div>
</x-layouts::app>
