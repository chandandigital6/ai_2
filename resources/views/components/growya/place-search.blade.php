@if (config('google_places.enabled') && config('google_places.key'))
    <div data-place-search data-suggest-url="{{ route('places.suggest', [], false) }}"
        data-search-url="{{ route('places.search', [], false) }}"
        data-details-url="{{ route('places.details', [], false) }}"
        class="space-y-3 rounded-xl border border-zinc-300 p-4 dark:border-zinc-700">
        <label class="block text-sm font-semibold">Find your business on Google Maps
            <input data-place-query type="search" autocomplete="off" aria-label="Search Google businesses" maxlength="200"
                placeholder="Business name and city, e.g. Real Victory Groups Kanpur"
                class="mt-2 w-full rounded-xl border px-3 py-2 dark:bg-zinc-900">
        </label>
        <button data-place-find type="button" class="rounded-xl bg-blue-700 px-4 py-2 text-white">Search
            businesses</button>
        <p class="text-xs text-zinc-500">Type at least 3 characters for suggestions.</p>
        <p data-place-status role="status" aria-live="polite" class="text-sm"></p>
        <div data-place-results class="space-y-2"></div>
        <p class="text-xs text-zinc-500">Google Maps · Select your listing, then review the filled details before
            saving. Missing details can be entered manually. Selecting a listing does not verify ownership.</p>
    </div>
    <script src="{{ asset('js/growya-places.js') . '?v=20261205-2' }}" data-navigate-once defer></script>
@endif
