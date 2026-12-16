<script>
 import {adminText,adminLabel,adminDevice} from './admin-i18n.js';
 import {onMount} from 'svelte';
 import BuilderIcon from './BuilderIcon.svelte';
 let {language='en',request,onpublish=()=>{}}=$props();
 const t=(en,de)=>adminText(en,de,language);
 let search=$state(''),baseline=$state(''),root=$state();
 const colours=[['primary','Accent','Akzent'],['background','Page background','Seitenhintergrund'],['text','Text','Text']];
 const placeholderColours={primary:'#55f78b',background:'#f755b3',text:'#5570f7'};
 const fonts=[['font','Body font','Textschrift'],['headingFont','Heading font','Überschriftenschrift']];
 const groups=$derived([
  ['colours',t('Colours','Farben'),colours.map(([,en,de])=>t(en,de)).join(' ')+' color background'],
  ['typography',t('Typography','Typografie'),fonts.map(([,en,de])=>t(en,de)).join(' ')+' '+t('line height heading font','Schrift Zeilenhöhe Überschrift')],
  ['spacing',t('Spacing','Abstände'),t('section padding','Abschnitt Innenabstand')],
 ].filter(([,label,words])=>(label+' '+words).toLocaleLowerCase().includes(search.trim().toLocaleLowerCase())));
 let values=$state(null),version=$state(0),busy=$state(false),error=$state(''),notice=$state('');
 const dirty=$derived(!!values&&JSON.stringify(values)!==baseline);
 async function load(){busy=true;error='';try{const data=await request('/manage/builder-design/');values=data.design;version=data.version;baseline=JSON.stringify(values);notice='';}catch(e){error=e.message;}finally{busy=false;}}
 async function save(){const invalid=root?.querySelector(':invalid');if(invalid){invalid.reportValidity();return;}busy=true;error='';notice='';try{const data=await request('/manage/builder-design/',{design:values,version});values=data.design;version=data.version;baseline=JSON.stringify(values);notice=t('Global styles published across the website.','Globale Stile auf der Website veröffentlicht.');onpublish();}catch(e){error=e.message;}finally{busy=false;}}
 onMount(load);
