<script>
 import BuilderIcon from './BuilderIcon.svelte';
 import {adminText,adminDevice} from './admin-i18n.js';
 let {element,sources={},device='desktop',language='en',onstart=()=>{},onchange=()=>{},ondevice=()=>{}}=$props();
 const t=(en,de)=>adminText(en,de,language);
 const devices=['desktop','tablet','mobile'];
 let attributeName=$state(''),attributeValue=$state('');
 const current=key=>element.props?.[key]??sources[element.source]?.attrs?.[key]??'';
 function setProp(key,value){onstart();element.props??={};if(value||current(key))element.props[key]=value;else delete element.props[key];onchange();}
 function setOption(key,value){element.advanced={...element.advanced,[key]:value};onchange();}
 function visible(d){if(element.advanced?.visibility)return element.advanced.visibility[d];let hidden=false;for(const item of devices){hidden=element.box?.[item]?.hidden??hidden;if(item===d)break;}return !hidden;}
 function visibility(d,value){onstart();setOption('visibility',{...Object.fromEntries(devices.map(item=>[item,visible(item)])),[d]:value});}
 function addAttribute(){const key=attributeName.trim();if(!key||!attributeValue.trim())return;onstart();setOption('attributes',{...element.advanced?.attributes,[key]:attributeValue.trim()});attributeName=attributeValue='';}
 function removeAttribute(key){onstart();const attrs={...element.advanced?.attributes};delete attrs[key];setOption('attributes',attrs);}
</script>

<details class="panel-section" data-setting-group="visibility" open>
 <summary>{t('Device visibility','Gerätesichtbarkeit')}</summary>
 <div class="section-fields advanced-visibility">
  <p>{t('Show this element on','Dieses Element anzeigen auf')}</p>
  {#each devices as d}<label class="device-visibility"><BuilderIcon name={d} size={17}/><span>{adminDevice(d,language)}</span><input type="checkbox" aria-label={t('Visible on ','Sichtbar auf ')+adminDevice(d,language)} checked={visible(d)} onchange={e=>visibility(d,e.currentTarget.checked)}></label>{/each}
  <small>{t("Each device is independent. Hidden elements remain available in Page outline.","Jedes Gerät ist unabhängig. Ausgeblendete Elemente bleiben in Seitenübersicht verfügbar.")}</small>
 </div>
</details>
<details class="panel-section" data-setting-group="attributes">
 <summary>{t('Identity & attributes','Kennung und Attribute')}</summary>
 <div class="section-fields advanced-attributes">
  <label>{t('Element ID','Element-ID')}<input aria-label={t('Element ID','Element-ID')} value={current('id')} placeholder="section-name" maxlength="100" onfocus={onstart} onchange={e=>setProp('id',e.currentTarget.value.trim())}></label>
  <label>{t('CSS classes','CSS-Klassen')}<input aria-label={t('CSS classes','CSS-Klassen')} value={element.advanced?.classes||''} placeholder="section-name" maxlength="300" onfocus={onstart} oninput={e=>setOption('classes',e.currentTarget.value)}></label>
  <label>{t('Title attribute','Titelattribut')}<input aria-label={t('Title attribute','Titelattribut')} value={current('title')} maxlength="500" onfocus={onstart} onchange={e=>setProp('title',e.currentTarget.value)}></label>
  <small>{t('Theme classes stay in place. Add accessibility labels or data attributes for integrations.','Theme-Klassen bleiben erhalten. Barrierefreie Beschriftungen oder Datenattribute für Integrationen ergänzen.')}</small>
  {#each Object.entries(element.advanced?.attributes||{}) as [key,value] (key)}<div class="attribute-row"><span><strong>{key}</strong><small>{value}</small></span><button type="button" aria-label={t('Remove attribute ','Attribut entfernen: ')+key} onclick={()=>removeAttribute(key)}><BuilderIcon name="trash" size={15}/></button></div>{/each}
  <label>{t('Attribute name','Attributname')}<input aria-label={t('Attribute name','Attributname')} bind:value={attributeName} placeholder="aria-label / data-name" maxlength="50"></label>
  <label>{t('Attribute value','Attributwert')}<input aria-label={t('Attribute value','Attributwert')} bind:value={attributeValue} maxlength="500"></label>
  <button type="button" disabled={!attributeName.trim()||!attributeValue.trim()} onclick={addAttribute}>{t('Add attribute','Attribut hinzufügen')}</button>
 </div>
</details>
<details class="panel-section" data-setting-group="css">
 <summary>{t('Custom CSS','Eigenes CSS')}</summary>
 <div class="section-fields advanced-css">
  <div class="css-devices" role="group" aria-label={t('CSS device','CSS-Gerät')}>{#each devices as d}<button type="button" aria-pressed={device===d} title={adminDevice(d,language)} aria-label={t('CSS for ','CSS für ')+adminDevice(d,language)} onclick={()=>ondevice(d)}><BuilderIcon name={d} size={16}/></button>{/each}</div>
  <label>{adminDevice(device,language)}<textarea aria-label={t("Block CSS","Baustein-CSS")} rows="8" maxlength="4000" spellcheck="false" value={element.advanced?.css?.[device]||''} placeholder="color: #111111;" onfocus={onstart} oninput={e=>setOption('css',{...element.advanced?.css,[device]:e.currentTarget.value})}></textarea></label>
  <small>{t('Declarations apply only to this element. Use property: value; without selectors. Smaller devices inherit larger device CSS.','Deklarationen gelten nur für dieses Element. Eigenschaft: Wert; ohne Selektoren verwenden. Kleinere Geräte erben CSS größerer Geräte.')}</small>
 </div>
</details>

<style>
 .section-fields label:not(.device-visibility){display:grid;gap:6px;min-width:0}.advanced-attributes input{box-sizing:border-box;width:100%;min-width:0;min-height:32px;padding:6px 8px;border:1px solid #aaa;background:#fff;color:#111;font:12px Inter,Arial,sans-serif}.advanced-attributes{display:grid;gap:12px}.css-devices button[aria-pressed=true]{--care-button-surface:#e2f755;--care-button-ink:#111}
 .section-fields p{margin:0;font-size:12px;color:#111}.section-fields small{font-size:11px;line-height:1.55;color:#555}.advanced-visibility .device-visibility{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #ddd}.device-visibility span{flex:1}.device-visibility input{width:16px;height:16px;margin:0;accent-color:#111}.css-devices{display:flex;gap:6px}.css-devices button,.attribute-row button{display:inline-flex;align-items:center;justify-content:center;min-height:30px;min-width:30px;padding:5px;border:1px solid #aaa;background:#fff;color:#111;cursor:pointer}.css-devices button[aria-pressed=true]{border-color:#111;background:#e2f755}.advanced-css textarea{box-sizing:border-box;width:100%;min-height:160px;padding:10px;border:1px solid #aaa;background:#fff;color:#111;font:12px/1.7 Consolas,monospace;resize:vertical;tab-size:2}.attribute-row{display:flex;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid #ddd;min-width:0}.attribute-row span{flex:1;min-width:0;overflow-wrap:anywhere}.attribute-row small{display:block}.attribute-row strong{font-size:12px;font-weight:600}
</style>
