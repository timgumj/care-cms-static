(() => {
  'use strict';
  const english = document.documentElement.lang.toLowerCase().startsWith('en');
  const englishLabels = {"Editor-Werkzeuge": "Editor tools", "Bausteine": "Blocks", "Struktur": "Structure", "Design": "Style", "Eigenschaften": "Properties", "Ungespeicherte Änderungen – mit „Speichern“ übernehmen.": "Unsaved changes — use the page Save button to save.", "Text doppelt anklicken. Bausteine ziehen oder anklicken. Speichern über die Seiten-Schaltfläche.": "Double-click text to edit. Drag or click blocks to add them. Save using the page Save button.", "Wählen Sie zuerst eine Zeile für die neue Spalte aus.": "Select a row before adding a column.", "Diese Zeile hat bereits drei Spalten.": "This row already has three columns.", "Editor konnte nicht geladen werden. HTML bleibt verfügbar.": "The editor could not be loaded. HTML editing is still available.", "Editor wird geladen …": "Loading editor …", "Abstände & Größe": "Spacing & size", "Schrift & Farbe": "Typography & colour", "Hintergrund & Rahmen": "Background & border", "Mobil": "Mobile", "Bilder hierher ziehen oder auswählen (max. 5 MB)": "Drop images here or select files (up to 5 MB each)", "Bild-URL hinzufügen": "Add image URL", "Überschrift": "Heading", "Ebene": "Level", "Bild-URL": "Image URL", "Alternativtext": "Alternative text", "Titel": "Title", "Link-Ziel": "Link destination", "Öffnen": "Open in", "Gleiches Fenster": "Same window", "Neues Fenster": "New window", "1 Spalte": "1 column", "2 Spalten": "2 columns", "3 Spalten": "3 columns", "Spalte": "Column", "Inhalt": "Content", "Bild": "Image", "Liste": "List", "Trennlinie": "Divider", "Abstand": "Spacer", "Bild konnte nicht hochgeladen werden. Sitzung, Dateiformat und Größe prüfen.": "The image could not be uploaded. Check your session, file type and size.", "Bild-Upload abgeschlossen. Wählen Sie ein Bild aus.": "Image upload completed. Select an image.", "Ausgewählt: {name}. Verschieben, duplizieren oder entfernen über die Element-Werkzeuge. Design und Eigenschaften rechts.": "Selected: {name}. Use the element tools to move, duplicate or remove it. Style and properties are on the right.", "Bereit. Vorhandene Inhalte wurden noch nicht verändert.": "Ready. Existing content has not been changed.", "Editor bereit. Medienliste konnte nicht geladen werden.": "Editor ready. The media library could not be loaded.", "Editor konnte nicht gestartet werden. HTML bleibt verfügbar.": "The editor could not start. HTML editing is still available.", "Visuellen Editor öffnen": "Open visual editor", "HTML anzeigen / ausblenden": "Show / hide HTML", "Rückgängig": "Undo", "Wiederholen": "Redo", "Bilder": "Images", "Nach oben": "Move up", "Nach unten": "Move down", "Duplizieren": "Duplicate", "Entfernen": "Remove", "Vollbild": "Fullscreen", "Editor schließen": "Close editor", "Ungespeicherte HTML-Änderungen.": "Unsaved HTML changes.", "Bitte warten Sie, bis der Editor geladen ist.": "Please wait until the editor has loaded.", "Visuellen Editor öffnen, um mit der Bearbeitung zu beginnen.": "Open the visual editor to start editing.", "Text hier bearbeiten …": "Edit text here …", "Spalteninhalt": "Column content", "Neue Überschrift": "New heading", "Hier steht Ihr Text. Doppelt anklicken zum Bearbeiten.": "Your text goes here. Double-click to edit.", "Jetzt anfragen": "Contact us", "Erster Punkt": "First item", "Zweiter Punkt": "Second item", "Neue Seite": "New page", "Text hier bearbeiten.": "Edit text here."};
  const t = text => globalThis.CareAdminI18n?.text(englishLabels[text]||text,text) ?? (english ? (englishLabels[text] || text) : text);
  const mounted = new WeakSet();
  const builderCss = `.pm-builder-section{padding:clamp(28px,5vw,64px) var(--page-pad,24px)}.pm-builder-row{display:grid;gap:24px;align-items:start;width:100%}.pm-builder-cols-1{grid-template-columns:var(--care-row-layout,1fr)}.pm-builder-cols-2{grid-template-columns:var(--care-row-layout,repeat(2,minmax(0,1fr)))}.pm-builder-cols-3{grid-template-columns:var(--care-row-layout,repeat(3,minmax(0,1fr)))}.pm-builder-column{min-width:0;min-height:72px}.pm-builder-button{display:inline-block;background:#244c4d;color:white;padding:14px 22px;text-decoration:none}.pm-builder-image{max-width:100%;height:auto}.pm-builder-spacer{height:40px}.care-module{min-width:0}.care-module-hero{display:grid;grid-template-columns:1fr 1fr;gap:32px;align-items:center}.care-module-hero img{width:100%}.care-module-intro{max-width:48rem;margin-inline:auto;text-align:center}.care-module details summary{cursor:pointer;font-weight:600}.care-module .pm-builder-row>.care-module{padding:20px}.care-module p{white-space:normal}@media(max-width:700px){.pm-builder-cols-2,.pm-builder-cols-3,.care-module-hero{grid-template-columns:1fr}}`;
  const icon = name => {const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');svg.classList.add('studio-icon');svg.setAttribute('aria-hidden','true');svg.setAttribute('width','16');svg.setAttribute('height','16');const use=document.createElementNS('http://www.w3.org/2000/svg','use');use.setAttribute('href','/assets/admin-icons.svg?v=5#'+name);svg.append(use);return svg;};
  const buttonIcons={'Visuellen Editor öffnen':'layers','HTML anzeigen / ausblenden':'code','Rückgängig':'undo','Wiederholen':'forward','Desktop':'desktop','Tablet':'tablet','Mobil':'mobile','Bilder':'image','Nach oben':'arrow-up','Nach unten':'arrow-down','Duplizieren':'copy','Entfernen':'delete','Vollbild':'expand','Editor schließen':'close','Bausteine':'workspace','Struktur':'layers','Design':'sliders','Eigenschaften':'sliders'};
  const button = (label, fn) => {const b=document.createElement('button');b.type='button';if(buttonIcons[label])b.append(icon(buttonIcons[label]));b.append(document.createTextNode(t(label)));b.addEventListener('click',fn);return b;};
  function mount(field) {
    if(mounted.has(field)) return; mounted.add(field);
    const source=field.querySelector('textarea'); if(!source) return;
    const access=JSON.parse(field.dataset.editorPermissions||'{"text":true,"images":true,"links":true,"design":true}');
    const definitions=window.CareTextDefinitions;
    const contentOnly=source.dataset.contentOnly==='true'||!access.design;
    const newArticle=field.dataset.recoveryKind==='post' && field.dataset.pageId==='0';
    const form=source.closest('form'),fileTools=form?.hasAttribute('data-file-editor-save')&&window.CareFileEditor;
    let editor=null, ready=false, dirty=false, busy=false, original=source.value, full=false, revision=0, mediaDialog=null;
    let previousOverflow='', submitting=false, recovery=null, liveComponent=null;
    const settingsGroups=[...form.querySelectorAll('.pm-page-settings-group')];
    const focusedWorkspace=settingsGroups.length>0;
    const controls=document.createElement('div'); controls.className='pm-editor-controls';
    const status=document.createElement('span'); status.className='pm-editor-status'; status.setAttribute('role','status');
    const frame=document.createElement('div'); frame.className='pm-builder';frame.hidden=true;
    frame.classList.toggle('pm-focused-workspace',focusedWorkspace);
    frame.classList.toggle('pm-content-only',contentOnly);
    if(!contentOnly&&!field.dataset.layoutType)frame.classList.add('pm-design-hidden');
    const toolbar=document.createElement('div');toolbar.className='pm-builder-toolbar';
    const editingTools=document.createElement('div');editingTools.className='pm-editing-tools';
    editingTools.setAttribute('aria-label',english?'Selected item tools':'Werkzeuge für ausgewähltes Element');
    const workspace=document.createElement('div');workspace.className='pm-builder-workspace';
    const canvas=document.createElement('div');canvas.className='pm-builder-canvas';
    const sidebar=document.createElement('aside');sidebar.className='pm-builder-sidebar';sidebar.setAttribute('aria-label',t('Editor-Werkzeuge'));
    const tabs=document.createElement('div');tabs.className='pm-builder-tabs'; tabs.setAttribute('role','tablist');
    const panels={},tabControls={};
    ['Bausteine','Struktur','Design','Eigenschaften'].forEach((label,index)=>{
      const panel=document.createElement('div');panel.className='pm-builder-panel';panel.hidden=index!==0;panels[label]=panel;
      const tab=button(index===0?(english?'Patterns':'Vorlagen'):label,()=>{Object.entries(panels).forEach(([key,value])=>value.hidden=key!==label);[...tabs.children].forEach(el=>el.setAttribute('aria-selected',String(el===tab)));});
      if(contentOnly&&['Struktur','Design'].includes(label))tab.hidden=true;
      tab.setAttribute('role','tab');tab.setAttribute('aria-selected',String(index===0));tabs.append(tab);
      tabControls[label]=tab;
      if(['Struktur','Design'].includes(label))tab.classList.add('pm-design-control');
    });
    sidebar.append(tabs,...Object.values(panels));workspace.append(canvas,sidebar);frame.append(toolbar,editingTools,workspace);controls.append(status);field.insertBefore(controls,source);field.append(frame);
    let pageSettings,recoveryHost,settingsButton,draftsButton;
    if(focusedWorkspace){
      const label=english?'Page settings':'Seiteneinstellungen';
      pageSettings=document.createElement('dialog');pageSettings.className='pm-video-dialog pm-page-settings';
      pageSettings.setAttribute('aria-label',label);
      const header=document.createElement('header'),heading=document.createElement('h2');
      heading.textContent=label;header.append(heading,button(english?'Close':'Schließen',()=>pageSettings.close()));
      const recoveryDetails=document.createElement('details'),recoveryTitle=document.createElement('summary');
      recoveryTitle.textContent=english?'Drafts and revisions':'Entwürfe und Versionen';
      recoveryHost=document.createElement('div');recoveryHost.dataset.pmRecoveryHost='';
      recoveryDetails.append(recoveryTitle,recoveryHost);
      const history=field.querySelector('[data-care-history]');
      if(history)recoveryHost.append(history);
      const help=document.createElement('details'),helpTitle=document.createElement('summary');
      helpTitle.textContent=english?'Editor help':'Editor-Hilfe';
      help.append(helpTitle,...field.querySelectorAll('.pm-editor-intro,[data-module-import]'));
      field.querySelector('.pm-editor-title')?.remove();
      pageSettings.append(header,...settingsGroups,recoveryDetails,help);field.append(pageSettings);
      const settings=button(label,()=>pageSettings.showModal());
      settings.prepend(icon('sliders'));
      const drafts=button(english?'Drafts & revisions':'Entwürfe & Versionen',()=>{
        recoveryDetails.open=true;pageSettings.showModal();recoveryTitle.focus();recoveryDetails.scrollIntoView({block:'nearest'});
      });
      drafts.prepend(icon('file'));
      drafts.className='pm-drafts-toggle';
      settingsButton=settings;draftsButton=drafts;
      const refreshDraftNotice=()=>drafts.classList.toggle('has-draft',Boolean(recoveryHost.querySelector('.pm-recovery:not([hidden]), [data-pm-server-draft]:not([hidden])')));
      new MutationObserver(refreshDraftNotice).observe(recoveryHost,{subtree:true,childList:true,attributes:true,attributeFilter:['hidden']});
      toolbar.append(settings,drafts);
      if(pageSettings.querySelector('.has-error'))pageSettings.showModal();
    }
    function keepSettingsAvailable(){
      if(settingsButton)controls.prepend(settingsButton,draftsButton);
    }
    source.hidden=true;
    const tell=(text,error=false)=>{status.textContent=t(text);status.classList.toggle('pm-error',error);};
    function serialize() {
      if(!editor || !ready || !dirty || !source.hidden) return;
      const css=editor.getCss();
      // Snapshot active rich text without committing/rebuilding it (which would move the caret).
      const active=liveComponent||editor.getSelected(),element=active?.getEl();
      const originalHtml=active?.toHTML,ownHtml=active&&Object.hasOwn(active,'toHTML');
      const live=element?.isContentEditable?element.innerHTML:null;
      let html;
      try{
        if(live!==null)active.toHTML=function(options){const shell=originalHtml.call(this,options),open=shell.indexOf('>'),close=shell.lastIndexOf('</');return open>=0&&close>open?shell.slice(0,open+1)+live+shell.slice(close):shell;};
        html=editor.getHtml();
      }finally{if(live!==null){if(ownHtml)active.toHTML=originalHtml;else delete active.toHTML;}}
      source.value=`<style data-care-cms-builder="true">${builderCss}\n${css.replace(/<\/style/gi,'<\\/style')}</style>\n${html}`;
      source.dispatchEvent(new Event('change',{bubbles:true}));
    }
    const markDirty=()=>{if(!ready)return;revision++;dirty=true;recovery?.changed();queuePreview();tell('Ungespeicherte Änderungen – mit „Speichern“ übernehmen.');};
    const selection=document.createElement('div');selection.className='pm-builder-inspector';
    const notice=document.createElement('p');notice.className='pm-builder-selection';
    const selectHint=english?'Select an item in the page to edit it.':'Ein Element auf der Seite auswählen, um es zu bearbeiten.';
    notice.textContent=selectHint;
    const editText=button(english?'Edit text':'Text bearbeiten',()=>{
      const component=editor?.getSelected();
      if(!canEditText(component))return;
      component.trigger('active');
    });
    editText.prepend(icon('edit'));editText.hidden=true;
    const editLink=button(english?'Edit link':'Link bearbeiten',()=>tabControls.Eigenschaften.click());
    editLink.prepend(icon('link'));editLink.hidden=true;
    const replaceImage=button(english?'Replace image':'Bild ersetzen',()=>{
      const selected=editor?.getSelected();
      if(selected?.isInstanceOf('image'))chooseImage(selected, markDirty);
    });
    replaceImage.prepend(icon('image'));replaceImage.hidden=true;
    const editDesign=button(english?'Edit design':'Design bearbeiten',()=>tabControls.Design.click());
    editDesign.prepend(icon('sliders'));editDesign.hidden=true;editDesign.classList.add('pm-design-control');
    const editHero=button(english?'Edit hero':'Hero bearbeiten',()=>showHero(heroFor(editor.getSelected())));
    editHero.prepend(icon('edit'));editHero.hidden=true;
    const editSection=button(english?'Edit section':'Abschnitt bearbeiten',()=>showSection(editor.getSelected()));
    editSection.prepend(icon('edit'));editSection.hidden=true;
    const editVideo=button(english?'Edit video':'Video bearbeiten',()=>openVideo(videoFor(editor.getSelected())));
    editVideo.prepend(icon('edit'));editVideo.hidden=true;
    const editableFields=document.createElement('div');editableFields.className='pm-editable-fields';
    panels.Eigenschaften.prepend(editableFields);
    selection.append(notice,editText,editLink,replaceImage,editHero,editSection,editVideo,editDesign);
    sidebar.prepend(selection);
    function canEditText(component){
      return Boolean(access.text&&component?.get('editable')&&component.isInstanceOf('text'));
    }
    function heroFor(component){
      return component&&[component,...component.parents()].find(item=>
        ['hero','hero-intro'].includes(item.getAttributes()['data-care-module'])||
        (item.get('tagName')==='section'&&item.getClasses().some(name=>name==='hero'||name.endsWith('-hero'))));
    }
    function videoFor(component){
      if(!component)return null;
      const section=[component,...component.parents()].find(item=>item.getAttributes()['data-care-module']==='video-embed');
      return section?.find('a.care-embed-link')[0];
    }
    function isContainer(component){
      return ['section','div','article','aside','figure'].includes(component?.get('tagName'))&&component!==editor.getWrapper();
    }
    function ancestor(component, predicate){
      return component&&[component,...component.parents()].find(predicate);
    }
    function faqFor(component){
      return ancestor(component,item=>item.get('tagName')==='details');
    }
    function explorerFor(component){
      const tile=ancestor(component,item=>item.getClasses().includes('vh-explorer-panel'));
      const section=ancestor(component,item=>item.getClasses().includes('vh-explorer'));
      return {tile,section};
    }
    function textRuns(component){
      if(!component||component.getAttributes()['aria-hidden']==='true'||component.isInstanceOf('svg'))return [];
      if(component.isInstanceOf('textnode')){
        const content=component.get('content')||'';
        return !content||/\S/.test(content)?[component]:[];
      }
      return component.components().map(textRuns).flat();
    }
    function fieldControl(host,label,control){
      const wrapper=document.createElement('label');wrapper.textContent=label;
      wrapper.append(control);host.append(wrapper);
    }
    function textFields(host,component,label){
      const runs=textRuns(component);
      if(component&&!runs.length&&canEditText(component)&&!component.components().length)runs.push(null);
      runs.forEach((run,index)=>{
        const input=document.createElement('textarea');input.rows=runs.length===1?3:2;
        input.value=run?.get('content')||'';
        input.addEventListener('input',()=>{
          if(!run)[run]=component.append({type:'textnode',content:input.value});
          else run.set('content',input.value);
          markDirty();
        });
        fieldControl(host,runs.length===1?label:label+' '+(index+1),input);
      });
    }
    function chooseImage(image,onChange){
      editor.AssetManager.open({types:['image'],select:(asset,complete)=>{
        image.set('src',asset.getSrc());
        const alt = asset.get('metadata')?.alt_text;
        if (typeof alt === 'string' || fileTools) image.addAttributes({alt:alt??''});
        image.removeAttributes(['srcset','sizes']);
        onChange?.();
        if(complete)editor.AssetManager.close();
      }});
    }
    function editExplorer(section,tile){
      const tiles=section.find('.vh-explorer-panel');
      const images=section.find('.vh-scene-image');
      const settings=tile?[tile]:tiles;
      for(const item of settings){
        const index=tiles.indexOf(item), image=images[index];
        const group=document.createElement('details');
        const summary=document.createElement('summary');
        summary.textContent=(english?'Hover tile':'Kachel')+' '+(index+1);
        group.open=Boolean(tile)||index===0;
        group.append(summary);
        textFields(group,item.find('h3')[0],english?'Tile title':'Kacheltitel');
        textFields(group,item.find('p')[0],english?'Tile description':'Kachelbeschreibung');
        const link=document.createElement('input');link.value=item.getAttributes().href||'';
        link.addEventListener('change',()=>{
          const value=link.value.trim();
          let valid=false;
          try{valid=!value||['http:','https:','mailto:','tel:'].includes(new URL(value,window.location.href).protocol);}catch{}
          link.setCustomValidity(valid?'':(english?'Enter a valid link.':'Gültigen Link eingeben.'));
          if(!valid){link.reportValidity();return;}
          if(value)item.addAttributes({href:value});else item.removeAttributes('href');
          markDirty();
        });
        fieldControl(group,english?'Tile link':'Kachel-Link',link);
        if(image){
          const thumbnail=document.createElement('img');
          thumbnail.alt=english?'Current hover image':'Aktuelles Hover-Bild';
          const refresh=()=>{thumbnail.src=image.get('src');showScene(section,index);};
          thumbnail.src=image.get('src');
          const choose=button(english?'Replace hover image':'Hover-Bild ersetzen',()=>chooseImage(image,refresh));
          choose.prepend(icon('image'));
          group.append(thumbnail,choose);
        }
        editableFields.append(group);
      }
    }
    function showScene(section,index){
      section.find('.vh-scene-image').forEach((image,position)=>image.getEl()?.classList.toggle('is-active',position===index));
    }
    function colourTarget(component){
      const panel=ancestor(component,item=>item.getClasses().includes('vh-image-note'));
      return panel||(!contentOnly&&isContainer(component)&&component.get('stylable')!==false?component:null);
    }
    function openColour(component){
      const dialog=document.createElement('dialog');dialog.className='pm-video-dialog';
      const title=document.createElement('h2');title.textContent=english?'Panel background':'Panel-Hintergrund';
      dialog.setAttribute('aria-label',title.textContent);
      const colour=document.createElement('input');colour.type='color';
      const element=component.getEl();
      const computed=element.ownerDocument.defaultView.getComputedStyle(element).backgroundColor;
      const channels=computed.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)/);
      colour.value=channels&&computed!=='rgba(0, 0, 0, 0)'?'#'+channels.slice(1).map(channel=>Number(channel).toString(16).padStart(2,'0')).join(''):'#ffffff';
      const initial=colour.value;
      dialog.append(title);
      fieldControl(dialog,english?'Background colour':'Hintergrundfarbe',colour);
      const actions=document.createElement('div');actions.className='pm-dialog-actions';
      actions.append(button(english?'Reset colour':'Farbe zurücksetzen',()=>{
        component.removeStyle('background-color');markDirty();dialog.close();
      }),button(english?'Cancel':'Abbrechen',()=>dialog.close()),button(english?'Apply colour':'Farbe übernehmen',()=>{
        if(colour.value!==initial){component.addStyle({'background-color':colour.value});markDirty();}
        dialog.close();
      }));
      dialog.append(actions);
      dialog.addEventListener('close',()=>dialog.remove(),{once:true});
      field.append(dialog);dialog.showModal();
    }
    function showInspector(component,focus=false){
      editableFields.replaceChildren();
      if(!component)return;
      const {tile,section}=explorerFor(component), faq=faqFor(component);
      const colour=colourTarget(component);
      if(section)editExplorer(section,tile);
      else if(faq){
        faq.getEl()?.setAttribute('open','');
        textFields(editableFields,faq.find('summary')[0],english?'Question':'Frage');
        faq.components().filter(child=>child.get('tagName')!=='summary').forEach(answer=>
          textFields(editableFields,answer,english?'Answer':'Antwort'));
      }else if(canEditText(component)||component.getClasses().includes('vh-image-note')){
        textFields(editableFields,component,english?'Text':'Text');
      }
      if(colour){
        const editColour=button(english?'Background colour':'Hintergrundfarbe',()=>openColour(colour));
        editColour.prepend(icon('sliders'));editableFields.append(editColour);
      }
      if(focus||editableFields.childElementCount||component.getTraits().length)tabControls.Eigenschaften.click();
      if(focus)editableFields.querySelector('textarea,input,summary,button')?.focus();
    }
    function showHero(hero){showSection(hero,true);}
    function showSection(section,hero=false){
      if(!section)return;
      const dialog=document.createElement('dialog');dialog.className='pm-video-dialog pm-section-dialog';
      const title=document.createElement('h2');
      title.textContent=hero?(english?'Edit hero':'Hero bearbeiten'):(english?'Edit section':'Abschnitt bearbeiten');
      dialog.setAttribute('aria-label',title.textContent);
      const fieldsPanel=document.createElement('div');fieldsPanel.className='pm-hero-fields';
      dialog.append(title,fieldsPanel);
      const fields=[
        ['h1,h2,h3',english?'Heading':'Überschrift','text'],
        ['p,figcaption,small',english?'Text':'Text','text'],
        ['img',english?'Image':'Bild','image'],
        ['a[href]',english?'Button text':'Schaltflächentext','text'],
        ['a[href]',english?'Button link':'Schaltflächenlink','link'],
      ];
      for(const [selector,label,type] of fields){
        const matches=section.find(selector).filter(item=>type!=='text'||canEditText(item));
        matches.forEach((item,index)=>{
          const action=button(matches.length>1?label+' '+(index+1):label,()=>{
            dialog.close();
            editor.select(item);
            item.getEl()?.scrollIntoView({block:'nearest'});
            if(type==='image')replaceImage.click();
            else if(type==='link')editLink.click();
            else editText.click();
          });
          action.prepend(icon(type==='text'?'edit':type));
          fieldsPanel.append(action);
        });
      }
      const colour=colourTarget(section);
      if(colour)fieldsPanel.append(button(english?'Background colour':'Hintergrundfarbe',()=>{dialog.close();openColour(colour);}));
      if(!fieldsPanel.children.length){const message=document.createElement('p');message.textContent=english?'This section has no editable fields.':'Dieser Abschnitt hat keine bearbeitbaren Felder.';fieldsPanel.append(message);}
      const actions=document.createElement('div');actions.className='pm-dialog-actions';
      actions.append(button(english?'Done':'Fertig',()=>dialog.close()));dialog.append(actions);
      dialog.addEventListener('close',()=>dialog.remove(),{once:true});
      field.append(dialog);dialog.showModal();
    }
    function openVideo(link){
      if(!link||!window.CareEmbeds)return;
      const dialog=document.createElement('dialog');dialog.className='pm-video-dialog';
      const heading=document.createElement('h2');heading.textContent=english?'Embed a video':'Video einbetten';
      dialog.setAttribute('aria-label',heading.textContent);
      const hint=document.createElement('p');hint.textContent=english?'Paste a YouTube or Vimeo link or iframe code. The video loads when a visitor clicks it.':'YouTube- oder Vimeo-Link oder iframe-Code einfügen. Das Video lädt erst nach einem Klick.';
      const urlLabel=document.createElement('label');urlLabel.textContent=english?'Video link or embed code':'Videolink oder Einbettungscode';
      const input=document.createElement('input');input.type='text';input.autocomplete='off';input.maxLength=8192;input.value=link.getAttributes().href==='#care-video'?'':link.getAttributes().href||'';urlLabel.append(input);
      const titleLabel=document.createElement('label');titleLabel.textContent=english?'Video title':'Videotitel';
      const title=document.createElement('input');title.type='text';title.maxLength=150;title.value=input.value?link.getEl()?.textContent.trim()||'':'';titleLabel.append(title);
      const error=document.createElement('p');error.setAttribute('role','alert');error.hidden=true;
      const actions=document.createElement('div');actions.className='pm-dialog-actions';
      const save=()=>{
        const url=window.CareEmbeds.videoUrl(input.value);
        if(!url||!title.value.trim()){
          error.textContent=!url?(english?'Enter a supported YouTube or Vimeo video link.':'Einen gültigen YouTube- oder Vimeo-Videolink eingeben.'):(english?'Enter a video title.':'Einen Videotitel eingeben.');
          error.hidden=false;(url?title:input).focus();return;
        }
        link.addAttributes({href:url});
        link.components([{type:'textnode',content:title.value.trim().replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;')}]);
        markDirty();serialize();dialog.close();
      };
      actions.append(button(english?'Cancel':'Abbrechen',()=>dialog.close()),button(english?'Apply video':'Video übernehmen',save));
      dialog.append(heading,hint,urlLabel,titleLabel,error,actions);
      dialog.addEventListener('keydown',event=>{if(event.key==='Enter'&&event.target instanceof HTMLInputElement){event.preventDefault();save();}});
      dialog.addEventListener('close',()=>dialog.remove(),{once:true});
      field.append(dialog);dialog.showModal();input.focus();
    }
    function configureToolbar(component){
      const existing=component.get('toolbar')||[];
      let tools=existing.filter(item=>item.id!=='care-edit'&&
        !((item.command==='tlb-move'&&!component.get('draggable'))||
        (item.command==='tlb-clone'&&!component.get('copyable'))||
        (item.command==='tlb-delete'&&!component.get('removable'))));
      const isVideo=component.getAttributes()['data-care-module']==='video-embed'||component.getClasses().includes('care-embed-link');
      const hero=heroFor(component);
      const action=faqFor(component)||explorerFor(component).section||component.getClasses().includes('vh-image-note')
        ?button(english?'Edit content':'Inhalt bearbeiten',()=>showInspector(component,true))
        :isVideo?editVideo:component.isInstanceOf('image')?replaceImage:canEditText(component)?editText:hero===component?editHero:isContainer(component)?editSection:hero?editHero:null;
      if(action){
        const pencil=document.createElement('button');pencil.type='button';pencil.title=action.textContent;pencil.setAttribute('aria-label',action.textContent);pencil.append(icon('edit'));
        const badge=document.createElement('span');badge.className='pm-canvas-label';badge.textContent=hero===component?(english?'Hero':'Hero'):component.getName();
        const label=document.createElement('span');label.className='pm-canvas-edit';label.append(badge,pencil);
        tools=[{id:'care-edit',label,command:()=>action.click()},...tools];
      }
      if(action||tools.length!==existing.length)component.set('toolbar',tools,{silent:true});
    }
    function addBlock(block) {
      const root=editor.getWrapper();
      const mains=root.find('main'); const host=mains[0] || root;
      const inner=host.find('.entry-content');
      let target=inner[0]||host;
      const selected=editor.getSelected();
      const column=selected && [selected,...selected.parents()].find(c=>c.getClasses().includes('pm-builder-column'));
      if(!contentOnly && column && block.id!=='column' && !['row1','row2','row3'].includes(block.id)) target=column;
      if(block.id==='column'){
        const row=selected && [selected,...selected.parents()].find(c=>c.getClasses().includes('pm-builder-row'));
        if(!row){tell('Wählen Sie zuerst eine Zeile für die neue Spalte aus.',true);return;}
        if(row.components().length>=3){tell('Diese Zeile hat bereits drei Spalten.',true);return;}
        target=row;
      }
      const added=target.append(block.get('content'));
      if(block.id==='column')target.setClass(target.getClasses().filter(c=>!/^pm-builder-cols-/.test(c)).concat('pm-builder-cols-'+target.components().length));
      if(added[0]){
        editor.select(added[0]);added[0].getEl()?.scrollIntoView({block:'center'});
        if(block.id==='care-video-embed')openVideo(videoFor(added[0]));
      }
    }
    const contentEnglish=(field.dataset.contentLocale||'de-AT').startsWith('en');
    const contentText = text => contentEnglish ? (englishLabels[text] || text) : text;
    const row = n => `<section class="pm-builder-section"><div class="pm-builder-row pm-builder-cols-${n}">${Array.from({length:n},()=>'<div class="pm-builder-column"><p>Text hier bearbeiten …</p></div>').join('')}</div></section>`;
    async function start() {
      if(busy)return;
      source.hidden=true;frame.hidden=false;
      if(editor){editor.refresh();return;}
      if(!window.grapesjs){frame.hidden=true;source.hidden=contentOnly;keepSettingsAvailable();tell('Editor konnte nicht geladen werden. HTML bleibt verfügbar.',true);recovery?.ready();return;}
      busy=true;frame.hidden=false;tell('Editor wird geladen …');
      try {
        const canvasQuery=new URLSearchParams({page:/^\d+$/.test(field.dataset.pageId||'')?field.dataset.pageId:'0',lang:field.dataset.contentLocale||'de-AT'});
        const canvasResponse=await fetch(field.dataset.canvasUrl+'?'+canvasQuery,{credentials:'same-origin'});
        if(!canvasResponse.ok)throw new Error('Canvas stylesheet configuration unavailable');
        const canvasAssets=await canvasResponse.json();
        const germanMessages=english ? {} : await fetch('/assets/vendor/grapesjs/de.json').then(response=>response.json());
        editor=window.grapesjs.init({
          telemetry:false,cssIcons:'',
          icons: Object.fromEntries(Object.entries({
            close:'close',move:'move',plus:'plus',caret:'chevron-down',delete:'delete',
            copy:'copy',arrowUp:'arrow-up',chevron:'chevron-right',eye:'eye',eyeOff:'eye-off',
          }).map(([key,name])=>[key,icon(name).outerHTML])),
          richTextEditor: {actions: [...Object.entries({
            bold:'bold',italic:'italic',underline:'underline',strikethrough:'strikethrough',link:'link',wrap:'paintbrush',
          }).map(([name,symbol])=>({name,icon:icon(symbol).outerHTML,
            ...(name==='link'&&fileTools?{result:rte=>fileTools.openLink(field,rte.el,()=>{
              liveComponent=editor.getSelected();markDirty();
            })}:{}),
          })),{
            name:'care-highlight',icon:'<span style="display:inline-block;padding:1px 5px;background:#E2F755;color:#111;font-weight:700">A</span>',
            attributes:{title:english?'Highlight text':'Text hervorheben'},
            result:rte=>rte.exec('hiliteColor','#E2F755'),
          }]},
          container:canvas,height:'100%',width:'auto',storageManager:false,noticeOnUnload:false,
          i18n:{locale:english?'en':'de',localeFallback:'en',detectLocale:false,messages:{de:germanMessages}},
          panels:{defaults:[]},selectorManager:{componentFirst:true},
          canvas:{styles:canvasAssets.styles,scripts:[]},
          canvasCss:'.gjs-selected{outline:2px solid #111!important}.gjs-hovered{outline:1px solid #111!important}',
          parser:{optionsHtml:{allowScripts:false,allowUnsafeAttr:false,allowUnsafeAttrValue:false}},
          blockManager:{appendTo:panels.Bausteine},layerManager:{appendTo:panels.Struktur},traitManager:{appendTo:panels.Eigenschaften},
          styleManager:{appendTo:panels.Design,sectors:[
            {name:t('Abstände & Größe'),open:true,buildProps:['display','width','max-width','min-height','margin','padding','object-fit','object-position','aspect-ratio']},
            {name:t('Schrift & Farbe'),open:true,properties:[{property:'font-family',type:'select',options:definitions.schema.styleFields.family.options.filter(o=>o.value!=='global').map(o=>({id:o.value,label:definitions.label(o.label)}))},{property:'font-size',min:definitions.schema.styleFields.sizes.min,max:definitions.schema.styleFields.sizes.max},{property:'font-weight',type:'select',options:definitions.schema.styleFields.weight.options.filter(o=>o.value!==0).map(o=>({id:String(o.value),label:definitions.label(o.label)}))},{property:'line-height',min:definitions.schema.styleFields.lineHeight.min,max:definitions.schema.styleFields.lineHeight.max},'letter-spacing','color','text-align']},
            {name:t('Hintergrund & Rahmen'),open:false,buildProps:['background-color','border','border-radius','box-shadow']},
          ]},
          deviceManager:{devices:[{id:'desktop',name:t('Desktop'),width:''},{id:'tablet',name:t('Tablet'),width:'768px',widthMedia:'992px'},{id:'mobile',name:t('Mobil'),width:'375px',widthMedia:'700px'}]},
          assetManager:{upload:field.dataset.uploadUrl,uploadName:'files',autoAdd:true,headers:{'X-CSRF-Token':field.dataset.uploadToken},uploadText:english?'Drop images here or select files (up to 25 MB each)':'Bilder hierher ziehen oder auswählen (max. 25 MB)',addBtnText:t('Bild-URL hinzufügen'),assets:[],
            ...(fileTools?{custom:{
              open(props){
                if(mediaDialog?.open)return;
                const component=props.options.target||editor.getSelected(),current=component?.get('src')||component?.getAttributes().src;
                mediaDialog=fileTools.openMedia({host:field,token:field.dataset.uploadToken,current,
                  apply:image=>props.select(image,true),
                  onAlt:image=>{if(component?.isInstanceOf('image')&&current===image.src)component.addAttributes({alt:image.metadata.alt_text});},
                });
                mediaDialog.addEventListener('close',()=>{mediaDialog=null;if(props.am.isOpen())props.close();},{once:true});
              },
              close(){if(mediaDialog?.open)mediaDialog.close();},
            }}:{}),
          },
          plugins:[ed=>{
            ed.DomComponents.addType('care-row',{isComponent:el=>el.classList?.contains('pm-builder-row')?{type:'care-row'}:false,model:{defaults:{name:english?'Layout row':'Layout-Zeile',traits:[{type:'select',name:'careColumns',changeProp:true,label:english?'Columns':'Spalten',options:[1,2,3].map(value=>({id:String(value),label:String(value)}))},{type:'select',name:'careSplit',changeProp:true,label:english?'Two-column balance':'Aufteilung bei zwei Spalten',options:[{id:'equal',label:english?'Equal':'Gleich'},{id:'wide-left',label:english?'Wider left':'Links breiter'},{id:'wide-right',label:english?'Wider right':'Rechts breiter'}]},{type:'select',name:'careGap',changeProp:true,label:english?'Column spacing':'Spaltenabstand',options:[16,24,40].map(value=>({id:String(value),label:value+' px'}))}]},init(){const match=this.getClasses().join(' ').match(/pm-builder-cols-([123])/);this.set('careColumns',match?.[1]||'2',{silent:true});}}});
            ed.DomComponents.addType('pm-heading',{extend:'text',isComponent:el=>definitions.tags('heading').includes(el.tagName?.toLowerCase())?{type:'pm-heading'}:false,model:{defaults:{name:t('Überschrift'),traits:[{type:'select',name:'tagName',label:t('Ebene'),changeProp:true,options:definitions.tags('heading').map(id=>({id,label:id.toUpperCase()}))}]}}});
            ed.DomComponents.addType('image',{model:{defaults:{traits:[{type:'text',name:'src',label:t('Bild-URL')},{type:'text',name:'alt',label:t('Alternativtext')},{type:'select',name:'careRatio',changeProp:true,label:english?'Aspect ratio':'Seitenverhältnis',options:[{id:'auto',label:english?'Original':'Original'},...['1/1','4/3','3/2','16/9'].map(id=>({id,label:id}))]},{type:'select',name:'carePosition',changeProp:true,label:english?'Focal position':'Bildposition',options:['center','top','bottom','left','right'].map((id,i)=>({id,label:english?['Centre','Top','Bottom','Left','Right'][i]:['Mitte','Oben','Unten','Links','Rechts'][i]}))}]}}});
            ed.DomComponents.addType('link',{model:{defaults:{traits:[{type:'text',name:'href',label:t('Link-Ziel')},{type:'select',name:'target',label:t('Öffnen'),options:[{id:'',label:t('Gleiches Fenster')},{id:'_blank',label:t('Neues Fenster')}]},{type:'text',name:'title',label:t('Titel')}]}}});
          }],
        });
        const blocks=[['row1','1 Spalte',row(1),'Layout'],['row2','2 Spalten',row(2),'Layout'],['row3','3 Spalten',row(3),'Layout'],['column','Spalte','<div class="pm-builder-column"><p>Spalteninhalt</p></div>','Layout'],['heading','Überschrift','<'+definitions.schema.types.heading.defaultTag+'>'+definitions.label(definitions.schema.types.heading.defaultText)+'</'+definitions.schema.types.heading.defaultTag+'>','Inhalt'],['text','Text','<p>'+definitions.label(definitions.schema.types.paragraph.defaultText)+'</p>','Inhalt'],['image','Bild',{type:'image',attributes:{class:'pm-builder-image',alt:''}},'Inhalt'],['button','Button','<a class="pm-builder-button" href="/contact/">Jetzt anfragen</a>','Inhalt'],['list','Liste','<ul><li>Erster Punkt</li><li>Zweiter Punkt</li></ul>','Inhalt'],['divider','Trennlinie','<hr>','Inhalt'],['spacer','Abstand','<div class="pm-builder-spacer"></div>','Layout']];
        if(!contentOnly)blocks.forEach(([id,label,content,category])=>{
          if(typeof content==='string'){
            ['Text hier bearbeiten …','Spalteninhalt','Neue Überschrift','Hier steht Ihr Text. Doppelt anklicken zum Bearbeiten.','Jetzt anfragen','Erster Punkt','Zweiter Punkt'].forEach(text=>content=content.replaceAll(text,contentText(text)));
          }
          const mediaIcons={row1:'row',row2:'columns',row3:'columns',column:'columns',heading:'heading',text:'text',image:'image',button:'link',list:'list',divider:'minus',spacer:'space'};
          editor.Blocks.add(id,{label:t(label),content,category:t(category),attributes:{'data-care-design-block':'true'},media:'<svg aria-hidden="true" width="24" height="24"><use href="/assets/admin-icons.svg?v=5#'+mediaIcons[id]+'"/></svg>'});
        });
        for(const module of canvasAssets.modules||[]){
          const variant=module.id==='care-hero-intro'?'intro':module.id==='care-hero'?'hero':module.id==='care-team'?'profile':module.id==='care-faq'?'faq':module.id==='care-video-embed'?'video':'text';
          const preview='<div aria-hidden="true" class="pm-pattern-preview pm-pattern-'+variant+'"><i></i><i></i><i></i><i></i></div>';
          editor.Blocks.add(module.id,{label:module.label,content:module.content,category:english?'Practice sections':'Praxisbereiche',media:preview});
        }
        editor.on('component:update:careRatio',component=>{const ratio=component.get('careRatio');if(['auto','1/1','4/3','3/2','16/9'].includes(ratio))component.addStyle({'aspect-ratio':ratio,'object-fit':'cover',width:'100%',height:'auto'});});
        editor.on('component:update:carePosition',component=>{const position=component.get('carePosition');if(['center','top','bottom','left','right'].includes(position))component.addStyle({'object-position':position});});
        const rowLayout=component=>{const count=String(component.get('careColumns'));if(!['1','2','3'].includes(count))return;component.setClass(component.getClasses().filter(name=>!/^pm-builder-cols-/.test(name)).concat('pm-builder-cols-'+count));const split=component.get('careSplit');component.addStyle({'--care-row-layout':count==='2'&&split==='wide-left'?'2fr 1fr':count==='2'&&split==='wide-right'?'1fr 2fr':`repeat(${count},minmax(0,1fr))`});};
        editor.on('component:update:careColumns',rowLayout);editor.on('component:update:careSplit',rowLayout);
        editor.on('component:update:careGap',component=>{const gap=String(component.get('careGap'));if(['16','24','40'].includes(gap))component.addStyle({gap:gap+'px'});});
        if(field.dataset.layoutType==='footer')editor.Blocks.add('care-certifications',{label:english?'Certifications':'Zertifikate',content:'<div class="care-certifications-slot">[care:certifications]</div>',category:english?'Shared footer':'Gemeinsamer Footer',media:'<svg aria-hidden="true" width="24" height="24"><use href="/assets/admin-icons.svg?v=5#check"/></svg>'});
        editor.on('block:click',addBlock);
        editor.on('asset:upload:error',()=>tell('Bild konnte nicht hochgeladen werden. Sitzung, Dateiformat und Größe prüfen.',true));
        editor.on('asset:upload:end',()=>tell('Bild-Upload abgeschlossen. Wählen Sie ein Bild aus.'));
        editor.on('component:selected',component=>{
          const hero=heroFor(component),video=videoFor(component);
          notice.textContent=video?(english?'Video embed':'Video-Einbettung'):component.getName();
          editText.hidden=Boolean(video)||!canEditText(component);
          editLink.hidden=Boolean(video)||component.get('tagName')!=='a';
          replaceImage.hidden=!access.images||!component.isInstanceOf('image');
          editHero.hidden=!hero;
          editSection.hidden=Boolean(video)||!isContainer(component)||hero===component;
          editVideo.hidden=!video;
          editDesign.hidden=contentOnly||component.get('stylable')===false;
          showInspector(component);
          sidebar.scrollTop=0;
          const {tile,section}=explorerFor(component);
          if(tile)showScene(section,section.find('.vh-explorer-panel').indexOf(tile));
        });
        editor.on('component:deselected',()=>{
          if(editor.getSelected())return;
          notice.textContent=selectHint;
          editText.hidden=true;
          editLink.hidden=true;
          replaceImage.hidden=true;
          editHero.hidden=true;
          editSection.hidden=true;
          editVideo.hidden=true;
          editDesign.hidden=true;
          editableFields.replaceChildren();
        });
        editor.on('load',()=>{
          editor.setComponents(source.value || (newArticle ? '<div class="entry-content"><p class="care-start-writing">&nbsp;</p></div>' : !field.dataset.layoutType?'<div class="entry-content"></div>':'<main id="main"><section class="pm-builder-section"><h1>'+contentText('Neue Seite')+'</h1><p>'+contentText('Text hier bearbeiten.')+'</p></section></main>'));
          editor.addStyle(builderCss);
          // Keep an empty page reachable by pointer-based pattern drops.
          const dropStyle=editor.Canvas.getDocument().createElement('style');
          dropStyle.textContent='body.pm-canvas main:empty,body.pm-canvas .entry-content:empty{min-height:240px}';
          editor.Canvas.getDocument().head.appendChild(dropStyle);
          if(canvasAssets.css){const style=editor.Canvas.getDocument().createElement('style');style.textContent=canvasAssets.css;editor.Canvas.getDocument().head.appendChild(style);}
          const body=editor.Canvas.getBody();body.className=canvasAssets.bodyClass??field.dataset.bodyClass??'';body.classList.add('pm-canvas');editor.Canvas.getDocument().documentElement.lang=field.dataset.contentLocale||'de-AT';body.addEventListener('submit',e=>e.preventDefault());
          body.addEventListener('click',event=>{
            const summary=event.target.closest?.('summary');
            if(summary?.parentElement.tagName==='DETAILS'){
              event.preventDefault();
              summary.parentElement.open=true;
            }
            if(event.target.closest?.('.vh-explorer-panel'))event.preventDefault();
          });
          editingTools.append(editor.Canvas.getToolbarEl(),editor.RichTextEditor.getToolbarEl());
          body.addEventListener('input',event=>{const selected=editor.getSelected();if(selected?.getEl()?.isContentEditable&&selected.getEl().contains(event.target)){liveComponent=selected;markDirty();}});
          const main=editor.getWrapper().find('main')[0];if(main)main.set({draggable:false,removable:false,copyable:false});
          if(contentOnly){
            const patternHost=()=>{
              const pageMain=editor.getWrapper().find('main')[0];
              return (pageMain||editor.getWrapper()).find('.entry-content')[0]||pageMain||editor.getWrapper();
            };
            function lock(component){
              const target=patternHost();
              const approved=component.parent()===target&&component.getAttributes()['data-care-module'];
              component.set({draggable:approved?(_source,destination)=>destination===patternHost():false,removable:Boolean(approved),copyable:false,droppable:component===target,stylable:false},{silent:true});
              component.setTraits(component.getTraits().filter(trait=>['src','alt','href','title','target'].includes(trait.getName())));
              component.components().forEach(lock);
            }
            lock(editor.getWrapper());
            editor.on('component:add',lock);
          }
          function setCanvasTools(component){
            configureToolbar(component);
            component.components().forEach(setCanvasTools);
          }
          setCanvasTools(editor.getWrapper());
          editor.on('component:add',setCanvasTools);
          ready=true;busy=false;dirty=false;editor.UndoManager.clear();editor.clearDirtyCount();tell('Bereit. Vorhandene Inhalte wurden noch nicht verändert.');
          if(focusedWorkspace&&saveActions.querySelector('[data-save-action]'))document.body.classList.add('pm-editor-workspace-ready');
          editor.on('component:update:content',component=>{if(component.isInstanceOf('textnode'))component.getView()?.render();});
          ['component:add','component:remove','component:update','style:property:update','styleable:change','undo','redo'].forEach(event=>editor.on(event,markDirty));
          editor.on('component:input',component=>{liveComponent=component;markDirty();});
          editor.on('rte:disable',()=>{liveComponent=null;if(editor.getSelected())showInspector(editor.getSelected());});
          recovery?.ready();
          if(newArticle&&!source.value.trim()){
            const paragraph=editor.getWrapper().find('.care-start-writing')[0];
            if(paragraph){editor.select(paragraph);paragraph.trigger('active');}
          }
        });
        editor.on('component:update:src', (component) => {
          if (!component.isInstanceOf('image')) return;
          const src = component.get('src') || component.getAttributes().src;
          const asset = editor.AssetManager.get(src);
          const alt = asset?.get('metadata')?.alt_text;
          if (typeof alt === 'string' && alt !== '') component.addAttributes({alt});
        });
        fetch(field.dataset.mediaUrl,{credentials:'same-origin'}).then(res=>res.ok?res.json():Promise.reject()).then(data=>editor.AssetManager.add(data.data)).catch(()=>tell('Editor bereit. Medienliste konnte nicht geladen werden.',true));
      } catch(error){busy=false;frame.hidden=true;source.hidden=contentOnly;keepSettingsAvailable();recovery?.ready();tell('Editor konnte nicht gestartet werden. HTML bleibt verfügbar.',true);console.error('Page editor initialization failed',error);}
    }
    const modeButton=button('HTML anzeigen / ausblenden',()=>{
      if(busy)return;
      if(source.hidden){serialize();frame.hidden=true;source.hidden=false;setFullscreen(false);source.focus();}
      else start();
      updateModeButton();
    });
    modeButton.classList.add('pm-editor-mode-toggle');
    function updateModeButton(){
      const htmlMode=!source.hidden;
      modeButton.replaceChildren(icon(htmlMode?'layers':'code'),document.createTextNode(htmlMode?(english?'Visual editor':'Visueller Editor'):(english?'Show HTML':'HTML anzeigen')));
      modeButton.setAttribute('aria-pressed',String(htmlMode));
    }
    if(!contentOnly){
      controls.insertBefore(modeButton,status);updateModeButton();
      modeButton.addEventListener('click',()=>{
        const actions=[...field.querySelectorAll('.pm-editor-view,[data-save-action]')];
        if(!source.hidden){
          controls.insertBefore(modeButton,status);
          for(const action of actions)controls.insertBefore(action,status);
          if(focusedWorkspace)keepSettingsAvailable();
        }else{
          if(previewControl)previewControl.after(modeButton);
          else saveActions.prepend(modeButton);
          saveActions.append(...actions);
          if(settingsButton)toolbar.prepend(settingsButton,draftsButton);
        }
      });
    }
    const importer=field.querySelector('[data-module-import]');
    if(importer){
      const input=importer.querySelector('[data-module-json]'),validate=importer.querySelector('[data-module-validate]'),apply=importer.querySelector('[data-module-apply]'),message=importer.querySelector('[data-module-status]'),preview=importer.querySelector('[data-module-preview]');
      let validated=null;
      input.addEventListener('input',()=>{validated=null;apply.disabled=true;preview.hidden=true;});
      validate.addEventListener('click',async()=>{
        apply.disabled=true;validated=null;validate.disabled=true;
        try{
          const response=await fetch(importer.dataset.url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-Token':importer.dataset.token},body:input.value});
          if(!(response.headers.get('content-type')||'').includes('application/json'))throw new Error(english?'Session expired. Reload the editor.':'Sitzung abgelaufen. Editor neu laden.');
          const data=await response.json();if(!response.ok)throw new Error(data.error||'Invalid draft');
          validated=data.html;preview.textContent=data.html;preview.hidden=false;apply.disabled=false;
          message.textContent=english?'Validated. Review the generated markup, then append and preview before saving.':'Geprüft. Markup prüfen, anfügen und vor dem Speichern in der Vorschau kontrollieren.';
        }catch(error){message.textContent=error.message;}finally{validate.disabled=false;}
      });
      apply.addEventListener('click',()=>{
        if(!ready||!editor||validated===null){message.textContent=english?'Wait for the visual editor.':'Bitte auf den visuellen Editor warten.';return;}
        addBlock({id:'module-draft',get:()=>validated});dirty=true;serialize();recovery?.changed();validated=null;apply.disabled=true;
        message.textContent=english?'Appended to the editor. Review and Save to apply.':'Im Editor angefügt. Prüfen und mit Speichern übernehmen.';
      });
    }
    toolbar.append(button('Rückgängig',()=>editor?.UndoManager.undo()),button('Wiederholen',()=>editor?.UndoManager.redo()));
    const deviceButtons=new Map();
    let previewViewport, previewScroll=0;
    function sizePreview(){
      if(!previewViewport?.clientWidth)return;
      const width={desktop:1280,tablet:768,mobile:375}[workspace.dataset.device||'desktop'];
      const scale=Math.min(1,previewViewport.clientWidth/width);
      previewFrame.style.width=width+'px';
      previewFrame.style.height=previewViewport.clientHeight/scale+'px';
      previewFrame.style.transform='scale('+scale+')';
      previewFrame.style.left=(previewViewport.clientWidth-width*scale)/2+'px';
    }
    ['desktop','tablet','mobile'].forEach(id=>{
      const control=button({desktop:'Desktop',tablet:'Tablet',mobile:'Mobil'}[id],()=>{
        editor?.Devices.select(id);
        workspace.dataset.device=id;
        sizePreview();
        for(const [device,element] of deviceButtons)element.setAttribute('aria-pressed',String(device===id));
      });
      control.setAttribute('aria-pressed',String(id==='desktop'));
      deviceButtons.set(id,control);
      toolbar.append(control);
    });
    if(newArticle){
      toolbar.append(button(english?'Insert image':'Bild einfügen',()=>{
        if(!ready)return;
        const host=editor.getWrapper().find('.entry-content')[0]||editor.getWrapper();
        const [image]=host.append({type:'image', attributes:{alt:''}});
        if(image){editor.select(image);chooseImage(image,markDirty);}
      }),button(english?'Insert video':'Video einfügen',()=>{
        const block=ready&&editor.Blocks.get('care-video-embed');
        if(block)addBlock(block);
      }));
    }else toolbar.append(button('Bilder',()=>editor?.runCommand('open-assets')));
    if(!contentOnly)toolbar.append(button('Duplizieren',()=>{const selected=editor?.getSelected();if(selected&&selected.get('copyable')!==false){const parent=selected.parent();if(parent){const clone=selected.clone();parent.append(clone,{at:parent.components().indexOf(selected)+1});editor.select(clone);}}}));
    toolbar.append(button('Entfernen',()=>{const selected=editor?.getSelected();if(selected&&selected.get('removable')!==false)selected.remove();}));
    const returnWorkspace=button(english?'← Return to workspace':'← Zurück zur Arbeitsfläche',()=>setFullscreen(false));
    returnWorkspace.className='pm-return-workspace';returnWorkspace.hidden=true;returnWorkspace.dataset.returnWorkspace='';toolbar.prepend(returnWorkspace);
    const exitEditor=document.createElement('a');exitEditor.href='/manage/';exitEditor.textContent=english?'Exit to dashboard':'Zur Übersicht';exitEditor.dataset.editorExit='';exitEditor.className='pm-exit-dashboard';toolbar.prepend(exitEditor);
    const fullscreenToggle=button('Vollbild',()=>setFullscreen(!full));fullscreenToggle.dataset.fullscreenToggle='';toolbar.append(fullscreenToggle);
    function setFullscreen(value){
      if(value===full)return;
      if(value)previousOverflow=document.body.style.overflow;
      full=value;frame.classList.toggle('pm-builder-fullscreen',full);document.body.style.overflow=full?'hidden':previousOverflow;
      returnWorkspace.hidden=!full;fullscreenToggle.replaceChildren(icon(full?'close':'expand'),document.createTextNode(full?(english?'Exit full screen':'Vollbild verlassen'):t('Vollbild')));fullscreenToggle.setAttribute('aria-pressed',String(full));editor?.refresh();
    }
    window.addEventListener('keydown',event=>{if(event.key==='Escape'&&full&&!document.querySelector('dialog[open]'))setFullscreen(false);});
    // Reuse the real EasyAdmin actions, preserving validation, CSRF and redirect behaviour.
    const saveActions=document.createElement('div');saveActions.className='pm-builder-save-actions';
    ['saveAndContinue','publishStatic'].forEach(action=>{
      const originalButton=[...document.querySelectorAll(`button[data-action-name="${action}"]`)].find(candidate=>candidate.form===form);
      if(!originalButton)return;
      const save=button(originalButton.textContent.trim(),()=>{
        if(originalButton.disabled||busy)return;
        serialize();originalButton.click();
      });
      save.dataset.saveAction=action;
      saveActions.append(save);
    });
    const viewLink=form?.querySelector('[data-editor-view]')||(focusedWorkspace?document.querySelector('.content-header [data-editor-view]'):null);
    if(viewLink){const view=viewLink.cloneNode(true);view.classList.add('pm-editor-view');saveActions.append(view);}
    const previewConfig=field.querySelector('[data-care-live-preview]');
    let previewOpen=false, previewTimer, previewRequest, previewStatus, previewFrame, previewControl, previewLoaded=false;
    if(previewConfig){
      const label=english?'Live preview':'Live-Vorschau';
      const pane=document.createElement('section');pane.className='pm-builder-preview';pane.hidden=true;
      const header=document.createElement('header');
      const heading=document.createElement('strong');heading.textContent=label;
      previewStatus=document.createElement('span');previewStatus.setAttribute('role','status');
      header.append(heading,previewStatus);
      previewFrame=document.createElement('iframe');previewFrame.title=label;
      previewFrame.setAttribute('sandbox','allow-same-origin');
      previewFrame.referrerPolicy='no-referrer';
      previewFrame.addEventListener('load',()=>{
        if(!previewLoaded&&previewFrame.hasAttribute('srcdoc')){
          previewLoaded=true;
          if(previewValue('type')==='footer')previewFrame.contentWindow?.scrollTo(0,previewFrame.contentDocument?.documentElement.scrollHeight??0);
          return bindPreviewLinks();
        }
        previewFrame.contentWindow?.scrollTo(0,previewScroll);
        bindPreviewLinks();
      });
      function bindPreviewLinks(){
        previewFrame.contentDocument?.addEventListener('click',event=>{
          const link=event.target.closest?.('a[href]');
          if(link&&!link.getAttribute('href').startsWith('#'))event.preventDefault();
        });
      }
      previewViewport=document.createElement('div');previewViewport.className='pm-builder-preview-viewport';
      previewViewport.append(previewFrame);pane.append(header,previewViewport);workspace.append(pane);
      new ResizeObserver(sizePreview).observe(previewViewport);
      previewControl=button(label,()=>{
        previewOpen=!previewOpen;
        pane.hidden=!previewOpen;
        workspace.classList.toggle('has-live-preview',previewOpen);
        previewControl.setAttribute('aria-pressed',String(previewOpen));
        sizePreview();
        queuePreview();
        editor?.refresh();
      });
      previewControl.prepend(icon('eye'));
      previewControl.setAttribute('aria-pressed','false');
      saveActions.prepend(previewControl);
      for(const event of ['input','change'])form.addEventListener(event,({target})=>{
        if(/\[(title|description|headerLayout|footerLayout|type|locale)\]$/.test(target.name||'')){
          if(/\[type\]$/.test(target.name))previewLoaded=false;
          queuePreview();
        }
      });
    }
    function previewValue(name){
      return form.querySelector(`[name$="[${name}]"]`)?.value??previewConfig.dataset[name];
    }
    function queuePreview(){
      clearTimeout(previewTimer);
      previewRequest?.abort();
      if(previewOpen)previewTimer=setTimeout(renderPreview,350);
    }
    async function renderPreview(){
      serialize();
      const controller=new AbortController();
      previewRequest=controller;
      const data=new URLSearchParams({_token:previewConfig.dataset.token,content:source.value});
      for(const name of ['title','description','headerLayout','footerLayout','type','locale','kind']){
        const value=previewValue(name);
        if(value!==undefined)data.set(name,value);
      }
      previewStatus.textContent=english?'Updating…':'Wird aktualisiert…';
      try{
        const result=await fetch(previewConfig.dataset.url,{method:'POST',body:data,signal:controller.signal,credentials:'same-origin',redirect:'error'});
        if(!result.ok)throw new Error('Preview request failed');
        const html=await result.text();
        if(controller.signal.aborted)return;
        const policy=`<meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; base-uri 'none'; form-action 'none'">`;
        previewScroll=previewFrame.contentWindow?.scrollY||0;
        previewFrame.srcdoc=html.replace('<head>','<head>'+policy);
        previewStatus.textContent=english?'Unpublished preview':'Vorschau ohne Veröffentlichung';
      }catch(error){
        if(!controller.signal.aborted)previewStatus.textContent=english?'Could not update the preview.':'Vorschau konnte nicht aktualisiert werden.';
      }
    }
    if(!contentOnly){
      if(previewControl)previewControl.after(modeButton);
      else saveActions.prepend(modeButton);
    }
    if(!contentOnly&&!field.dataset.layoutType){
      const designTools=button(english?'Design tools':'Design-Werkzeuge',()=>{
        const hidden=frame.classList.toggle('pm-design-hidden');
        designTools.setAttribute('aria-pressed',String(!hidden));
        if(hidden&&[tabControls.Struktur,tabControls.Design].some(tab=>tab.getAttribute('aria-selected')==='true'))tabControls.Bausteine.click();
        editor?.refresh();
      });
      designTools.setAttribute('aria-pressed','false');
      designTools.className='pm-design-toggle';
      toolbar.append(designTools);
    }
    toolbar.append(saveActions);
    // Required fields elsewhere on the page must remain reachable after failed validation.
    form?.addEventListener('invalid',()=>{
      if(!full)return;
      setFullscreen(false);editor?.refresh();
    },true);
    form?.addEventListener('invalid',event=>{
      if(pageSettings?.contains(event.target)&&!pageSettings.open)pageSettings.showModal();
      tell(english?'Changes could not be saved. Check the highlighted field.':'Änderungen konnten nicht gespeichert werden. Prüfen Sie das markierte Feld.',true);
    },true);
    
    source.addEventListener('input',()=>{if(editor&&ready){ready=false;editor.setComponents(source.value);editor.addStyle(builderCss);ready=true;}dirty=true;queuePreview();tell('Ungespeicherte HTML-Änderungen.');});
    if(fileTools){
      for(const event of ['input','change'])form.addEventListener(event,({target})=>{
        if(target.name?.startsWith('Entry['))revision++;
      });
      fileTools.save(form,{
        before(){if(busy)return false;serialize();return revision;},
        busyMessage:t('Bitte warten Sie, bis der Editor geladen ist.'),
        onSaved(result,sentRevision){
          const clean=revision===sentRevision;
          if(clean){dirty=false;original=source.value;recovery?.saved();}
          form.dispatchEvent(new CustomEvent('care:file-saved',{detail:{version:result.version,clean}}));
          if(result.status==='published'){
            for(const link of form.querySelectorAll('[data-editor-view],.pm-editor-view')){
              if(link.getAttribute('href')?.startsWith('/manage/content-view/')&&field.dataset.publishedPath)link.href=field.dataset.publishedPath;
            }
          }
        },
        message:status=>status==='saved'?(english?'Draft saved.':'Entwurf gespeichert.'):
          field.dataset.recoveryKind==='post'?(english?'Article saved.':'Artikel gespeichert.'):(english?'Page saved.':'Seite gespeichert.'),
      });
    }else form?.addEventListener('submit',event=>{if(busy){event.preventDefault();tell('Bitte warten Sie, bis der Editor geladen ist.',true);return;}serialize();submitting=true;});
    recovery=window.PracticeDraftRecovery?.mount(form,field,{
      serialize,canRestore:()=>!busy,host:recoveryHost,
      live:()=>{if(!liveComponent||!editor||!liveComponent.getEl()?.isContentEditable)return null;const path=[];let component=liveComponent;while(component&&component!==editor.getWrapper()){const parent=component.parent();if(!parent)return null;path.unshift(parent.components().indexOf(component));component=parent;}return {path,html:liveComponent.getEl().innerHTML};},
      apply:live=>{source.dispatchEvent(new Event('input',{bubbles:true}));if(editor&&ready&&live&&Array.isArray(live.path)&&typeof live.html==='string'){let component=editor.getWrapper();for(const index of live.path){component=component?.components().at(index);if(!component)break;}component?.components(live.html);}liveComponent=null;dirty=true;}
    });
    if(!recovery)window.addEventListener('beforeunload',event=>{if(dirty&&!submitting){event.preventDefault();event.returnValue='';}});

    start().finally(updateModeButton);
  }
  function initialize(){document.querySelectorAll('[data-pm-editor]').forEach(mount);}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initialize);else initialize();
  document.addEventListener('turbo:load',initialize);
})();