</script>
<section bind:this={root} class="global-styles" aria-label={t('Global styles','Globale Stile')}>
 <p>{t('Publishing global styles updates website defaults across all pages and posts.','Die Veröffentlichung aktualisiert die Website-Vorgaben für alle Seiten und Beiträge.')}</p>
 {#if error}<p role="alert">{error}</p>{/if}
 {#if values}
 <div class="style-overview"><strong>{t('Website essentials','Website-Grundlagen')}</strong><div class="palette-overview">{#each colours as [key,en,de]}<div><span class="palette-dot" style:background={values[key]||placeholderColours[key]} aria-hidden="true"></span><span>{t(en,de)}<small>{values[key]||t('Theme default','Theme-Vorgabe')}</small></span></div>{/each}</div><p style:font-family={values.font==='Inter'?'Inter, sans-serif':'inherit'}>{t('A consistent look, on every page.','Ein einheitlicher Auftritt auf jeder Seite.')}</p></div>
 <label class="drawer-search">
  <BuilderIcon name="search" size={14}/><input type="search" aria-label={t('Search global styles','Globale Stile suchen')} placeholder={t('Search global styles…','Globale Stile suchen…')} bind:value={search}>
 </label>
 <div class="global-groups">
 {#each groups as [group,label] (group)}
 <details class="panel-section" name="care-site-style" open={group==='colours'||!!search.trim()}>
 <summary>{label}</summary>
 <div class="section-fields">
 {#if group==='colours'}
 {#each colours as [key,en,de]}<label>{t(en,de)}<div class="colour-value"><input type="color" aria-label={t(en,de)+' '+t('colour picker','Farbauswahl')} value={values[key]||placeholderColours[key]} oninput={e=>values[key]=e.currentTarget.value}><input aria-label={t(en,de)+' '+t('hex colour','Hex-Farbe')} bind:value={values[key]} placeholder={t('Theme default','Theme-Vorgabe')} pattern={'#[a-fA-F0-9]{6}'}></div><button class="reset" onclick={()=>values[key]=''}>{t('Use theme default','Theme-Vorgabe')}</button></label>{/each}
 {:else if group==='typography'}
 {#each fonts as [key,en,de]}<label>{t(en,de)}<select aria-label={t(en,de)} bind:value={values[key]}>{#each ['global','Inter'] as name}<option value={name}>{name==='global'?t('Theme default','Theme-Vorgabe'):name}</option>{/each}</select></label>{/each}<label>{t('Paragraph line height','Zeilenhöhe für Absätze')}<input aria-label={t('Global line height','Globale Zeilenhöhe')} type="number" min="0.9" max="2.5" step="0.05" bind:value={values.lineHeight} placeholder="Auto"></label>
 {#each Object.entries(values.sizes) as [tag,sizes]}<fieldset><legend>{tag.toUpperCase()} · px</legend><div class="sizes">{#each ['desktop','tablet','mobile'] as device}<label>{adminDevice(device,language)}<input aria-label={'Global '+tag+' '+device} type="number" min="10" max="160" placeholder="Auto" bind:value={sizes[device]}></label>{/each}</div></fieldset>{/each}
 {:else}
 <label>{t('Section top and bottom padding · px','Abschnitt-Abstand innen oben und unten · px')}<input aria-label={t('Global section spacing','Globaler Abschnittsabstand')} type="number" min="0" max="160" placeholder="Auto" bind:value={values.sectionSpace}></label>
 {/if}
 </div>
 </details>
 {:else}<p role="status">{t('No matching global styles.','Keine passenden globalen Stile.')}</p>
 {/each}
 </div>
 <footer>{#if notice}<p role="status">{notice}</p>{:else if dirty}<p>{t('Style changes are ready to publish.','Stiländerungen sind bereit zur Veröffentlichung.')}</p>{/if}<div><button onclick={load} disabled={busy||!dirty}>{t('Discard changes','Änderungen verwerfen')}</button><button class="publish" onclick={save} disabled={busy||!dirty}>{busy?t('Publishing…','Wird veröffentlicht…'):t('Publish global styles','Globale Stile veröffentlichen')}</button></div></footer>
 {:else if !error}<p>{t('Loading styles…','Stile werden geladen…')}</p>{/if}
</section>
<style>
 .global-styles{min-height:100%;display:flex;flex-direction:column;font:12px/1.45 'Inter',Arial,sans-serif;color:#111}
 .style-overview{padding:14px;border-bottom:0}.style-overview>strong{font-size:12px}.palette-overview{display:grid;gap:10px;margin-top:12px}.palette-overview>div{display:flex;align-items:center;gap:9px}.palette-dot{height:28px;width:28px;flex:none;border:1px solid #aaa}.palette-overview small{display:block;color:#555;font-size:10px}.style-overview>p{margin:12px 0 0;font-size:14px;line-height:1.5}
 .global-styles>p,.global-groups>p{margin:0;padding:10px 14px;color:#666;font-size:12px}
 .global-styles .drawer-search{margin-inline:14px}
 .global-styles .section-fields label{display:block;margin:10px 0}
 .global-styles label:first-child{margin-top:0}
 .global-styles :is(input,select){width:100%;min-width:0;box-sizing:border-box;font:inherit;color:#111;border:1px solid #ddd;border-radius:0;padding:5px 7px;margin-top:5px;background:#fff}
 .colour-value{display:flex;gap:6px}
 .colour-value input[type=color]{height:30px;width:33px;flex:none;padding:2px}
 .global-styles button{font:inherit;cursor:pointer;border:1px solid #ddd;background:#fff;color:#111;border-radius:0;padding:6px 8px}
 .global-styles button:hover{border-color:#111}
 .global-styles button.reset{border:0;font-size:11px;padding:3px 0;text-decoration:underline;background:none}
 .global-styles footer{display:block;position:sticky;bottom:0;margin-top:auto;border-top:1px solid #ddd;background:#fff;padding:9px 14px}
 .global-styles footer>div{display:flex;gap:6px}.global-styles footer button{flex:1}.global-styles footer p{margin:0 0 8px;font-size:11px;color:#111;background:#fff}.global-styles button:disabled{opacity:.5;cursor:default}
 .global-styles .publish{background:#E2F755;font-weight:650}
 .global-styles fieldset{border:0;padding:0;margin:12px 0}
 .global-styles legend{font-weight:550;font-size:12px}
 .sizes{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px}
 .global-styles .sizes label{font-size:11px;margin:3px 0;text-transform:capitalize}
 [role=status]{background:var(--care-ui-soft,#f7f7f7)}
</style>
