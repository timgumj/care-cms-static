(() => {
  document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
  });
  document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-quick-edit]');
    if (toggle) {
      event.preventDefault();
      const row = document.getElementById(toggle.dataset.quickEdit);
      if (row) { row.hidden = !row.hidden; if (!row.hidden) row.querySelector('input[name=name]')?.focus(); }
    }
    const cancel = event.target.closest('[data-quick-cancel]');
    if (cancel) cancel.closest('tr').hidden = true;
  });
  const name = document.querySelector('[data-category-add] [name=name]');
  const slug = document.querySelector('[data-category-add] [name=slug]');
  if (name && slug) name.addEventListener('input', () => {
    if (slug.dataset.touched) return;
    slug.value = name.value.toLowerCase().normalize('NFKD').replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 60);
  });
  slug?.addEventListener('input', () => { slug.dataset.touched = '1'; });
})();
