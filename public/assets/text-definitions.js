(()=>{
 const node=document.getElementById('care-text-definitions');if(!node)return;
 const schema=JSON.parse(node.textContent),lang=document.documentElement.lang.startsWith('de')?'de':'en';
 const api={schema,language:lang,label:value=>value?.[lang]??value?.en??'',defaults:()=>structuredClone(schema.defaultStyle),typeForTag:tag=>Object.entries(schema.types).find(([,d])=>d.tags.includes(String(tag).toLowerCase()))?.[0]||null,limit:scope=>schema.limits[scope],tags:type=>[...schema.types[type].tags]};
 window.CareTextDefinitions=Object.freeze(api);
})();
