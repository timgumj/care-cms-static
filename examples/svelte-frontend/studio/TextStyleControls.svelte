<script>
 import {adminText,adminLabel,adminDevice} from './admin-i18n.js';
 import {textDefinitions,textDevices} from './text-definitions.js';
 import BuilderIcon from './BuilderIcon.svelte';
 let {style=$bindable(),expanded=true,inspector=false,language='en',defaultColour='#111111',onstart=()=>{},onchange=()=>{},onfinish=()=>{},onreset=()=>{},ondevice=()=>{}}=$props();
 const sliderId=$props.id();
 const fields=textDefinitions.styleFields,t=(en,de)=>adminText(en,de,language);
 const label=field=>adminLabel(field.label,language);
 const names={family:'font family',weight:'font weight',align:'alignment',lineHeight:'line height',spaceAfter:'space below',color:'colour'};
 const aria=key=>'Text '+(names[key]||key);
 function set(key,value){onstart();style[key]=value;onchange();onfinish();}
</script>
<details class="typography-panel" class:panel-section={inspector} open={expanded} data-setting-group={inspector?'typography':undefined} data-text-definition-version={textDefinitions.version}>
 <summary>{#if !inspector}<BuilderIcon name="text" size={15}/>{/if}{t('Typography','Typografie')}</summary>
 {#snippet field(key)}{@const f=fields[key]}
 {#if f.control==='select'&&key==='align'}<fieldset><legend>{label(f)}</legend><div class="alignment-options">{#each f.options as option}<button type="button" class:active={style.align===option.value} title={adminLabel(option.label,language)} aria-label={'Text alignment '+option.value} aria-pressed={style.align===option.value} onclick={()=>set('align',option.value)}><BuilderIcon name={'align-'+option.value} size={17}/></button>{/each}</div></fieldset>
 {:else if f.control==='select'}<label>{label(f)}<select aria-label={aria(key)} value={style[key]??''} onfocus={onstart} onchange={e=>{const option=f.options.find(o=>String(o.value??'')===e.currentTarget.value);style[key]=option?.value??null;onchange();onfinish();}}>{#each f.options as option}<option value={option.value??''}>{adminLabel(option.label,language)}{key==='weight'&&option.value?' · '+option.value:''}</option>{/each}</select></label>
 {:else if f.control==='responsive-number'}<fieldset><legend>{label(f)} · {f.unit}</legend><div class="responsive">{#each textDevices as device}<label>{adminDevice(device,language)}<input aria-label={device+' text size'} type="number" min={f.min} max={f.max} step={f.step} placeholder="Auto" bind:value={style.sizes[device]} onfocus={()=>{onstart();ondevice(device);}} oninput={onchange} onblur={onfinish}></label>{/each}</div><small>{t('Blank inherits the website or larger device.','Leer übernimmt die Website oder das größere Gerät.')}</small></fieldset>
 {:else if key==='variableWeight'}<div class="variable-weight">
  <label for={sliderId}>{label(f)}</label>
  <div class="weight-control">
   <input id={sliderId} aria-label="Variable weight slider" type="range" min="100" max="900" step="1" value={style.variableWeight??(style.weight||400)} onpointerdown={onstart} onkeydown={e=>{if(e.key.startsWith('Arrow')||['Home','End','PageUp','PageDown'].includes(e.key))onstart();}} oninput={e=>{style.variableWeight=Number(e.currentTarget.value);onchange();}} onblur={onfinish}>
   <input aria-label={aria(key)} type="number" min={f.min} max={f.max} step={f.step} placeholder="Auto" bind:value={style[key]} onfocus={onstart} oninput={onchange} onblur={onfinish}>
  </div>
 </div>
 {:else if f.control==='number'}<label>{label(f)}{f.unit?' · '+f.unit:''}<input aria-label={aria(key)} type="number" min={f.min} max={f.max} step={f.step} placeholder="Auto" bind:value={style[key]} onfocus={onstart} oninput={onchange} onblur={onfinish}></label>
 {:else if f.control==='color'}<label>{label(f)}<span class="colour"><input aria-label={aria(key)} type="color" value={style[key]||defaultColour} onfocus={onstart} oninput={e=>{style[key]=e.currentTarget.value;onchange();}} onblur={onfinish}><span>{style[key]||t('Website default','Website-Standard')}</span><button type="button" title={t('Reset colour','Farbe zurücksetzen')} aria-label={t('Reset ','Zurücksetzen: ')+label(f)} onclick={()=>set(key,'')}><BuilderIcon name="undo" size={14}/></button></span></label>{/if}
 {/snippet}
 <div class:section-fields={inspector}>
  {#each ['family','weight','variableWeight','sizes','color','lineHeight','letterSpacing','align','spaceAfter'] as key}{@render field(key)}{/each}
  <details class="type-extra" class:panel-section={inspector}><summary>{t('Style, wrapping & direction','Stil, Umbruch und Textrichtung')}</summary><div class:section-fields={inspector}>{#each ['transform','fontStyle','decoration','wrap','direction','hyphens','opticalSizing'] as key}{@render field(key)}{/each}</div></details>
  <details class="type-extra" class:panel-section={inspector}><summary>{t('Columns, shadow & stroke','Spalten, Schatten und Kontur')}</summary><div class:section-fields={inspector}>{#each ['columns','shadow','strokeWidth','strokeColor'] as key}{@render field(key)}{/each}</div></details>
  <button class="reset-type" onclick={onreset}><BuilderIcon name="undo" size={14}/>{t('Reset to website typography','Website-Typografie übernehmen')}</button>
 </div>
</details>
<style>
 details{padding-top:14px;margin:18px 0;border-top:1px solid #ddd}summary{font-size:13px;font-weight:600;cursor:pointer;margin-bottom:12px;display:flex;align-items:center;gap:8px}label{display:block;font-size:12px;color:#333;font-weight:500;margin:0 0 16px}select,input{display:block;width:100%;min-width:0;margin-top:6px;padding:9px;border:1px solid #ccc;background:#fff;color:#111;font:inherit;box-sizing:border-box}fieldset{padding:0;border:0;margin:0 0 16px}legend{padding:0;font-size:12px;color:#333;font-weight:500;margin-bottom:6px}.responsive{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px}.responsive label{margin:0;text-transform:capitalize;font-size:11px}.responsive input{padding:8px 5px;text-align:center}small{display:block;color:#666;font-size:11px;line-height:1.45;margin-top:8px}.colour{display:flex;align-items:center;gap:8px;margin-top:7px}.colour input{width:36px;height:34px;border:1px solid #aaa;padding:3px;margin:0}.colour button{margin-left:auto;border:0;background:#ffffff;padding:6px;cursor:pointer}.reset-type{display:flex;justify-content:center;align-items:center;gap:8px;font:12px 'Inter', Arial, sans-serif;width:100%;margin-bottom:8px;padding:8px;border:1px solid #111;color:#111;background:#fff;cursor:pointer}.weight-control{display:grid;grid-template-columns:1fr 72px;gap:12px;align-items:center}.weight-control input[type=range]{appearance:none;padding:0;height:1px;min-height:1px;background:#111;border:0;accent-color:#111}.weight-control input[type=range]::-webkit-slider-thumb{appearance:none;width:12px;height:12px;border:1px solid #111;border-radius:50%;background:#111}.alignment-options{display:flex;gap:5px}.alignment-options button{display:grid;place-items:center;min-width:31px;height:31px;border:1px solid #dddddd;background:#fff;color:#666666;cursor:pointer;border-radius:3px}.alignment-options button.active{background:#E2F755;color:#111;border-color:#111}.type-extra{margin-top:8px}button:focus-visible,input:focus-visible,select:focus-visible{outline:2px solid #111;outline-offset:2px}

 .weight-control input[type=range]::-moz-range-thumb{width:12px;height:12px;border:0;border-radius:50%;background:#111}
 .variable-weight{margin-bottom:14px}
 .variable-weight label{margin-bottom:2px}
 .panel-section label,.panel-section legend{font-weight:400}
 .panel-section .type-extra + .reset-type{margin:12px 0 0;width:auto;text-align:start}
 .panel-section :where(label,fieldset){margin-bottom:12px}
</style>
