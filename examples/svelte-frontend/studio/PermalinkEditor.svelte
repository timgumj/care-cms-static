<script>
 import {tick} from 'svelte';
 import {adminText} from './admin-i18n.js';
 import BuilderIcon from './BuilderIcon.svelte';
 let {origin='',path='/',editable=true,lockedReason='',prefix='/',language='en',onchange=()=>{}}=$props();
 const t=(en,de)=>adminText(en,de,language);
 const domain=$derived(origin.replace(/\/$/,''));
 let editing=$state(false),draft=$state(''),input=$state(),editButton=$state();
 async function open(){draft=(path.startsWith(prefix)?path.slice(prefix.length):path.replace(/^\//,'')).replace(/\/$/,'');editing=true;await tick();input?.focus();input?.select();}
 async function cancel(){editing=false;await tick();editButton?.focus();}
 async function apply(){
  const value=prefix+draft.trim().replace(/^\/+|\/+$/g,'')+'/';
  if(value.length>255||!/^\/(?:[a-z0-9][a-z0-9-]*\/)+$/.test(value)){
   input.setCustomValidity(t('Use a local URL path with lowercase words, hyphens and a trailing slash.','Verwenden Sie einen lokalen URL-Pfad mit Kleinbuchstaben, Bindestrichen und abschließendem Schrägstrich.'));input.reportValidity();return;
  }
  if(value!==path)onchange(value);
  await cancel();
 }
 function keyboard(event){if(event.key==='Enter'){event.preventDefault();apply();}else if(event.key==='Escape'){event.preventDefault();event.stopPropagation();cancel();}}
</script>

<div class="care-permalink" class:editing aria-label={t('Permalink:','Permalink:')}>
 <span class="care-permalink-label">{t('Permalink:','Permalink:')}</span>
 {#if editing}
  <span class="care-permalink-domain">{domain}{prefix}</span>
  <input class="care-permalink-input" bind:this={input} bind:value={draft} aria-label={t('Page URL path','Seiten-URL-Pfad')} maxlength="253" autocomplete="off" spellcheck="false" oninput={()=>input.setCustomValidity('')} onkeydown={keyboard}>
  <button type="button" class="care-permalink-button care-permalink-ok" onclick={apply}>{t('OK','OK')}</button>
  <button type="button" class="care-permalink-button" onclick={cancel}>{t('Cancel','Abbrechen')}</button>
 {:else}
  <a class="care-permalink-url" href={domain+path} title={domain+path} target="_blank" rel="noopener noreferrer">{domain}{path}</a>
  {#if editable||lockedReason}<button disabled={!editable} title={lockedReason||t('Edit','Bearbeiten')} type="button" class="care-permalink-button" bind:this={editButton} onclick={open}>{t('Edit','Bearbeiten')}</button>{/if}
  <a class="care-permalink-open" href={domain+path} target="_blank" rel="noopener noreferrer" aria-label={t('Open page','Seite öffnen')} title={t('Open page','Seite öffnen')}><BuilderIcon name="external" size={14}/></a>
 {/if}
 {#if lockedReason}<small class="care-permalink-reason">{lockedReason}</small>{/if}
</div>

<style>
 .care-permalink{display:flex;align-items:center;gap:7px;min-width:0;max-width:100%;flex:0 1 auto;font-size:12px;line-height:1.5;color:#111;flex-wrap:wrap}
 .care-permalink-label{font-weight:400;flex:none}
 .care-permalink-url{min-width:0;max-width:min(65vw,680px);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#111!important;font-weight:700!important;text-decoration:underline;text-underline-offset:2px}
 .care-permalink-domain{font-weight:700;overflow-wrap:anywhere;min-width:0}
 .care-permalink .care-permalink-button{display:inline-flex;align-items:center;justify-content:center;flex:none;box-sizing:border-box;min-height:30px!important;height:30px!important;margin:0!important;padding:4px 10px!important;border:1px solid #111!important;border-radius:0!important;background:#fff!important;color:#111!important;font:inherit;font-weight:600;line-height:20px!important;cursor:pointer;text-decoration:none!important}
 .care-permalink .care-permalink-ok{background:var(--care-ui-accent,#e2f755)!important}
 .care-permalink .care-permalink-input{box-sizing:border-box;width:clamp(150px,28vw,420px)!important;max-width:100%!important;min-width:0;min-height:32px!important;height:32px!important;max-height:32px!important;margin:0!important;padding:5px 8px!important;border:1px solid #111!important;border-radius:0;background:#fff;color:#111;font:inherit;font-weight:700;line-height:20px!important}
 .care-permalink-open{display:inline-flex;align-items:center;justify-content:center;flex:none;padding:4px;color:#111!important}
 .care-permalink :is(button,input,a):focus-visible{outline:1px solid #111;outline-offset:1px;box-shadow:none}
 @media(max-width:600px){.care-permalink{gap:6px}.care-permalink-url{max-width:calc(100vw - 150px)}.care-permalink .care-permalink-input{flex:1 1 160px;width:160px!important}.care-permalink-domain{max-width:100%}}
 .care-permalink-reason{font-size:11px;color:#555}.care-permalink button:disabled{opacity:.55;cursor:default}
</style>
