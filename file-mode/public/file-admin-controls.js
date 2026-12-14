for (const select of document.querySelectorAll('[data-consent-provider]')) {
  const form = select.form;
  const groups = form.querySelectorAll('[data-consent-fields]');
  const sync = () => {
    for (const group of groups) group.hidden = group.dataset.consentFields !== select.value;
  };
  select.addEventListener('change', sync);
  sync();
}

for (const search of document.querySelectorAll('[data-user-search]')) {
  const list = document.querySelector('[data-user-list]');
  search.closest('label').hidden = false;
  search.addEventListener('input', () => {
    const query = search.value.trim().toLocaleLowerCase();
    let matches = 0;
    for (const row of list.querySelectorAll('[data-user-row]')) {
      row.hidden = !row.textContent.toLocaleLowerCase().includes(query);
      if (!row.hidden) matches++;
    }
    list.querySelector('[data-user-empty]').hidden = matches > 0;
  });
}

document.querySelector('[data-open-invitation]')?.addEventListener('click', event => {
  event.preventDefault();
  const invitation = document.getElementById('add-user');
  if (location.hash !== '#add-user') history.pushState(null, '', '#add-user');
  invitation.scrollIntoView({block:'start'});
  invitation.querySelector('[name=displayName]').focus({preventScroll:true});
});

for (const button of document.querySelectorAll('[data-copy-audio]')) {
  button.addEventListener('click', async () => {
    const item = button.closest('[data-audio-item]');
    const input = item.querySelector('input[readonly]');
    const status = item.querySelector('[role=status]');
    try {
      await navigator.clipboard.writeText(input.value);
      status.textContent = button.dataset.copySuccess;
    } catch {
      input.focus();
      input.select();
      status.textContent = button.dataset.copyFailure;
    }
  });
}
