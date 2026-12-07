{{-- Real same-origin GET links: work without Livewire JavaScript and behind HTTPS proxies. --}}
@if ($paginator->hasPages())
    @php
        $pageHref = static function ($url) {
            if (!$url) {
                return '#';
            }
            $parts = parse_url($url);
            return ($parts['path'] ?? '/') .
                (isset($parts['query']) ? '?' . $parts['query'] : '') .
                (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
        };
        $linkStyle =
            'display:inline-flex;align-items:center;justify-content:center;min-width:40px;padding:8px 12px;border:1px solid #9ca3af;border-radius:8px;text-decoration:none;position:relative;z-index:1';
    @endphp
    <nav aria-label="Pagination" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:20px 0">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" style="{{ $linkStyle }};opacity:.5">Previous</span>
        @else
            <a href="{{ $pageHref($paginator->previousPageUrl()) }}" rel="prev"
                style="{{ $linkStyle }}">Previous</a>
        @endif
        @if (method_exists($paginator, 'lastPage'))
            @php
                $lastShown = 0;
                $near = min($paginator->lastPage(), max(1, $paginator->currentPage()));
                $pages = array_values(
                    array_unique(
                        array_filter(
                            array_merge(
                                [1, $paginator->lastPage()],
                                range(max(1, $near - 2), min($paginator->lastPage(), $near + 2)),
                            ),
                            fn($p) => $p >= 1 && $p <= $paginator->lastPage(),
                        ),
                    ),
                );
                sort($pages);
            @endphp
            @foreach ($pages as $page)
                @if ($page === 1 || $page === $paginator->lastPage() || abs($page - $paginator->currentPage()) <= 2)
                    @if ($lastShown && $page > $lastShown + 1)
                        <span aria-hidden="true">…</span>
                    @endif
                    @if ($page === $paginator->currentPage())
                        <span aria-current="page"
                            style="{{ $linkStyle }};background:#1d4ed8;color:white">{{ $page }}</span>
                    @else
                        <a href="{{ $pageHref($paginator->url($page)) }}" aria-label="Page {{ $page }}"
                            style="{{ $linkStyle }}">{{ $page }}</a>
                    @endif
                    @php $lastShown = $page; @endphp
                @endif
            @endforeach
            <span style="font-size:13px">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of
                {{ $paginator->total() }}</span>
        @endif
        @if ($paginator->hasMorePages())
            <a href="{{ $pageHref($paginator->nextPageUrl()) }}" rel="next" style="{{ $linkStyle }}">Next</a>
        @else
            <span aria-disabled="true" style="{{ $linkStyle }};opacity:.5">Next</span>
        @endif
    </nav>
@endif
