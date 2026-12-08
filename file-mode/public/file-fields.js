(() => {
  const box = document.querySelector('[data-post-fields]');
  const select = document.querySelector('select[name="Entry[category]"]');
  if (!box || !select) return;
  const sync = () => {
    let shown = 0;
    box.querySelectorAll('[data-field-scope]').forEach((item) => {
      const scope = JSON.parse(item.dataset.fieldScope || '[]');
      const visible = scope.length === 0 || scope.includes(select.value);
      item.hidden = !visible;
      item.querySelectorAll('input,select,textarea').forEach((control) => { control.disabled = !visible; });
      if (visible) shown++;
    });
    box.hidden = shown === 0;
  };
  select.addEventListener('change', sync);
  sync();
})();
