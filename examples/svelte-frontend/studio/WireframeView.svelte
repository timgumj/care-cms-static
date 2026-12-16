<script>
 import {adminText,adminLabel} from './admin-i18n.js';
 import {isContainer} from './builder-tree.js';
 import BuilderIcon from './BuilderIcon.svelte';
 import {layerHint} from './builder-navigation.js';
 let {nodes,sources,selected,label,language='en',compact=false,moving=false,adding=false,dragging=false,select,action,start,end,valid,drop,addTo}=$props();
 const t=(en,de)=>adminText(en,de,language);
 const visible=node=>node.type!=='text';
 const canMove=node=>moving&&node.tag!=='img'&&node.tag!=='main'&&node.type!=='locked';
 let target=$state('');
 function over(e,spot){if(!valid(spot))return;e.preventDefault();e.stopPropagation();target=spot.target+spot.position;}
 function land(e,spot){e.preventDefault();e.stopPropagation();target='';drop(spot);}
</script>
<section class="wireframe-view" class:compact aria-label={t('Page wireframe','Seitenstruktur')}>
 {#if !compact}<header><strong>{t('Wireframe','Strukturansicht')}</strong><span>{t('The same page, shown as editable blocks.','Dieselbe Seite als bearbeitbare Bausteine.')}</span></header>{/if}
 {#snippet blocks(items,depth)}
 {#each items.filter(visible) as node (node.id)}
  {#if dragging&&valid({target:node.id,position:'before'})}<div class="wire-drop" class:over={target===node.id+'before'} role="group" aria-label={t('Drop before ','Davor ablegen: ')+label(node)} ondragover={e=>over(e,{target:node.id,position:'before'})} ondrop={e=>land(e,{target:node.id,position:'before'})}>{t('Drop here','Hier ablegen')}</div>{/if}
  <div class="wire-block" class:current={selected===node.id} class:wire-container={!!node.children?.some(visible)} style={'--depth:'+Math.min(depth,5)}>
   <div class="wire-header">
    {#if canMove(node)}<button draggable="true" title={t("Drag block","Baustein ziehen")} aria-label={t('Drag ','Ziehen: ')+label(node)} ondragstart={e=>start(e,{kind:'move',id:node.id})} ondragend={end}><BuilderIcon name="drag" size={15}/></button>{/if}
    <button class="wire-select" aria-label={t('Edit ','Bearbeiten: ')+label(node)} onclick={()=>select(node.id)}><BuilderIcon name={node.tag==='img'?'image':/^h[1-6]$|^p$/.test(node.tag)?'text':'section'} size={15}/><strong>{label(node)}</strong><small>{layerHint(node,sources)}</small></button>
    <button title={t("Block settings","Baustein-Einstellungen")} aria-label={t('Settings: ','Einstellungen: ')+label(node)} onclick={()=>select(node.id)}><BuilderIcon name="settings" size={15}/></button>
    {#if adding&&node.type!=='locked'&&node.tag!=='main'}<button title={t("Duplicate block","Baustein duplizieren")} aria-label={t('Duplicate ','Duplizieren: ')+label(node)} onclick={()=>action(node.id,'duplicate')}><BuilderIcon name="duplicate" size={15}/></button><button title={t("Delete block","Baustein löschen")} aria-label={t('Delete ','Löschen: ')+label(node)} onclick={()=>action(node.id,'remove')}><BuilderIcon name="trash" size={15}/></button>{/if}
   </div>
   {#if node.children?.some(visible)}<div class="wire-children">{@render blocks(node.children,depth+1)}</div>{/if}
   {#if adding&&isContainer(node)}<button class="wire-add" title={t('Add element inside ','Element hinzufügen: ')+label(node)} aria-label={t('Add element inside ','Element hinzufügen: ')+label(node)} onclick={()=>addTo(node.id)}><BuilderIcon name="plus" size={14}/>{t('Add element','Element hinzufügen')}</button>{/if}
   {#if dragging&&valid({target:node.id,position:'inside'})}<div class="wire-drop" class:over={target===node.id+'inside'} role="group" aria-label={t('Drop inside ','Darin ablegen: ')+label(node)} ondragover={e=>over(e,{target:node.id,position:'inside'})} ondrop={e=>land(e,{target:node.id,position:'inside'})}>{t('Drop inside','Darin ablegen')}</div>{/if}
  </div>
 {/each}
 {/snippet}
 {@render blocks(nodes,0)}
</section>
<style>
 .wireframe-view{padding:22px;background:#f5f5f5;min-height:100%;box-sizing:border-box;font:13px/1.5 'Inter', Arial, sans-serif;color:#111}.wireframe-view>header{display:flex;gap:14px;align-items:center;margin-bottom:20px}.wireframe-view>header span{font-size:12px;color:#666666}.wire-block{margin:10px 0;border:1px solid #dddddd;border-radius:6px;overflow:hidden;background:#fff}.wire-block.current{border-color:#111;box-shadow:0 0 0 1px #111}.wire-header{display:flex;align-items:center;gap:3px;padding:7px;background:#fff;min-height:35px}.wire-container>.wire-header{background:#f5f5f5;border-bottom:1px solid #dddddd}.wire-header button{display:inline-flex;align-items:center;justify-content:center;flex:none;width:29px;height:29px;background:transparent;border:0;border-radius:4px;padding:4px;color:#111;cursor:pointer}.wire-header button:hover,.wire-header button:focus-visible{background:#E2F755;outline:1px solid #111}.wire-header button.wire-select{justify-content:flex-start;gap:9px;min-width:0;flex:1;width:auto;text-align:left}.wire-select small{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;color:#666666;font-weight:400}.wire-select strong{white-space:nowrap}.wire-children{padding:3px 14px 9px}.wire-drop{height:28px;display:grid;place-items:center;border:1px dashed #666666;margin:5px;background:#ffffff;font-size:11px}.wire-drop.over{background:#E2F755;border:2px solid #111}
 .wire-add{display:flex;align-items:center;gap:6px;justify-content:center;margin:8px auto;padding:5px 10px;border:1px solid #dddddd;border-radius:4px;background:#fff;color:#666666;font:11px 'Inter', Arial, sans-serif;cursor:pointer}.wire-add:hover{background:#E2F755;color:#111;border-color:#111}
 .wireframe-view.compact{padding:8px;background:#fff;font-size:12px;min-height:0}.compact .wire-block{margin:6px 0;border-radius:0}.compact .wire-children{padding:0 6px 5px}.compact .wire-header{flex-wrap:wrap;padding:5px;gap:2px}.compact .wire-header .wire-select{flex:1 1 calc(100% - 62px);display:grid;grid-template-columns:15px minmax(0,1fr);gap:3px 6px;min-height:32px}.compact .wire-select strong{overflow:hidden;text-overflow:ellipsis}.compact .wire-select small{grid-column:2;font-size:10px;max-width:100%}.compact .wire-header button{width:24px;height:24px}.compact .wire-add{max-width:calc(100% - 12px);white-space:normal}

 .wireframe-view .wire-block{position:relative;min-width:0;border:0;border-radius:0;box-shadow:none;background:#fff;overflow:visible}
 .wireframe-view .wire-header{border:1px solid #ddd;background:#fff;border-radius:0}
 .wireframe-view .wire-block.current>.wire-header,.wireframe-view .wire-block:hover:not(:has(.wire-block:hover))>.wire-header{border-color:#111}
 .wireframe-view .wire-children{margin-inline-start:13px;padding:0 0 0 9px;border-inline-start:1px solid #ddd}
 .wireframe-view .wire-children>.wire-block::before{content:'';position:absolute;inset-inline-start:-10px;top:20px;width:9px;border-top:1px solid #ddd;pointer-events:none}
 .wireframe-view .wire-header button,.wireframe-view .wire-header button:hover{--care-button-surface:#fff;--care-button-ink:#111;background:#fff;color:#111;outline:none;border-radius:0}
 .wireframe-view .wire-header button:focus-visible{outline:1px solid #111;outline-offset:-1px;background:#fff}
 .wireframe-view .wire-add,.wireframe-view .wire-add:hover{background:#fff;color:#111;border-radius:0}
 .wireframe-view .wire-add:hover{border-color:#111}
 .wireframe-view .wire-drop.over{background:#fff;border:1px solid #111}
</style>
