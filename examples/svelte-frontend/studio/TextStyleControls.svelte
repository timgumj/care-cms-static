<script>
 import {textDefinitions,textDevices} from './text-definitions.js';
 let {style=$bindable(),expanded=true,language='en',defaultColour='#111111',onstart=()=>{},onchange=()=>{},onfinish=()=>{},onreset=()=>{},ondevice=()=>{}}=$props();
 const fields=textDefinitions.styleFields;
 const label=field=>field.label[language]||field.label.en;
</script>
<details class="typography-panel" open={expanded} data-text-definition-version={textDefinitions.version}><summary>{language==='de'?'Typografie':'Typography'}</summary>
 {#each Object.entries(fields) as [key,field]}
  {#if field.control==='select'}
   <label>{label(field)}<select aria-label={'Text '+(key==='family'?'font family':key==='weight'?'font weight':'alignment')} bind:value={style[key]} onfocus={onstart} onchange={()=>{onchange();onfinish();}}>{#each field.options as option}<option value={option.value}>{option.label[language]||option.label.en}{key==='weight'&&option.value?' · '+option.value:''}</option>{/each}</select></label>
  {:else if field.control==='responsive-number'}
   <fieldset><legend>{label(field)} · {field.unit}</legend><div class="responsive">{#each textDevices as device}<label>{device}<input aria-label={device+' text size'} type="number" min={field.min} max={field.max} step={field.step} placeholder="Auto" bind:value={style.sizes[device]} onfocus={()=>{onstart();ondevice(device);}} oninput={onchange} onblur={onfinish}></label>{/each}</div><small>{language==='de'?'Leer übernimmt die geerbte Größe. Überschriftenebene und sichtbare Größe sind unabhängig.':'Blank uses the inherited size. Heading level is separate from visual size.'}</small></fieldset>
  {:else if field.control==='number'}
   <label>{label(field)}{field.unit?' · '+field.unit:''}<input aria-label={key==='lineHeight'?'Text line height':'Text space below'} type="number" min={field.min} max={field.max} step={field.step} placeholder="Auto" bind:value={style[key]} onfocus={onstart} oninput={onchange} onblur={onfinish}></label>
  {:else if field.control==='color'}
   <label>{label(field)}<span class="colour"><input aria-label="Text colour" type="color" value={style.color||defaultColour} onfocus={onstart} oninput={e=>{style.color=e.currentTarget.value;onchange();}} onblur={onfinish}><span>{style.color||(language==='de'?'Website-Standard':'Website default')}</span></span></label>
  {/if}
 {/each}
 <button class="reset-type" onclick={onreset}>↗ {language==='de'?'Website-Typografie übernehmen':'Reset to website typography'}</button>
</details>
<style>
 details{padding-top:14px;margin:18px 0;border-top:1px solid #ddd}summary{font-size:13px;font-weight:600;cursor:pointer;margin-bottom:12px}label{display:block;font-size:12px;color:#333;font-weight:500;margin:0 0 16px}select,input{display:block;width:100%;min-width:0;margin-top:6px;padding:9px;border:1px solid #ccc;background:#fff;color:#111;font:inherit;box-sizing:border-box}fieldset{padding:0;border:0;margin:0 0 16px}legend{padding:0;font-size:12px;color:#333;font-weight:500;margin-bottom:6px}.responsive{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px}.responsive label{margin:0;text-transform:capitalize;font-size:11px}.responsive input{padding:8px 5px;text-align:center}small{display:block;color:#666;font-size:11px;line-height:1.45;margin-top:8px}.colour{display:flex;align-items:center;gap:12px;margin-top:7px}.colour input{width:40px;height:36px;border:1px solid #aaa;padding:3px;margin:0}.reset-type{font:12px 'Hanken Grotesk',Arial,sans-serif;width:100%;margin-bottom:8px;padding:8px;border:1px solid #111;color:#111;background:#fff;cursor:pointer}
</style>
