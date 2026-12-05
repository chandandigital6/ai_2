(() => {
  if (window.growyaPlacesLoaded) return;
  window.growyaPlacesLoaded = true;
  function init() {
    document.querySelectorAll('[data-place-search]').forEach(box => {
      if (box.dataset.initialized) return;
      box.dataset.initialized = '1';
      const form = box.closest('form');
      const query = box.querySelector('[data-place-query]');
      const status = box.querySelector('[data-place-status]');
      const results = box.querySelector('[data-place-results]');
      const find = box.querySelector('[data-place-find]');
      let selecting = false, timer, controller, revision = 0, sessionToken;
      const newSession = () => globalThis.crypto?.randomUUID?.() || undefined;
      function invalidate() {
        clearTimeout(timer); controller?.abort(); revision++;
      }
      async function get(url, params, signal) {
        const response = await fetch(url + '?' + new URLSearchParams(params), {
          credentials: 'same-origin', headers: {Accept: 'application/json'}, cache: 'no-store', signal
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Search is unavailable. Please try again.');
        return data.data;
      }
      async function select(place) {
        if (selecting) return;
        invalidate(); selecting = true; find.disabled = true; query.disabled = true;
        status.textContent = 'Loading business details…';
        try {
          const params = {place_id: place.place_id};
          if (sessionToken) params.session_token = sessionToken;
          const data = await get(box.dataset.detailsUrl, params);
          ['name', 'address', 'pincode', 'phone', 'website', 'google_place_id', 'latitude', 'longitude', 'country_id', 'state_id', 'city_id'].forEach(name => {
            const input = form.elements.namedItem(name);
            if (!input) return;
            input.value = data[name] ?? '';
            input.dispatchEvent(new Event('change', {bubbles: true}));
          });
          query.value = data.name || place.name;
          results.replaceChildren();
          status.textContent = data.location_match_complete
            ? 'Details filled. Check them before saving. Your WhatsApp, category and approval status have not been changed.'
            : 'Details filled. Please select the correct state and city manually before saving.';
        } catch (e) { status.textContent = e.message; }
        finally { selecting = false; find.disabled = false; query.disabled = false; sessionToken = undefined; }
      }
      async function search() {
        if (selecting) return;
        invalidate(); results.replaceChildren();
        if (query.value.trim().length < 3) { status.textContent = 'Enter at least 3 characters.'; return; }
        const version = revision;
        const value = query.value.trim();
        controller = new AbortController();
        sessionToken ||= newSession();
        status.textContent = 'Searching…';
        try {
          const params = {q: value};
          if (sessionToken && box.dataset.suggestUrl) params.session_token = sessionToken;
          const places = await get(box.dataset.suggestUrl || box.dataset.searchUrl, params, controller.signal);
          if (version !== revision || value !== query.value.trim() || !box.isConnected) return;
          for (const place of places) {
            const button = document.createElement('button');
            button.type = 'button'; button.className = 'block w-full rounded-xl border p-3 text-left';
            button.textContent = place.name + ' — ' + place.address;
            button.addEventListener('click', () => select(place)); results.append(button);
          }
          status.textContent = places.length ? 'Select your business below.' : 'No matches. Try adding your city, or enter details manually.';
        } catch (e) {
          if (e.name !== 'AbortError' && version === revision) status.textContent = e.message;
        }
      }
      find.addEventListener('click', search);
      query.addEventListener('input', () => {
        if (selecting) return;
        invalidate(); results.replaceChildren();
        if (query.value.trim().length < 3) { status.textContent = ''; sessionToken = undefined; return; }
        status.textContent = 'Searching…';
        timer = setTimeout(search, 400);
      });
      query.addEventListener('keydown', event => {
        if (event.key === 'Enter') { event.preventDefault(); search(); }
        if (event.key === 'Escape') { invalidate(); results.replaceChildren(); status.textContent = ''; }
        if (event.key === 'ArrowDown') { event.preventDefault(); results.firstElementChild?.focus(); }
      });
    });
  }
  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('livewire:navigated', init);
  init();
})();
