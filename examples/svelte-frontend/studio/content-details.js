export function detailVisible(field,values={}){
 const c=field.when;if(!c)return true;const v=values[c.key]??'';const empty=v===''||v==null||v===false||(Array.isArray(v)&&!v.length);
 if(c.test==='filled')return !empty;if(c.test==='empty')return empty;if(c.test==='not')return !Array.isArray(v)&&String(v)!==String(c.value);
 return Array.isArray(v)?v.includes(c.value):String(v)===String(c.value);
}
export function detailApplies(field,page){
 if(field.plugin==='events')return page.kind==='article'&&String(page.category||'').startsWith('event-');
 const kind=page.kind==='article'&&String(page.category||'').startsWith('event-')?'event':page.kind;
 return (field.targets||['article','event']).includes(kind)&&(kind==='page'||!(field.scope||field.categories||[]).length||(field.scope||field.categories).includes(page.category));
}
