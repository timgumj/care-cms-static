<script>
 let {node, fields, imageSettings={}, preview=false, hiddenSections=[]}=$props();
 const escapeText=value=>String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
 let svgText=$derived(node.type==='svgText'?node.html.replace('{{care:text}}',()=>escapeText(fields[node.field])).replace('{{care:field}}',()=>preview?` data-care-field="${escapeText(node.field)}"`:''):'');
 let attrs=$derived({...node.attrs,...(node.sectionId?{...(preview?{'data-care-section':node.sectionId}:{}),hidden:hiddenSections.includes(node.sectionId)}:{}),...(node.repeat?{'data-care-repeat-field':node.repeat.countField,'data-care-repeat-index':node.repeat.index,hidden:node.repeat.index>=Number(fields[node.repeat.countField]||0)}:{}),...(node.linkField?{href:fields[node.linkField],...(preview?{'data-care-link':node.linkField}:{})}:{}),...(preview&&node.field?{'data-care-field':node.field,'data-care-alt':node.altField||''}:{})});
 let imageStyle=$derived.by(()=>{
  const settings=imageSettings[node.field]||{},styles=[];
  if(settings.width&&settings.width!=='auto')styles.push(`width:100%;max-width:${settings.width}px;height:auto`);
  if(settings.ratio&&settings.ratio!=='auto')styles.push(`aspect-ratio:${settings.ratio.replace(':',' / ')};object-fit:cover`);
  if(settings.focusX!==undefined&&settings.focusY!==undefined)styles.push(`object-position:${settings.focusX}% ${settings.focusY}%`);
  if(settings.filter&&settings.filter!=='none')styles.push(`filter:${({grayscale:'grayscale(1)',sepia:'sepia(1)',contrast:'contrast(1.2)'})[settings.filter]||''}`);
  if(settings.align==='left')styles.push('display:block;margin-left:0;margin-right:auto');
  if(settings.align==='center')styles.push('display:block;margin-left:auto;margin-right:auto');
  if(settings.align==='right')styles.push('display:block;margin-left:auto;margin-right:0');
  return [node.attrs?.style||'',...styles].filter(Boolean).join(';');
 });
</script>
{#if !node.sectionId || preview || !hiddenSections.includes(node.sectionId)}
{#if node.type==='literal'}{node.text}
{:else if node.type==='art'}{@html node.html}
{:else if node.type==='svgText'}{@html svgText}
{:else if node.type==='image'}<img {...attrs} src={fields[node.field]} alt={fields[node.altField]||''} style={imageStyle}>
{:else if ['img','br','hr','input','source','wbr'].includes(node.tag)}<svelte:element this={node.tag} {...attrs}/>
{:else}<svelte:element this={node.tag} {...attrs}>
 {#if node.type==='text'}{@html fields[node.field]||''}
 {:else}{#each node.children||[] as child}<svelte:self node={child} {fields} {imageSettings} {preview} {hiddenSections}/>{/each}{/if}
 </svelte:element>
{/if}

{/if}
