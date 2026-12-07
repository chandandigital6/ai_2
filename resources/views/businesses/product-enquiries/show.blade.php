<x-layouts::app title="Product Enquiry">
    <div class="max-w-4xl mx-auto p-6 space-y-6">@php($canEdit = app(\App\Services\BusinessAccessService::class)->can(auth()->user(), $business, 'products.update'))<a class="text-blue-600"
            href="{{ route('businesses.product-enquiries.index', $business) }}">← Enquiries</a>
        <h1 class="text-2xl font-bold">Enquiry #{{ $enquiry->id }}</h1>
        @if (session('success'))
            <div class="p-3 bg-green-100 rounded">{{ session('success') }}</div>
            @endif@if ($errors->any())
                <div class="p-3 bg-red-100 rounded">{{ $errors->first() }}</div>
            @endif
            <div class="rounded-xl border p-5 space-y-2">
                <p><strong>Name:</strong> {{ $enquiry->name }}</p>
                <p><strong>Phone:</strong> <a href="tel:{{ $enquiry->phone }}"
                        class="text-blue-600">{{ $enquiry->phone }}</a></p>
                <p><strong>Product:</strong> {{ $enquiry->product?->name ?? 'Removed product' }}</p>
                <p><strong>Quantity:</strong> {{ $enquiry->quantity ?? '—' }}</p>
                <p><strong>Message:</strong> {{ $enquiry->message ?? '—' }}</p>
                <p><strong>Status:</strong> {{ ucfirst($enquiry->status) }}</p>
            </div>
            @if ($canEdit)
                <form method="POST" action="{{ route('businesses.product-enquiries.status', [$business, $enquiry]) }}"
                    class="border rounded-xl p-5 space-y-3">@csrf @method('PATCH')<h2 class="font-semibold">Update
                        Status</h2><select name="status" class="border rounded p-2">
                        @foreach (['new', 'contacted', 'converted', 'closed'] as $s)
                            <option value="{{ $s }}" @selected($enquiry->status === $s)>{{ ucfirst($s) }}
                            </option>
                        @endforeach
                    </select>
                    <button class="bg-emerald-700 text-white rounded px-4 py-2">Save</button>
                </form>
                <form method="POST"
                    action="{{ route('businesses.product-enquiries.notes.store', [$business, $enquiry]) }}"
                    class="border rounded-xl p-5 space-y-3">@csrf<h2 class="font-semibold">Add Follow-up Note</h2>
                    <textarea required name="note" rows="3" maxlength="10000" class="border rounded p-3 w-full"
                        placeholder="Customer conversation..."></textarea><label class="block">Next Follow-up (optional)<input
                            type="datetime-local" name="follow_up_at" class="block border rounded p-2"></label><button
                        class="bg-emerald-700 text-white rounded px-4 py-2">Add Note</button>
                </form>
            @endif
            <div class="border rounded-xl p-5 space-y-4">
                <h2 class="font-bold">Notes History ({{ $notes->count() }})</h2>
                @forelse($notes as $n)
                    <div class="border-b pb-3">
                        <p class="text-sm text-slate-500">{{ $n->creator?->name ?? 'Former Staff' }} ·
                            {{ $n->created_at?->format('d M Y h:i A') }}</p>
                        <p class="whitespace-pre-wrap mt-2">{{ $n->note }}</p>
                        @if ($n->follow_up_at)
                            <p class="text-sm">Follow-up: {{ $n->follow_up_at->format('d M Y h:i A') }} ·
                                {{ $n->completed_at ? 'Completed' : ($n->follow_up_at->isPast() ? 'Overdue' : 'Pending') }}</p>
                            @if (!$n->completed_at && $canEdit)
                                <form method="POST"
                                    action="{{ route('businesses.product-enquiries.notes.complete', [$business, $enquiry, $n]) }}">
                                    @csrf @method('PATCH')<button class="text-green-700 underline">Mark
                                        completed</button></form>
                            @endif
                        @endif
                    </div>
                @empty<p>No notes yet.</p>
                @endforelse
            </div>
    </div>
</x-layouts::app>
