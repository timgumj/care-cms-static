<script>
 import {onMount} from 'svelte';
 let {language='en',request,onapply}= $props();
 const t=(en,de)=>language==='de'?de:en;
 const definitions=[['reorder','Move and drag modules','Module verschieben und ziehen'],['modules','Add, duplicate and remove modules','Module hinzufügen, duplizieren und entfernen'],['design','Advanced design and spacing','Erweiterte Gestaltung und Abstände'],['formatting','Text formatting and heading types','Textformatierung und Überschriftentypen'],['imageAdjustments','Image appearance and focal point','Bildgestaltung und Fokuspunkt'],['layouts','Saved layouts and patterns','Gespeicherte Layouts und Muster']];
 let data=$state(null),options=$state({}),clientId=$state(''),clientOptions=$state({}),error=$state(''),notice=$state(''),busy=$state(false);
 const client=$derived(data?.clients.find(c=>c.id===clientId));
 async function load(){try{data=await request('/manage/workspace/');options={...data.preferences};}catch(e){error=e.message;}}
 async function save(){busy=true;error='';notice='';try{const result=await request('/manage/workspace/',{scope:'personal',version:data.version,options});data.version=result.version;onapply({...result.preferences},data.rules);notice=t('Your workspace is saved for every page and article.','Ihre Arbeitsfläche wurde für alle Seiten und Beiträge gespeichert.');}catch(e){error=e.message;}finally{busy=false;}}
 async function saveClient(){if(!client)return;busy=true;error='';notice='';try{const result=await request('/manage/workspace/',{scope:'client',id:client.id,version:client.version,options:clientOptions});client.rules=result.rules;client.version=result.version;notice=t('Client access saved across every page and article. Their publishing and blog permissions stay unchanged.','Kundenzugriff für alle Seiten und Beiträge gespeichert. Veröffentlichungs- und Blogrechte bleiben unverändert.');}catch(e){error=e.message;}finally{busy=false;}}
 function preset(value,clientMode=false){const next=Object.fromEntries(definitions.map(([key])=>[key,value]));if(clientMode)clientOptions=next;else options=next;}
 onMount(load);
</script>
<section class="workspace-settings" aria-label={t('Workspace settings','Arbeitsflächen-Einstellungen')}>
 <h2>{t('My workspace','Meine Arbeitsfläche')}</h2>
 <p>{t('Choose which tools you see on every page and blog post. This changes your workspace, not the page design or your account permissions.','Werkzeuge für alle Seiten und Beiträge auswählen. Dies ändert Ihre Arbeitsfläche, weder das Seitendesign noch Ihre Kontoberechtigungen.')}</p>
 {#if error}<p role="alert">{error}</p>{/if}{#if notice}<p role="status">{notice}</p>{/if}
 {#if data}
 <div class="presets"><button onclick={()=>preset(false)}>{t('Basic: text and images','Einfach: Text und Bilder')}</button><button onclick={()=>preset(true)}>{t('Full tools','Alle Werkzeuge')}</button></div>
 {#each definitions as [key,en,de]}<label title={t(en,de)}><input type="checkbox" aria-label={t(en,de)} bind:checked={options[key]} disabled={!data.rules[key]}><span>{t(en,de)}{#if !data.rules[key]} <small>{t('Locked by account access','Durch Kontozugriff gesperrt')}</small>{/if}</span></label>{/each}
 <button class="save" onclick={save} disabled={busy}>{t('Save my workspace','Meine Arbeitsfläche speichern')}</button>
 {#if data.admin}
 <hr><h2>{t('Client access','Kundenzugriff')}</h2><p>{t('Administrator controls. These restrictions apply to all pages and are enforced when saving. They never grant permissions that the account does not already have.','Administrationsbereich. Diese Einschränkungen gelten für alle Seiten und werden beim Speichern geprüft. Sie vergeben keine zusätzlichen Kontorechte.')}</p>
 <label>{t('Client account','Kundenkonto')}<select aria-label={t('Client account','Kundenkonto')} bind:value={clientId} onchange={()=>{const selected=data.clients.find(c=>c.id===clientId);clientOptions={...selected?.rules};notice='';}}><option value="">{t('Choose an editor account','Redaktionskonto auswählen')}</option>{#each data.clients as c}<option value={c.id}>{c.name}</option>{/each}</select></label>
 {#if client}<div class="presets"><button onclick={()=>preset(false,true)}>{t('Basic client access','Einfacher Kundenzugriff')}</button><button onclick={()=>preset(true,true)}>{t('Restore account tools','Kontowerkzeuge wiederherstellen')}</button></div>
 {#each definitions as [key,en,de]}<label><input type="checkbox" aria-label={t('Client: ','Kunde: ')+t(en,de)} bind:checked={clientOptions[key]}><span>{t(en,de)}</span></label>{/each}
 <button class="save" onclick={saveClient} disabled={busy}>{t('Save client access','Kundenzugriff speichern')}</button>{/if}
 {/if}{:else}<p>{t('Loading Workspace…','Arbeitsfläche wird geladen…')}</p>{/if}
</section>
<style>
 .workspace-settings{font:14px/1.5 'Hanken Grotesk',Arial,sans-serif;color:#111}.workspace-settings h2{font-size:17px;margin:12px 0}.workspace-settings p{font-size:13px}.workspace-settings label{display:flex;align-items:flex-start;gap:10px;margin:16px 0}.workspace-settings input{accent-color:#111;margin-top:4px}.workspace-settings small{display:block;color:#555}.workspace-settings select{width:100%;padding:8px}.workspace-settings label:has(select){display:block}.workspace-settings button{font:inherit;border:1px solid #111;padding:9px;background:#fff;color:#111;cursor:pointer}.workspace-settings button.save{background:#E2F755}.workspace-settings button:disabled{opacity:.5}.presets{display:flex;flex-wrap:wrap;gap:6px}.workspace-settings hr{margin:28px 0;border:0;border-top:1px solid #bbb}[role=alert]{color:#a00}[role=status]{background:#f0fac9;padding:10px}
</style>
