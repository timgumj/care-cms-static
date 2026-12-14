document.addEventListener('submit', (event) => {
  const message = event.target.dataset?.confirm;
  if (message && !confirm(message)) event.preventDefault();
});

document.addEventListener('click', async (event) => {
  const button = event.target.closest('[data-copy-target]');
  if (!button) return;
  const field = document.getElementById(button.dataset.copyTarget);
  if (!field) return;
  const label = Array.from(button.childNodes, (node) => node.cloneNode(true));
  let copied = false;
  try { await navigator.clipboard.writeText(field.value); copied = true; }
  catch {
    const details = field.closest('details');
    if (details) details.open = true;
    field.focus();
    field.select();
    try { copied = document.execCommand('copy'); } catch { copied = false; }
  }
  button.textContent = copied ? (button.dataset.copySuccess || '✓') : (button.dataset.copyError || 'Copy failed');
  setTimeout(() => { button.replaceChildren(...label); }, copied ? 1500 : 4000);
});
