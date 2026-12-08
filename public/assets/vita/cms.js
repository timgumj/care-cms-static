document.querySelectorAll('.vh-explorer').forEach((section) => {
  const images = Array.from(section.querySelectorAll('.vh-scene-image'));
  section.querySelectorAll('.vh-explorer-panel').forEach((panel, index) => {
    const showScene = () => images.forEach((image, position) => {
      image.classList.toggle('is-active', position === index);
    });
    panel.addEventListener('pointerenter', showScene);
    panel.addEventListener('focus', showScene);
  });
});

document.querySelectorAll('.vh-map-load').forEach((link) => {
  link.addEventListener('click', (event) => {
    if(!link.hasAttribute('data-care-map-consent'))return;
    const url = new URL(link.href);
    if (url.origin !== 'https://www.google.com' || url.pathname !== '/maps') return;
    event.preventDefault();
    const frame = document.createElement('iframe');
    frame.src = url.href;
    frame.title = link.textContent.trim();
    frame.referrerPolicy = 'no-referrer';
    frame.allowFullscreen = true;
    frame.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-popups');
    link.closest('.vh-map').replaceChildren(frame);
    frame.focus();
  });
});

document.querySelectorAll('.care-mobile-navigation').forEach((menu) => {
  menu.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !menu.open) return;
    menu.open = false;
    menu.querySelector('summary').focus();
  });
});

document.querySelectorAll('[data-vita-calendar]').forEach((calendar) => {
  const section = calendar.closest('.vh-calendar-section');
  const filters = section.querySelector('.booking-filters');
  const dateInput = filters.elements.date;
  const list = section.querySelector('[data-calendar-list]');
  const switcher = section.querySelector('.vh-view-switch');
  const grid = calendar.querySelector('[data-calendar-grid]');
  const locale = calendar.dataset.language === 'de' ? 'de-AT' : 'en-GB';
  const timeZone = section.dataset.timezone;
  const today = new Intl.DateTimeFormat('sv-SE', { timeZone }).format(new Date());
  const selected = calendar.dataset.date;
  const month = new Date((selected || today) + 'T12:00:00');
  if (Number.isNaN(month.getTime())) return;
  month.setDate(1);

  function showList(show) {
    list.hidden = !show;
    calendar.hidden = show;
    switcher.querySelectorAll('button').forEach((button) => {
      button.setAttribute('aria-pressed', String((button.dataset.calendarView === 'list') === show));
    });
  }

  function renderMonth() {
    calendar.querySelector('[data-month-label]').textContent = month.toLocaleDateString(locale, { month: 'long', year: 'numeric' });
    grid.replaceChildren();
    const start = (month.getDay() + 6) % 7;
    for (let index = 0; index < 42; index++) {
      const date = new Date(month.getFullYear(), month.getMonth(), 1 - start + index, 12);
      const key = date.toLocaleDateString('sv-SE');
      const outside = date.getMonth() !== month.getMonth();
      const button = document.createElement('button');
      button.type = 'button';
      button.textContent = date.getDate();
      button.disabled = outside || key < today;
      button.classList.toggle('is-outside', outside);
      button.setAttribute('aria-label', date.toLocaleDateString(locale, { dateStyle: 'full' }));
      button.setAttribute('aria-pressed', String(key === selected));
      if (key === today) button.setAttribute('aria-current', 'date');
      button.addEventListener('click', () => {
        dateInput.value = key;
        filters.requestSubmit();
      });
      grid.append(button);
    }
  }

  const weekdays = calendar.querySelector('[data-calendar-days]');
  for (let day = 1; day <= 7; day++) {
    const label = document.createElement('span');
    label.textContent = new Date(2024, 0, day, 12).toLocaleDateString(locale, { weekday: 'short' });
    weekdays.append(label);
  }
  switcher.querySelectorAll('button').forEach((button) => {
    button.addEventListener('click', () => showList(button.dataset.calendarView === 'list'));
  });
  calendar.querySelectorAll('[data-month-step]').forEach((button) => {
    button.addEventListener('click', () => {
      month.setMonth(month.getMonth() + Number(button.dataset.monthStep));
      renderMonth();
    });
  });
  switcher.hidden = false;
  showList(new URLSearchParams(location.search).has('date') || Boolean(section.querySelector('[role="alert"]')));
  renderMonth();
});
