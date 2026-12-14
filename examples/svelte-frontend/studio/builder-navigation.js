import {treeIndex,moduleRecord} from './builder-tree.js';

// Presentation only: never rename module IDs or change the saved page document.
export function selectionTrail(document,selected){
 if(!document)return [];
 const index=treeIndex(document);let record=moduleRecord(index,selected);const trail=[],seen=new Set();
 while(record&&!seen.has(record.node.id)){seen.add(record.node.id);trail.unshift(record.node);record=record.parent?index.byId.get(record.parent.id):null;}
 return trail.filter(node=>node.type!=='text');
}
export function layerHint(node,sources={}){
 if(!node||node.type==='text')return '';
 const attrs={...sources[node.source]?.attrs,...node.props};
 if(node.tag==='img')return String(attrs.alt||attrs.src?.split('/').pop()||'').slice(0,60);
 let visited=0;
 const text=n=>{if(++visited>80)return '';if(n.type==='text')return n.text||'';return (n.children||[]).map(text).join(' ');};
 const heading=n=>{if(++visited>80)return null;if(/^h[1-6]$/.test(n.tag||''))return n;for(const child of n.children||[]){const result=heading(child);if(result)return result;}return null;};
 const target=['main','section','div','article','header','footer','aside'].includes(node.tag)?heading(node):node;
 visited=0;return target?text(target).replace(/\s+/g,' ').trim().slice(0,60):'';
}
export function matchModules(entries,query,language='en'){
 const terms=String(query||'').toLocaleLowerCase().trim().split(/\s+/).filter(Boolean);
 const aliases={heading:'title text titel überschrift',paragraph:'text body copy absatz',image:'photo picture bild foto',button:'link cta schaltfläche',row:'grid flex layout columns raster spalten',spacer:'space gap abstand',posts:'blog articles beiträge artikel',section:'container layout bereich abschnitt'};
 return entries.filter(([key,value])=>terms.every(term=>[key,aliases[key]||'',...Object.values(value.label||{})].join(' ').toLocaleLowerCase().includes(term)));
}
