<x-layouts::app title="Notifications">
    <div class="g-page">
        <div class="g-page-heading">
            <div>
                <p class="g-kicker">Stay in the loop</p>
                <h1>Notifications</h1>
                <p>Your orders, business updates and Growya alerts.</p>
            </div>
            <form method="POST" action="{{ route('growya.notifications.read-all') }}">@csrf @method('PATCH')<button
                    class="g-btn g-btn-primary" type="submit"><x-growya.icon name="check" />Mark all read</button>
            </form>
        </div>
        @if (session('success'))
            <div class="g-alert g-tone-green" role="status">{{ session('success') }}</div>
        @endif
        <nav class="g-filter-chips" aria-label="Notification filters"><a
                class="g-filter-chip {{ request('filter') !== 'unread' ? 'is-current' : '' }}"
                href="{{ route('growya.notifications.index') }}">All notifications</a><a
                class="g-filter-chip {{ request('filter') === 'unread' ? 'is-current' : '' }}"
                href="{{ route('growya.notifications.index', ['filter' => 'unread']) }}">Unread</a></nav>
        @include('notifications.push-controls')
        <section class="g-panel">
            <div class="g-panel-body">
                @forelse($items as $item)
                    @if ($item->notification)
                        <article class="g-row">
                            <div class="g-row-main" style="align-items:flex-start"><span
                                    class="g-icon-box {{ $item->opened_at ? 'g-tone-blue' : 'g-tone-green' }}"><x-growya.icon
                                        name="bell" /></span>
                                <div>
                                    <h2 class="g-row-title">{{ $item->notification->title }}
                                        @unless ($item->opened_at)
                                            <span class="g-badge g-tone-green">New</span>
                                        @endunless
                                    </h2>
                                    <p class="g-row-subtitle" style="font-size:12px;line-height:1.8;margin-top:7px">
                                        {{ $item->notification->message }}</p>
                                    <p class="g-row-subtitle" style="margin-top:8px">
                                        {{ $item->created_at?->format('d M Y, h:i A') }}</p>
                                </div>
                            </div>
                            <div class="g-actions">
                                <form method="POST" action="{{ route('growya.notifications.open', $item) }}">
                                    @csrf<button class="g-btn g-btn-secondary g-btn-small"
                                        type="submit">Open<x-growya.icon name="arrow-up-right" /></button></form>
                                @unless ($item->opened_at)
                                    <form method="POST" action="{{ route('growya.notifications.read', $item) }}">@csrf
                                        @method('PATCH')<button type="submit" class="g-link">Mark read</button></form>
                                @endunless
                            </div>
                        </article>
                    @endif @empty<x-growya.empty title="You’re all caught up"
                        description="New Growya notifications will appear here." icon="bell" />
                @endforelse
            </div>
        </section>{{ $items->withQueryString()->links('pagination.growya') }}
    </div>
</x-layouts::app>
