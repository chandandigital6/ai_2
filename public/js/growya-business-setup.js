(() => {
  if (window.growyaBusinessSetupLoaded) return;
  window.growyaBusinessSetupLoaded = true;
  function init() {
    document.querySelectorAll('[data-setup-kyc]').forEach(box => {
      if (box.dataset.initialized) return;
      box.dataset.initialized = '1';
      const toggle = box.querySelector('[data-kyc-toggle]');
      const fields = box.querySelector('[data-kyc-fields]');
      const slots = [...box.querySelectorAll('[data-kyc-slot]')];
      function documentNames() {
        const used = new Set();
        for (const slot of slots) {
          const type = slot.querySelector('[data-kyc-type]');
          const file = slot.querySelector('[data-kyc-file]');
          file.name = `documents[${type.value}]`;
          type.setCustomValidity('');
          file.setCustomValidity('');
          if (file.files.length) {
            if (used.has(type.value)) type.setCustomValidity('Choose different document types.');
            if (file.files[0].size > 5 * 1024 * 1024) file.setCustomValidity('Maximum file size is 5 MB.');
            used.add(type.value);
          }
        }
      }
      function sync() {
        fields.disabled = !toggle.checked;
        box.querySelectorAll('[data-kyc-required]').forEach(input => input.required = toggle.checked);
        documentNames();
      }
      toggle.addEventListener('change', sync);
      slots.forEach(slot => slot.addEventListener('change', documentNames));
      box.querySelector('[data-kyc-skip]').addEventListener('click', () => {
        toggle.checked = false;
        slots.forEach(slot => slot.querySelector('[data-kyc-file]').value = '');
        sync();
      });
      sync();
    });
    document.querySelectorAll('[data-business-share]').forEach(box => {
      if (box.dataset.initialized) return;
      box.dataset.initialized = '1';
      const field = box.querySelector('[data-share-url]');
      const status = box.querySelector('[data-share-status]');
      box.querySelector('[data-copy-share]').addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(field.value); status.textContent = 'Link copied.'; }
        catch { field.focus(); field.select(); status.textContent = 'Select and copy the link above.'; }
      });
      box.querySelector('[data-share-business]').addEventListener('click', async () => {
        try {
          if (navigator.share) await navigator.share({title: 'Business on Groya', url: field.value});
          else { await navigator.clipboard.writeText(field.value); status.textContent = 'Link copied. You can share it now.'; }
        } catch (error) {
          if (error.name !== 'AbortError') { field.focus(); field.select(); status.textContent = 'Copy the link above to share it.'; }
        }
      });
    });
  }
  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('livewire:navigated', init);
  init();
})();
