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
      let busy = false;
      async function get(url, params) {
        const response = await fetch(url + '?' + new URLSearchParams(params), {
          credentials: 'same-origin', headers: {Accept: 'application/json'}, cache: 'no-store'
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Search is unavailable. Please try again.');
        return data.data;
      }
      async function select(place) {
        if (busy) return;
        busy = true; find.disabled = true;
        status.textContent = 'Loading business details…';
        try {
          const data = await get(box.dataset.detailsUrl, {place_id: place.place_id});
          ['name', 'address', 'pincode', 'phone', 'website', 'google_place_id', 'latitude', 'longitude', 'country_id', 'state_id', 'city_id'].forEach(name => {
            const input = form.elements.namedItem(name);
            if (!input) return;
            input.value = data[name] ?? '';
            input.dispatchEvent(new Event('change', {bubbles: true}));
          });
          results.replaceChildren();
          status.textContent = data.location_match_complete
            ? 'Details filled. Check them before saving. Your WhatsApp, category and approval status have not been changed.'
            : 'Details filled. Please select the correct state and city manually before saving.';
        } catch (e) { status.textContent = e.message; }
        finally { busy = false; find.disabled = false; }
      }
      async function search() {
        if (busy) return;
        if (query.value.trim().length < 3) { status.textContent = 'Enter at least 3 characters.'; return; }
        busy = true; find.disabled = true; results.replaceChildren(); status.textContent = 'Searching…';
        try {
          const places = await get(box.dataset.searchUrl, {q: query.value.trim()});
          for (const place of places) {
            const button = document.createElement('button');
            button.type = 'button'; button.className = 'block w-full rounded-xl border p-3 text-left';
            button.textContent = place.name + ' — ' + place.address;
            button.addEventListener('click', () => select(place)); results.append(button);
          }
          status.textContent = places.length ? 'Select your business below.' : 'No matches. Try adding your city, or enter details manually.';
        } catch (e) { status.textContent = e.message; }
        finally { busy = false; find.disabled = false; }
      }
      find.addEventListener('click', search);
      query.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); search(); } });
    });
  }
  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('livewire:navigated', init);
  init();
})();
