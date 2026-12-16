<script>
 import {adminText,adminLabel} from './admin-i18n.js';
 import {onMount} from 'svelte';
 let {language='en',request,onapply}= $props();
 const t=(en,de)=>adminText(en,de,language);
 const definitions=[['reorder','Move and drag blocks','Bausteine verschieben und ziehen'],['modules','Add, duplicate and remove blocks','Bausteine hinzufügen, duplizieren und entfernen'],['design','Advanced design and spacing','Erweiterte Gestaltung und Abstände'],['formatting','Text formatting and heading types','Textformatierung und Überschriftentypen'],['imageAdjustments','Image appearance and focal point','Bildgestaltung und Fokuspunkt'],['layouts','Saved layouts and patterns','Gespeicherte Layouts und Muster'],['navigation','Page outline and block navigation','Seitenübersicht und Baustein-Navigation'],['wireframe','Wireframe view','Strukturansicht'],['metadata','Page title, description and URL','Seitentitel, Beschreibung und URL'],['links','Link editing','Links bearbeiten'],['history','Undo and Redo controls','Rückgängig und Wiederholen'],['autosave','Automatic draft saving','Automatisches Speichern'],['fullscreen','Fullscreen controls','Vollbild-Werkzeuge'],['globalStyles','Global website styles','Globale Website-Stile'],['publishing','Publish controls','Veröffentlichen'],['moduleTools','Floating block toolbar','Schwebende Baustein-Werkzeuge'],['devices','Device preview controls','Geräte-Vorschau'],['help','Editing help','Bearbeitungshilfe']];
 const groups=[
  {id:'canvas',en:'Canvas & editing',de:'Vorschau und Bearbeitung',keys:['reorder','modules','design','formatting','imageAdjustments','links','moduleTools']},
  {id:'panels',en:'Panels & views',de:'Bereiche und Ansichten',keys:['navigation','wireframe','layouts','globalStyles','devices','fullscreen','help']},
  {id:'saving',en:'Page details & saving',de:'Seitendetails und Speichern',keys:['metadata','history','autosave','publishing']},
 ];
 let search=$state('');
 let data=$state(null),options=$state({}),error=$state(''),notice=$state(''),busy=$state(false);
 let personalQueue=Promise.resolve(),pending=0;
 const defaults=values=>Object.fromEntries(definitions.map(([key])=>[key,values?.[key]!==false]));
 async function load(){try{data=await request('/manage/workspace/');options=defaults(data.preferences);}catch(e){error=e.message;}}
 function save(){const next={...options};onapply(next,data.rules);notice=t("Saving editing tools…","Editor-Werkzeuge werden gespeichert…");error='';pending++;busy=true;personalQueue=personalQueue.then(async()=>{try{const result=await request('/manage/workspace/',{scope:'personal',version:data.version,options:next});data.version=result.version;if(pending===1)notice=t("Editing tools saved automatically.","Editor-Werkzeuge automatisch gespeichert.");}catch(e){error=e.message;notice='';}finally{pending--;busy=pending>0;}});return personalQueue;}
 function preset(value){options=Object.fromEntries(definitions.map(([key])=>[key,value&&data.rules[key]!==false]));save();}
 onMount(load);
</script>
<section class="workspace-settings" aria-label={t("Editing tools settings","Editor-Einstellungen")}>
 <p class="workspace-intro">{t('Your editor preferences apply to pages and posts and save automatically.','Ihre Einstellungen gelten für Seiten und Beiträge und werden automatisch gespeichert.')}</p>
 {#if error}<p role="alert">{error}</p>{/if}
 {#if data}
 <div class="presets"><button aria-pressed={definitions.every(([key])=>!options[key])} onclick={()=>preset(false)}>{t('Basic: text and images','Einfach: Text und Bilder')}</button><button aria-pressed={definitions.every(([key])=>!data.rules[key]||options[key])} onclick={()=>preset(true)}>{t('Full tools','Alle Werkzeuge')}</button></div>
 <label class="tool-search">{t('Find an editing tool','Bearbeitungswerkzeug finden')}<input type="search" bind:value={search} placeholder={t('Search editing tools…','Bearbeitungswerkzeuge suchen…')}></label>
 {#each groups.filter(g=>definitions.some(([key,en,de])=>g.keys.includes(key)&&t(en,de).toLocaleLowerCase().includes(search.trim().toLocaleLowerCase()))) as group (group.id)}
  <details class="panel-section" open={!!search.trim()}>
   <summary>{t(group.en,group.de)}</summary>
   <div class="section-fields">
    {#each definitions.filter(([key,en,de])=>group.keys.includes(key)&&t(en,de).toLocaleLowerCase().includes(search.trim().toLocaleLowerCase())) as [key,en,de] (key)}
     <label><input type="checkbox" aria-label={t(en,de)} checked={options[key]} onchange={e=>{options[key]=e.currentTarget.checked;save();}} disabled={!data.rules[key]}><span>{t(en,de)}{#if !data.rules[key]} <small>{t('Locked by account access','Durch Kontozugriff gesperrt')}</small>{/if}</span></label>
    {/each}
   </div>
  </details>
 {:else}<p class="workspace-intro">{t('No editing tools match your search.','Keine passenden Bearbeitungswerkzeuge.')}</p>{/each}
 {#if notice}<p role="status">{notice}</p>{/if}
 {#if error}<button class="save" onclick={save} disabled={busy}>{t("Retry saving editing tools","Editor-Werkzeuge erneut speichern")}</button>{/if}
 {#if data.admin}
 <a class="team-link" href="/manage/team-access/">{t('Manage team access','Teamzugriff verwalten')}</a>
 {/if}{:else}<p>{t("Loading editing tools…","Editor-Werkzeuge werden geladen…")}</p>{/if}
</section>
<style>
 .workspace-settings{font:12px/1.45 'Inter',Arial,sans-serif;color:#111}
 .workspace-intro{margin:0;padding:10px 14px;color:#666}
 .workspace-settings label{display:flex;align-items:flex-start;gap:8px;margin:0;padding:5px 0}
 .workspace-settings input{flex:none;accent-color:#111;margin:2px 0 0}
 .workspace-settings small{display:block;color:#666;font-size:11px}
 .workspace-settings button{font:inherit;border:1px solid #ddd;border-radius:0;padding:6px 9px;background:#fff;color:#111;cursor:pointer}
 .workspace-settings button:hover{border-color:#111}
 .workspace-settings button.save{margin:12px 14px;background:#E2F755}
 .workspace-settings button:disabled{opacity:.5}
 .tool-search{display:grid!important;gap:6px;padding:12px 14px!important;font-size:11px}.tool-search input{box-sizing:border-box;width:100%;margin:0;padding:7px;border:1px solid #ccc;background:#fff;color:#111;font:12px Inter,Arial,sans-serif}.presets button[aria-pressed=true]{border-color:#111;font-weight:700}
 .presets{display:flex;flex-wrap:wrap;gap:6px;padding:0 14px 12px;border-bottom:1px solid #ddd}
 .team-link{display:block;padding:12px 14px;color:#111;text-underline-offset:2px}
 [role=alert],[role=status]{margin:0;padding:7px 14px}
 [role=status]{font-size:11px;background:var(--care-ui-soft,#f7f7f7)}
</style>
