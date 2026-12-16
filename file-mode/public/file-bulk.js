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
})();
