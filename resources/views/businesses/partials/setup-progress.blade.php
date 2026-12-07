@if (!empty($setup))
    <section class="g-panel" aria-label="Business setup progress">
        <div class="g-panel-head">
            <div>
                <p class="g-kicker">Business setup</p>
                <h2>{{ $business->name }} · {{ $setup['percent'] }}% complete</h2>
                <p>{{ $setup['completed'] }} of {{ $setup['total'] }} steps complete · {{ $setup['pending'] }} pending
                </p>
            </div><x-growya.status :value="$setup['approval_status']" />
        </div>
        <div class="g-panel-body space-y-5">
            <progress value="{{ $setup['completed'] }}" max="{{ $setup['total'] }}" aria-label="Setup completion"
                class="w-full" style="height:14px;accent-color:#147d64"></progress>
            <p class="text-sm g-muted">This is your setup checklist. Optional steps can be completed later. Business
                approval and KYC review are separate; completing this checklist does not approve your showroom.</p>
            @if ($setup['approval_status'] === 'pending')
                <div class="g-alert g-tone-amber" role="status">Super Admin approval pending. You can prepare your
                    profile, documents, products, services and photos while you wait.</div>
            @elseif($setup['approval_status'] === 'rejected')
                <div class="g-alert g-tone-amber" role="status">Update your application details to resubmit for review.
                    Catalogue setup becomes available again while the application is pending.</div>
            @endif
            @if ($setup['listing_status'] !== 'active')
                <p class="text-sm g-muted">This business is inactive. Some setup actions are unavailable until it is
                    activated.</p>
            @endif
            @if ($compact ?? false)
                <details>
                    <summary class="g-link cursor-pointer">View checklist &amp; continue setup</summary>
                    <div class="mt-4">
            @endif
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($setup['items'] as $step)
                    <div class="rounded-xl border p-4 space-y-3 dark:border-zinc-700">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-semibold">{{ $step['label'] }}</h3>
                            <span
                                class="text-xs font-semibold {{ $step['done'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">{{ $step['done'] ? 'Complete' : 'Pending' }}{{ $step['optional'] ? ' · Optional' : '' }}</span>
                        </div>
                        <p class="text-sm g-muted">{{ $step['detail'] }}</p>
                        <div class="flex flex-wrap gap-3">
                            @forelse($step['actions'] as $action)
                                <a class="g-link" href="{{ $action['url'] }}">{{ $action['label'] }}<x-growya.icon
                                        name="arrow-up-right" /></a>
                            @empty<p class="text-xs g-muted">Currently unavailable for this business status.</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($compact ?? false)
        </div>
        </details>
@endif
<div class="g-actions"><a class="g-btn g-btn-secondary" href="{{ route('businesses.show', $business) }}">Business
        overview</a>
    @if (app(\App\Services\BusinessAccessService::class)->can(auth()->user(), $business, 'staff.manage'))
        <a class="g-link" href="{{ route('businesses.staff.index', $business) }}">Manage staff</a>
    @endif
</div>
</div>
</section>
@endif
