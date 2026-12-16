<script>
 import {adminText,adminLabel,adminDevice} from './admin-i18n.js';
 import {devices,newBox,numeric} from './box-model.js';
 let {value=$bindable(newBox()),device='desktop',label='Module',grid=false,inspector=false,language='en',onstart=()=>{},onchange=()=>{},onfinish=()=>{}}=$props();
 const t=(en,de)=>adminText(en,de,language);
 function current(){return value[device]||(value[device]={});}
 function set(key,value){current()[key]=value;onchange();}
</script>
{#snippet edges()}
 {#each [['margin',t('Margin','Außenabstand')],['padding',t('Padding','Innenabstand')]] as [prefix,title]}
  <fieldset><legend>{title} · px</legend>
   <div class="edges">{#each [['Top','Oben'],['Right','Rechts'],['Bottom','Unten'],['Left','Links']] as [side,de]}
    {@render number(prefix+side,t(side,de),label+' '+device+' '+prefix+' '+side.toLowerCase())}
   {/each}</div>
  </fieldset>
 {/each}
{/snippet}

{#snippet number(key,title,accessibleName=label+' '+title)}
 <label>{title}<input aria-label={accessibleName} type="number" min={numeric[key][0]} max={numeric[key][1]} placeholder="Auto" value={current()[key]??''} onfocus={onstart} oninput={e=>set(key,e.currentTarget.value===''?null:e.currentTarget.valueAsNumber)} onblur={onfinish}></label>
{/snippet}

{#snippet sizing()}
 <div class="pair">
  {@render number('width',t('Width · %','Breite · %'),label+' width')}
  {@render number('maxWidth',t('Max width · px','Max. Breite · px'),label+' max width')}
 </div>
 {@render number('minHeight',t('Minimum height · px','Min. Höhe · px'),label+' minimum height')}
 <label>{t('Position within parent','Position im Elternelement')}<select aria-label={label+' position'} value={current().position||''} onfocus={onstart} onchange={e=>{set('position',e.currentTarget.value||null);onfinish();}}>
  <option value="">{t('Inherit / use margins','Erben / Außenabstand verwenden')}</option><option value="start">{t('Left','Links')}</option><option value="center">{t('Centre','Mitte')}</option><option value="end">{t('Right','Rechts')}</option>
 </select></label>
{/snippet}

{#snippet background()}
 <label>{t('Background colour','Hintergrundfarbe')}<input aria-label={label+' background'} type="color" value={current().background||'#ffffff'} onfocus={onstart} oninput={e=>set('background',e.currentTarget.value)} onblur={onfinish}></label>
 <button onclick={()=>{onstart();set('background',null);onfinish();}}>{t('Use default background','Standardhintergrund verwenden')}</button>
{/snippet}

{#snippet border()}
 <div class="pair">
  {@render number('radius',t('Corner radius','Eckenradius'),label+' Corner radius')}
  {@render number('borderWidth',t('Border width','Rahmenbreite'),label+' Border width')}
 </div>
 <label>{t('Border colour','Rahmenfarbe')}<input aria-label={label+' border colour'} type="color" value={current().borderColor||'#111111'} onfocus={onstart} oninput={e=>set('borderColor',e.currentTarget.value)} onblur={onfinish}></label>
{/snippet}

{#snippet visibility()}
 {@render number('opacity',t('Opacity · %','Deckkraft · %'),label+' Opacity · %')}
 {#if !inspector}<label>{t('Visibility','Sichtbarkeit')}<select aria-label={label+' visibility'} value={current().hidden==null?'':current().hidden?'hidden':'visible'} onfocus={onstart} onchange={e=>{set('hidden',e.currentTarget.value===''?null:e.currentTarget.value==='hidden');onfinish();}}>
  <option value="">{t('Inherit','Erben')}</option><option value="visible">{t('Visible','Sichtbar')}</option><option value="hidden">{t('Hidden on this device and smaller','Auf diesem und kleineren Geräten ausgeblendet')}</option>
 </select></label>{/if}
{/snippet}

{#snippet reset()}
 <button class="reset" onclick={()=>{onstart();value[device]={};onchange();onfinish();}}>
  {t('Reset spacing and appearance','Abstände und Gestaltung zurücksetzen')}
 </button>
{/snippet}

<div class="box-controls" class:grouped={inspector}>
 {#if inspector}
  <details class="panel-section" data-setting-group="sizing"><summary>{t('Sizing','Größe')}</summary><div class="section-fields">{@render sizing()}</div></details>
  <details class="panel-section" data-setting-group="spacing"><summary>{t('Spacing','Abstände')}</summary><div class="section-fields">
   {@render edges()}
   {#if grid}{@render number('gap',t('Column gap · px','Spaltenabstand · px'),label+' gap')}{/if}
  </div></details>
  <details class="panel-section" data-setting-group="background"><summary>{t('Background','Hintergrund')}</summary><div class="section-fields">{@render background()}</div></details>
  <details class="panel-section" data-setting-group="border"><summary>{t('Border','Rahmen')}</summary><div class="section-fields">{@render border()}</div></details>
  <details class="panel-section" data-setting-group="opacity"><summary>{t('Opacity','Deckkraft')}</summary><div class="section-fields">{@render visibility()}</div></details>
  <div class="section-fields box-reset">{@render reset()}</div>
 {:else}
  <p class="hint">{label} · {adminDevice(device,language)}. {t('Blank inherits the larger device or theme default.','Leer übernimmt das größere Gerät oder die Theme-Vorgabe.')}</p>
  {@render edges()}
  {@render sizing()}
  {#if grid}{@render number('gap',t('Column gap · px','Spaltenabstand · px'),label+' gap')}{/if}
  <details><summary>{t('Background, border & visibility','Hintergrund, Rahmen und Sichtbarkeit')}</summary>
   {@render background()}
   {@render border()}
   {@render visibility()}
  </details>
  {@render reset()}
 {/if}
</div>
<style>
 .box-controls,.box-controls *{box-sizing:border-box}.box-controls{display:grid;gap:12px}.box-controls fieldset{margin:0;padding:12px;border-color:#dddddd;border-radius:6px;background:#ffffff}.box-controls legend{font-weight:600;color:#111111}.box-controls .edges{gap:10px}.box-controls .pair{gap:10px;align-items:start}.box-controls label{margin:0;min-width:0;line-height:1.5}.box-controls input,.box-controls select{min-height:36px;border-color:#dddddd;border-radius:4px;padding:8px}.box-controls input:focus,.box-controls select:focus{outline:2px solid #E2F755;outline-offset:1px;border-color:#111}.box-controls details{margin-top:4px;padding-top:12px}.box-controls details[open]{display:grid;gap:12px}.box-controls button{border-radius:4px;padding:10px}.box-controls .hint{margin:0;color:#666666}.box-controls .reset{margin-top:0}
 .box-controls{font-size:12px}.hint{font-size:12px;color:#555;line-height:1.5}fieldset{border:1px solid #ccc;padding:10px;margin:12px 0 16px}legend{font-size:12px;padding:0 4px}.edges{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.pair{display:grid;grid-template-columns:1fr 1fr;gap:8px}label{display:block;font-size:12px;margin:0 0 12px;color:#333}input,select{display:block;width:100%;min-width:0;padding:8px;border:1px solid #bbb;background:#fff;margin-top:5px;color:#111;font:inherit}input[type=color]{height:35px;padding:2px}button{border:1px solid #111;padding:7px;background:#E2F755;color:#111;cursor:pointer;font:inherit;max-width:100%}.reset{margin-top:15px;width:100%}details{border-top:1px solid #ccc;padding-top:12px}summary{cursor:pointer;margin-bottom:12px;font-weight:600}

 .box-controls.grouped{display:block}
 .box-controls.grouped fieldset{border:0;padding:0;margin:0 0 12px}
 .box-controls.grouped legend{font-weight:550;padding:0;margin-bottom:5px}
 .box-controls.grouped label{margin:0 0 10px}
 .grouped .edges{grid-template-columns:repeat(4,minmax(0,1fr));gap:5px}
 .grouped .edges label{margin:0}
 .grouped .edges input{padding-inline:4px}
 .grouped .reset,.grouped button{background:#fff;text-align:start;width:auto}
 .grouped button:hover{background:#f4f4f1}
</style>
