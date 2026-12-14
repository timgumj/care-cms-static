<script>
 import {onMount} from 'svelte';
 let {language='en',request,onapply}= $props();
 const t=(en,de)=>language==='de'?de:en;
 const definitions=[['reorder','Move and drag modules','Module verschieben und ziehen'],['modules','Add, duplicate and remove modules','Module hinzufügen, duplizieren und entfernen'],['design','Advanced design and spacing','Erweiterte Gestaltung und Abstände'],['formatting','Text formatting and heading types','Textformatierung und Überschriftentypen'],['imageAdjustments','Image appearance and focal point','Bildgestaltung und Fokuspunkt'],['layouts','Saved layouts and patterns','Gespeicherte Layouts und Muster'],['navigation','Layers and module navigation','Ebenen und Modulnavigation'],['wireframe','Wireframe view','Strukturansicht'],['metadata','Page title, description and URL','Seitentitel, Beschreibung und URL'],['links','Link editing','Links bearbeiten'],['history','Undo and Redo controls','Rückgängig und Wiederholen'],['autosave','Automatic draft saving','Automatisches Speichern'],['fullscreen','Fullscreen controls','Vollbild-Werkzeuge'],['globalStyles','Global website styles','Globale Website-Stile'],['publishing','Publish controls','Veröffentlichen'],['moduleTools','Floating module toolbar','Schwebende Modulwerkzeuge'],['devices','Device preview controls','Geräte-Vorschau'],['help','Editing help','Bearbeitungshilfe']];
 let data=$state(null),options=$state({}),error=$state(''),notice=$state(''),busy=$state(false);
 let personalQueue=Promise.resolve(),pending=0;
 const defaults=values=>Object.fromEntries(definitions.map(([key])=>[key,values?.[key]!==false]));
 async function load(){try{data=await request('/manage/workspace/');options=defaults(data.preferences);}catch(e){error=e.message;}}
 function save(){const next={...options};onapply(next,data.rules);notice=t('Saving workspace…','Arbeitsfläche wird gespeichert…');error='';pending++;busy=true;personalQueue=personalQueue.then(async()=>{try{const result=await request('/manage/workspace/',{scope:'personal',version:data.version,options:next});data.version=result.version;if(pending===1)notice=t('Workspace saved automatically.','Arbeitsfläche automatisch gespeichert.');}catch(e){error=e.message;notice='';}finally{pending--;busy=pending>0;}});return personalQueue;}
 function preset(value){options=Object.fromEntries(definitions.map(([key])=>[key,value&&data.rules[key]!==false]));save();}
 onMount(load);
</script>
<section class="workspace-settings" aria-label={t('Workspace settings','Arbeitsflächen-Einstellungen')}>
 <h2>{t('My workspace','Meine Arbeitsfläche')}</h2>
 <p>{t('Choose which tools you see on every page and article. Your preferences save automatically.','Werkzeuge für alle Seiten und Beiträge auswählen. Ihre Einstellungen werden automatisch gespeichert.')}</p>
 {#if error}<p role="alert">{error}</p>{/if}{#if notice}<p role="status">{notice}</p>{/if}
 {#if data}
 <div class="presets"><button onclick={()=>preset(false)}>{t('Basic: text and images','Einfach: Text und Bilder')}</button><button onclick={()=>preset(true)}>{t('Full tools','Alle Werkzeuge')}</button></div>
 {#each definitions as [key,en,de]}<label title={t(en,de)}><input type="checkbox" aria-label={t(en,de)} checked={options[key]} onchange={e=>{options[key]=e.currentTarget.checked;save();}} disabled={!data.rules[key]}><span>{t(en,de)}{#if !data.rules[key]} <small>{t('Locked by account access','Durch Kontozugriff gesperrt')}</small>{/if}</span></label>{/each}
 {#if error}<button class="save" onclick={save} disabled={busy}>{t('Retry saving workspace','Arbeitsfläche erneut speichern')}</button>{/if}
 {#if data.admin}
 <hr><a href="/manage/team-access/" target="_blank" rel="noopener">{t('Manage team access','Teamzugriff verwalten')}</a>
 {/if}{:else}<p>{t('Loading Workspace…','Arbeitsfläche wird geladen…')}</p>{/if}
</section>
<style>
 .workspace-settings{font:14px/1.5 'Inter', Arial, sans-serif;color:#111}.workspace-settings h2{font-size:17px;margin:12px 0}.workspace-settings p{font-size:13px}.workspace-settings label{display:flex;align-items:flex-start;gap:10px;margin:16px 0}.workspace-settings input{accent-color:#E2F755;margin-top:4px}.workspace-settings small{display:block;color:#555}.workspace-settings button{font:inherit;border:1px solid #111;padding:9px;background:#fff;color:#111;cursor:pointer}.workspace-settings button.save{background:#E2F755}.workspace-settings button:disabled{opacity:.5}.presets{display:flex;flex-wrap:wrap;gap:6px}.workspace-settings hr{margin:28px 0;border:0;border-top:1px solid #bbb}[role=alert]{color:#111111}[role=status]{background:#f5f5f5;padding:10px}
</style>
