(() => {
  const update = () => document.querySelectorAll('[data-care-events]').forEach(root => {
    root.querySelectorAll('[data-event-ends]').forEach(row => {
      const end=Number(row.dataset.eventEnds);if(!end||Date.now()<=end*1000)return;
      const archive=[...root.querySelectorAll('[data-event-archive]')].find(el=>el.dataset.eventArchive===row.dataset.eventCategory);
      if(!archive)return;
      const item=document.createElement('li');item.textContent=row.dataset.eventYear+' · '+row.dataset.eventTitle;
      archive.querySelector('ul').prepend(item);archive.hidden=false;row.remove();
    });
    root.querySelector('.care-events-empty').hidden=!!root.querySelector('[data-event-ends]');
  });
  update();setInterval(update,15000);window.addEventListener('focus',update);
})();
