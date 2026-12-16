(() => {
  const root = document.querySelector('[data-media-library]');
  if (!root) return;

  const get = selector => root.querySelector(selector);
  const en = root.dataset.uiLocale.startsWith('en');
  const label = (english, german) => globalThis.CareAdminI18n?.text(english,german) ?? (en ? english : german);
  const failed = label('The operation failed. Please try again.', 'Der Vorgang ist fehlgeschlagen. Bitte erneut versuchen.');
  const grid = get('[data-media-grid]');
  const more = get('[data-media-more]');
  const status = get('[data-media-status]');
  const search = get('[data-media-search]');
  const type = get('[data-media-type]');
  const date = get('[data-media-date]');
  const size = get('[data-media-size]');
  const dimensions = get('[data-media-dimensions]');
  const upload = get('[data-media-upload]');
  const details = get('[data-media-details]');
  const form = get('[data-media-details-form]');
  const variant = get('[data-media-variant]');
  const detailStatus = get('[data-detail-status]');
  const preview = get('[data-media-preview]');
  const selected = new Set();
  const formatter = new Intl.DateTimeFormat(root.dataset.uiLocale, {dateStyle:'medium'});
  const monthFormatter = new Intl.DateTimeFormat(root.dataset.uiLocale, {month:'long', year:'numeric'});
  const number = new Intl.NumberFormat(root.dataset.uiLocale, {maximumFractionDigits:1});
  const typeLabels = {image:label('Image','Bild'), video:'Video', pdf:'PDF', spreadsheet:label('Spreadsheet','Tabelle')};
  let files = [];
  let shown = [];
  let limit = 60;
  let bulk = false;
  let busy = false;
  let active = null;
  let savedFields = '';
  let needsRefresh = false;
  let mode = root.dataset.picker === 'true' ? 'grid' : 'list';
  try { const saved = localStorage.getItem('care-media-view'); if (saved === 'grid' || saved === 'list') mode = saved; } catch {}

  const title = file => file.metadata?.title || file.name;
  const month = file => {
    const value = new Date(file.date * 1000);
    return value.getFullYear() + '-' + String(value.getMonth() + 1).padStart(2, '0');
  };
  const fileSize = bytes => bytes >= 1024 * 1024 ? number.format(bytes / (1024 * 1024)) + ' MB' : number.format(bytes / 1024) + ' KB';
  const pixelSize = file => file.width && file.height ? file.width + ' × ' + file.height + ' px' : '';
  const downloadUrl = (file, options = {}) => root.dataset.downloadUrl + '?' + new URLSearchParams({src:file.src, ...options});
  const imageUrl = file => file.src.split('/').map(encodeURIComponent).join('/');
  const localeControl=get('[data-content-locale]'),detailLocale=get('[data-detail-locale]');
  let contentLocale=localeControl?.value||form.elements.locale?.value||'en-AT';
  const fields = () => JSON.stringify(Object.fromEntries(new FormData(form)));
  const tokenHeaders = {'X-CSRF-Token':root.dataset.token, Accept:'application/json'};

  function symbol(name) {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    const use = document.createElementNS(ns, 'use');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('class', 'studio-icon');
    use.setAttribute('href', '/assets/admin-icons.svg?v=5#' + name);
    svg.append(use);
    return svg;
  }

  function fileMark(file) {
    const mark = document.createElement('div');
    mark.className = 'media-file-mark';
    const extension = document.createElement('span');
    extension.textContent = file.name.split('.').pop().toUpperCase();
    mark.append(symbol(file.type === 'video' ? 'video' : 'file'), extension);
    return mark;
  }

  function thumbnail(file) {
    if (file.type !== 'image') return fileMark(file);
    const img = document.createElement('img');
    img.src = file.thumbnail || imageUrl(file);
    img.alt = '';
    img.loading = 'lazy';
    img.decoding = 'async';
    return img;
  }

  function refreshBulk() {
    get('[data-bulk-controls]').hidden = !bulk && selected.size === 0;
    for (const checkbox of grid.querySelectorAll('[data-file-select]')) {
      checkbox.checked = selected.has(checkbox.dataset.fileSelect);
      checkbox.disabled = busy || (!checkbox.checked && selected.size >= 50);
      checkbox.closest('tr').classList.toggle('is-selected', checkbox.checked);
    }
    get('[data-selection-count]').textContent = selected.size+' '+label('selected','ausgewählt');
    get('[data-select-visible]').disabled = busy || !shown.length;
    const selectedFiles = files.filter(file => selected.has(file.src));
    for (const button of root.querySelectorAll('[data-operation]')) {
      const operation = button.dataset.operation;
      const allowed = operation === 'optimize'
        ? selectedFiles.length <= 50 && selectedFiles.every(file => file.type === 'image')
        : selectedFiles.length <= 50 && (operation !== 'delete' || selectedFiles.every(file => file.removable));
      button.disabled = busy || selectedFiles.length === 0 || !allowed;
      button.title = allowed ? '' : operation === 'optimize'
        ? label('Select up to 50 images.', 'Bis zu 50 Bilder auswählen.')
        : label('Select uploaded files to delete.', 'Zum Löschen hochgeladene Dateien auswählen.');
    }
  }

  function applyFilters() {
    const term = search.value.trim().toLocaleLowerCase();
    return files.filter(file => {
      if (type.value && file.type !== type.value) return false;
      if (date.value && month(file) !== date.value) return false;
      const band = file.bytes < 500 * 1024 ? 'small' : file.bytes <= 2 * 1024 * 1024 ? 'medium' : 'large';
      if (size.value && band !== size.value) return false;
      const edge = Math.max(file.width || 0, file.height || 0);
      if (dimensions.value && (file.type !== 'image' || (edge >= 1920 ? 'over' : 'under') !== dimensions.value)) return false;
      return [file.name, file.metadata?.title, file.metadata?.alt_text].some(value => value?.toLocaleLowerCase().includes(term));
    });
  }

  function render() {
    shown = applyFilters();
    grid.classList.toggle('media-list', mode === 'list');
    grid.classList.toggle('media-selecting', bulk);
    for (const button of root.querySelectorAll('[data-view]')) button.setAttribute('aria-pressed', String(button.dataset.view === mode));
    grid.replaceChildren();
    const count=get('[data-media-count]');if(count)count.textContent=shown.length+' '+label('items','Dateien')+(shown.length>limit?' · '+label('Showing','Angezeigt')+' '+limit:'');
    let target=grid;
    if(mode==='list'){
      const table=document.createElement('table');table.className='media-file-table care-data-table';table.setAttribute('aria-label',label('Media files','Mediendateien'));
      const thead=document.createElement('thead'),row=document.createElement('tr');
      const selectionHeading=document.createElement('th');selectionHeading.scope='col';selectionHeading.className='media-checkbox-cell';selectionHeading.setAttribute('aria-label',label('Selection','Auswahl'));row.append(selectionHeading);
      for(const text of [label('File','Datei'),label('Type','Typ'),label('Size','Größe'),label('Dimensions','Abmessungen'),label('Date','Datum')]){const th=document.createElement('th');th.scope='col';th.textContent=text;row.append(th);}
      thead.append(row);target=document.createElement('tbody');table.append(thead,target);grid.append(table);
    }
    for (const file of shown.slice(0, limit)) {
      const card = document.createElement(mode==='list'?'tr':'div');
      card.className = 'media-item';
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'media-tile';
      button.dataset.source = file.src;
      if (bulk && mode !== 'list') {
        button.setAttribute('aria-pressed', String(selected.has(file.src)));
        const selection = document.createElement('span');
        selection.className = 'media-selection-mark';
        selection.append(symbol('check'));
        button.append(selection);
      }
      const visual = document.createElement('div');
      visual.className = 'media-thumb';
      visual.append(thumbnail(file));
      const name = document.createElement('strong');
      name.className = 'media-name';
      name.textContent = title(file);
      button.title=title(file);button.setAttribute('aria-label',label('Open details: ','Details öffnen: ')+title(file));
      const meta = document.createElement('span');
      meta.className = 'media-row-info';
      meta.textContent = [typeLabels[file.type], fileSize(file.bytes), formatter.format(file.date * 1000)].join(' · ');
      if(mode==='list'){
        const summary=document.createElement('span');summary.className='media-file-summary';summary.append(name);
        if(title(file)!==file.name){const filename=document.createElement('small');filename.className='media-file-name';filename.textContent=file.name;summary.append(filename);}
        button.append(visual,summary);
      }else button.append(visual,name,meta);
      button.addEventListener('click', () => {
        if (!bulk || mode === 'list') {
          openDetails(file);
          return;
        }
        if (selected.has(file.src)) selected.delete(file.src);
        else if (selected.size < 50) selected.add(file.src);
        button.setAttribute('aria-pressed', String(selected.has(file.src)));card.classList.toggle('is-selected',selected.has(file.src));
        refreshBulk();
      });
      if(mode==='list'){
        const selectionCell=document.createElement('td');selectionCell.className='media-checkbox-cell';
        const checkbox=document.createElement('input');checkbox.type='checkbox';checkbox.dataset.fileSelect=file.src;checkbox.setAttribute('aria-label',label('Select: ','Auswählen: ')+title(file));
        checkbox.addEventListener('change',()=>{if(checkbox.checked&&selected.size<50)selected.add(file.src);else selected.delete(file.src);refreshBulk();});
        selectionCell.append(checkbox);card.append(selectionCell);
        const cell=document.createElement('td'),entry=document.createElement('div'),actions=document.createElement('nav');
        entry.className='media-list-entry';actions.className='media-file-actions care-row-actions';actions.setAttribute('aria-label',label('File actions: ','Dateiaktionen: ')+title(file));
        const detailButton=document.createElement('button');detailButton.type='button';detailButton.textContent=label('View details','Details ansehen');detailButton.addEventListener('click',()=>openDetails(file));actions.append(detailButton);
        if(file.type==='image'){
          const url=new URL(imageUrl(file),location.origin).href;
          const view=document.createElement('a');view.href=url;view.target='_blank';view.rel='noopener noreferrer';view.textContent=label('View image','Bild ansehen');actions.append(view);
          const copy=document.createElement('button');copy.type='button';copy.textContent=label('Copy URL','URL kopieren');copy.addEventListener('click',async()=>{
            try{await navigator.clipboard.writeText(url);status.textContent=label('URL copied.','URL kopiert.');}
            catch{status.textContent=label('Copy failed. Copy this URL: ','Kopieren fehlgeschlagen. Kopieren Sie diese URL: ')+url;}
          });actions.append(copy);
        }
        entry.append(button,actions);cell.append(entry);card.append(cell);
        for(const text of [typeLabels[file.type]||file.mime,fileSize(file.bytes),pixelSize(file)||'—',formatter.format(file.date*1000)]){const td=document.createElement('td');td.textContent=text;card.append(td);}
      }else card.append(button);
      card.classList.toggle('is-selected',selected.has(file.src));target.append(card);
    }
    if (!shown.length) {
      const empty = document.createElement('p');
      empty.className = 'media-empty';
      empty.textContent = label('No files match these filters.', 'Keine Dateien passen zu diesen Filtern.');
      grid.append(empty);
    }
    more.hidden = shown.length <= limit;
    refreshBulk();
  }

  const uploadInput=root.querySelector('input[type=file][multiple]');
  const uploadStatus=get('[data-upload-status]');
  if(uploadInput)uploadInput.addEventListener('change',()=>{const count=uploadInput.files.length;uploadStatus.textContent=count?count+' '+label(count===1?'file selected.':'files selected.',count===1?'Datei ausgewählt.':'Dateien ausgewählt.'):'';});

  async function load() {
    const response = await fetch(root.dataset.listUrl+'?locale='+encodeURIComponent(contentLocale), {headers:{Accept:'application/json'}});
    if (!response.ok) throw new Error(failed);
    files = (await response.json()).data;
    const current = date.value;
    const months = new Map(files.map(file => [month(file), monthFormatter.format(file.date * 1000)]));
    date.options.length = 1;
    for (const [key, value] of months) date.add(new Option(value, key));
    date.value = months.has(current) ? current : '';
    const available = new Set(files.map(file => file.src));
    for (const src of selected) if (!available.has(src)) selected.delete(src);
    render();
  }

  function openDetails(file) {
    active = file;
    detailStatus.textContent = '';
    preview.replaceChildren();
    if (file.type === 'image') {
      const img = thumbnail(file);
      img.src=imageUrl(file);
      img.loading = 'eager';
      img.alt = file.metadata?.alt_text || title(file);
      preview.append(img);
    } else if (file.type === 'video') {
      const video = document.createElement('video');
      video.controls = true;
      video.preload = 'metadata';
      video.src = downloadUrl(file, {preview:'1'});
      preview.append(video);
    } else {
      preview.append(fileMark(file));
    }
    const info = get('[data-media-file-info]');
    info.replaceChildren();
    for (const [key, value] of [
      [label('File name', 'Dateiname'), file.name],
      [label('File type', 'Dateityp'), file.mime],
      [label('File size', 'Dateigröße'), fileSize(file.bytes)],
      [label('File date', 'Dateidatum'), formatter.format(file.date * 1000)],
      [label('Dimensions', 'Abmessungen'), pixelSize(file)]
    ]) {
      if (!value) continue;
      const dt = document.createElement('dt');
      const dd = document.createElement('dd');
      dt.textContent = key;
      dd.textContent = value;
      const item = document.createElement('div');
      item.append(dt, dd);
      info.append(item);
    }
    form.elements.locale.value=contentLocale;if(detailLocale)detailLocale.value=contentLocale;
    for (const name of ['alt_text', 'title', 'caption', 'description']) form.elements[name].value = file.metadata?.[name] || '';
    savedFields = fields();
    for (const element of root.querySelectorAll('[data-image-field], [data-public-url], [data-media-optimize]')) element.hidden = file.type !== 'image';
    get('#media-public-url').value = file.type === 'image' ? new URL(imageUrl(file), location.origin).href : '';
    get('[data-detail-download]').href = downloadUrl(file);
    const remove = get('[data-detail-delete]');
    if (remove) { remove.hidden=false;remove.disabled=!file.removable; }
    const protectedNote=get('[data-media-protected]');if(protectedNote)protectedNote.hidden=Boolean(file.removable);
    const select=get('[data-media-select]');if(select)select.hidden=file.type!=='image';
    syncDetailNavigation();
    if (!details.open) details.showModal();
    details.scrollTop=0;const inspector=get('.media-inspector');if(inspector)inspector.scrollTop=0;
  }

  function syncDetailNavigation() {
    const index = shown.findIndex(file => file.src === active?.src);
    get('[data-detail-step="-1"]').disabled = index <= 0;
    get('[data-detail-step="1"]').disabled = index < 0 || index >= shown.length - 1;
  }

  async function canLeaveDetails() {
    return !busy && (savedFields === fields() || await globalThis.CareConfirm(label('Discard unsaved file details?', 'Ungespeicherte Dateidetails verwerfen?')));
  }

  function setBusy(value) {
    busy = value;
    for (const control of details.querySelectorAll('button, input, textarea, select')) {
      if (value) {
        control.dataset.wasDisabled = String(control.disabled);
        control.disabled = true;
      } else {
        control.disabled = control.dataset.wasDisabled === 'true';
        delete control.dataset.wasDisabled;
      }
    }
    refreshBulk();
  }

  async function runOperation(operation, sources) {
    const requestBody = new URLSearchParams({operation});
    for (const src of sources) requestBody.append('sources[]', src);
    const response = await fetch(root.dataset.bulkUrl, {
      method:'POST', headers:tokenHeaders, body:requestBody
    });
    if (response.ok && operation === 'download' && response.headers.get('Content-Type')?.includes('application/zip')) {
      const url = URL.createObjectURL(await response.blob());
      const link = document.createElement('a');
      link.href = url;
      link.download = 'care-media.zip';
      link.click();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
      return [];
    }
    const payload = await response.json();
    if (!response.ok) throw new Error(payload.error || failed);
    return payload.results || [];
  }

  async function bulkAction(operation, sources) {
    if (busy) return;
    if (operation === 'delete' && !await globalThis.CareConfirm(label('Permanently delete the selected files?', 'Ausgewählte Dateien endgültig löschen?'))) return;
    if (operation === 'optimize' && !await globalThis.CareConfirm(label('Create WebP versions and update the published website? WebP, SVG and GIF files are skipped.', 'WebP-Versionen erstellen und die veröffentlichte Website aktualisieren? WebP-, SVG- und GIF-Dateien werden übersprungen.'))) return;
    setBusy(true);
    const feedback = details.open ? detailStatus : status;
    feedback.textContent = label('Working…', 'Wird verarbeitet …');
    try {
      const results=[];
      const batchSize=operation==='optimize'?10:sources.length;
      for(let i=0;i<sources.length;i+=batchSize){
        feedback.textContent=label('Processing files ','Dateien werden verarbeitet ')+Math.min(i+batchSize,sources.length)+' / '+sources.length;
        results.push(...await runOperation(operation,sources.slice(i,i+batchSize)));
      }
      const errors = results.filter(result => !result.ok);
      if (operation === 'delete' && results.some(result => result.ok) && details.open) details.close();
      if (operation !== 'download') await load();
      const skipped=results.filter(result=>result.skipped).length;
      const updated = results.length - errors.length - skipped;
      const success = operation === 'optimize'
        ? updated+' '+label('images optimized and website references updated.','Bilder optimiert und Website-Verweise aktualisiert.') + (skipped?' '+skipped+' '+label('WebP, SVG or animated files kept unchanged.','WebP-, SVG- oder animierte Dateien unverändert belassen.'):'')
        : updated+' '+label('files deleted.','Dateien gelöscht.');
      const message = errors.length ? [success, ...new Set(errors.map(result => result.error))].join(' ') : success;
      (details.open ? detailStatus : status).textContent = operation === 'download' ? label('ZIP download started.', 'ZIP-Download gestartet.') : message;
    } catch (error) { feedback.textContent = error.message || failed; }
    finally { setBusy(false); }
  }

  for (const filter of [search, type, date, size, dimensions]) {
    filter.addEventListener(filter === search ? 'input' : 'change', () => {
      limit = 60;
      selected.clear();
      render();
    });
  }
  for (const button of root.querySelectorAll('[data-view]')) {
    button.addEventListener('click', () => {
      mode = button.dataset.view;
      try { localStorage.setItem('care-media-view', mode); } catch {}
      render();
    });
  }
  more.addEventListener('click', () => { limit += 60; render(); });
  get('[data-bulk-toggle]').addEventListener('click', event => {
    bulk = !bulk;
    selected.clear();
    event.currentTarget.setAttribute('aria-pressed', String(bulk));
    get('[data-bulk-controls]').hidden = !bulk;
    render();
  });
  get('[data-select-visible]').addEventListener('click', () => {
    for (const file of shown.slice(0, Math.min(limit, 50))) selected.add(file.src);
    render();
  });
  for (const button of root.querySelectorAll('[data-operation]')) {
    button.addEventListener('click', () => bulkAction(button.dataset.operation, [...selected]));
  }
  get('[data-detail-delete]')?.addEventListener('click', () => bulkAction('delete', [active.src]));
  get('[data-media-select]')?.addEventListener('click',async()=>{
    if(active?.type==='image'&&await canLeaveDetails()&&window.parent!==window)window.parent.postMessage({type:'care:media-select',source:active.src},location.origin);
  });
  for (const button of root.querySelectorAll('[data-detail-step]')) {
    button.addEventListener('click', async () => {
      const current = shown.findIndex(file => file.src === active?.src);
      const next = current < 0 ? null : shown[current + Number(button.dataset.detailStep)];
      if (next && await canLeaveDetails()) openDetails(next);
    });
  }
  details.addEventListener('cancel', async event => { event.preventDefault();if(await canLeaveDetails())details.close(); });
  get('[data-media-details-close]').addEventListener('click', async () => { if (await canLeaveDetails()) details.close(); });
  details.addEventListener('close', () => {
    preview.replaceChildren();
    if (needsRefresh) render();
    needsRefresh = false;
    [...grid.querySelectorAll('[data-source]')].find(button => button.dataset.source === active?.src)?.focus({preventScroll:true});
  });
  async function changeContentLocale(control){
    const next=control.value;if(!await canLeaveDetails()){control.value=contentLocale;return;}
    const src=active?.src;contentLocale=next;localeControl.value=next;detailLocale.value=next;
    try{await load();if(details.open&&src){const file=files.find(f=>f.src===src);if(file)openDetails(file);}}catch{status.textContent=failed;}
  }
  localeControl?.addEventListener('change',()=>changeContentLocale(localeControl));
  detailLocale?.addEventListener('change',()=>changeContentLocale(detailLocale));
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const body = fields();
    setBusy(true);
    try {
      const response = await fetch(root.dataset.detailsUrl, {
        method:'POST', headers:{...tokenHeaders, 'Content-Type':'application/json'},
        body:JSON.stringify({...JSON.parse(body), src:active.src})
      });
      if (!response.ok) throw new Error(failed);
      active.metadata = (await response.json()).data;
      savedFields = body;
      needsRefresh = true;
      detailStatus.textContent = label('File details saved.', 'Dateidetails gespeichert.');
    } catch { detailStatus.textContent = failed; }
    finally { setBusy(false); }
  });
  get('[data-copy-url]').addEventListener('click', async () => {
    const input = get('#media-public-url');
    try {
      await navigator.clipboard.writeText(input.value);
      detailStatus.textContent = label('URL copied.', 'URL kopiert.');
    } catch { input.focus(); input.select(); detailStatus.textContent = label('Copy failed. Select and copy the URL.', 'Kopieren fehlgeschlagen. Markieren und kopieren Sie die URL.'); }
  });
  variant.addEventListener('submit', async event => {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(variant));
    setBusy(true);
    try {
      const response = await fetch(variant.dataset.url, {
        method:'POST', headers:{...tokenHeaders, 'Content-Type':'application/json'},
        body:JSON.stringify({...values, source:active.src, width:Number(values.width), quality:Number(values.quality)})
      });
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.error || failed);
      await load();
      active = files.find(file => file.src === active.src) || active;
      detailStatus.textContent = label('WebP copy added to the library.', 'WebP-Kopie zur Mediathek hinzugefügt.');
    } catch (error) { detailStatus.textContent = error.message || failed; }
    finally { setBusy(false); syncDetailNavigation(); }
  });
  function openUpload() {
    upload.hidden = false;
    get('[data-open-upload]').setAttribute('aria-expanded','true');
    get('#media-files').focus();
  }
  get('[data-open-upload]').addEventListener('click', openUpload);
  get('[data-close-upload]').addEventListener('click', () => {
    upload.hidden = true;
    upload.reset();
    uploadStatus.textContent = '';
    get('[data-open-upload]').setAttribute('aria-expanded','false');
    if (location.hash === '#media-upload') history.replaceState(null, '', location.pathname + location.search);
    get('[data-open-upload]').focus();
  });
  const checkHash = () => { if (location.hash === '#media-upload') openUpload(); };
  window.addEventListener('hashchange', checkHash);
  checkHash();
  upload.addEventListener('submit', async event => {
    event.preventDefault();
    const submit = upload.querySelector('[type="submit"]');
    submit.disabled = true;
    uploadStatus.textContent = label('Uploading…', 'Wird hochgeladen …');
    try {
      let data=new FormData(upload);
      if(window.CareImageUpload)data=await window.CareImageUpload.prepare(data);
      const response = await fetch(root.dataset.uploadUrl, {method:'POST', headers:tokenHeaders, body:data});
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.error || failed);
      upload.reset();
      upload.hidden = true;
      uploadStatus.textContent = '';
      get('[data-open-upload]').setAttribute('aria-expanded','false');
      if (location.hash === '#media-upload') history.replaceState(null, '', location.pathname + location.search);
      for (const filter of [search, type, date, size, dimensions]) filter.value = '';
      limit = 60;
      await load();
      get('[data-open-upload]').focus();
      status.textContent = label('Files uploaded.', 'Dateien hochgeladen.');
    } catch (error) { uploadStatus.textContent = error.message || failed; }
    finally { submit.disabled = false; }
  });
  status.textContent = label('Loading files…', 'Dateien werden geladen …');
  load().then(() => { status.textContent = ''; }).catch(() => { status.textContent = failed; });
})();
