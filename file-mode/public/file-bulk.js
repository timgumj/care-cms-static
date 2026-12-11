(() => {
  const rows = () => [...document.querySelectorAll('[data-bulk-row]')];
  const alls = () => [...document.querySelectorAll('[data-bulk-all]')];
  const sync = () => {
    const list = rows(), checked = list.filter((box) => box.checked).length;
    alls().forEach((box) => {
      box.checked = list.length > 0 && checked === list.length;
      box.indeterminate = checked > 0 && checked < list.length;
    });
  };
  document.addEventListener('change', (event) => {
    if (event.target.matches('[data-bulk-all]')) {
      rows().forEach((box) => { box.checked = event.target.checked; });
      sync();
    } else if (event.target.matches('[data-bulk-row]')) sync();
  });
  document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
  });
  const form = document.querySelector('[data-bulk-form]');
  if (!form) return;
  form.addEventListener('submit', (event) => {
    const apply = event.submitter && event.submitter.value;
    const action = apply && form.ownerDocument.querySelector(`[name="bulk_${apply}"]`)?.value;
    form.querySelectorAll('[data-bulk-confirmed]').forEach((input) => input.remove());
    if (action === 'trash' && rows().some(box => box.checked) && !window.confirm(form.dataset.confirmTrash || 'Move the selected items to Trash? You can restore them later.')) { event.preventDefault(); return; }
    if (action === 'purge' || action === 'delete') {
      if (!window.confirm(form.dataset.confirmPurge || 'Permanently delete the selected items?')) { event.preventDefault(); return; }
      const input = document.createElement('input');
      input.type = 'hidden'; input.name = 'confirmed'; input.value = '1'; input.dataset.bulkConfirmed = '';
      form.append(input);
    }
  });
})();
