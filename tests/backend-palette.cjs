const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const root=path.resolve(__dirname,'..');
const assets=['admin-theme','admin-auth','admin-settings','cms-toolbar','cms-workspace','care-ui','care-settings','media-library','menu-editor','users','file-editor-tools','page-editor','connected-editor','layout-library'];
const files=assets.map(name=>'public/assets/'+name+'.css').concat(['file-mode/public/file-admin.css','file-mode/public/file-site-icon.css']);
for(const name of fs.readdirSync(path.join(root,'examples/svelte-frontend/studio')))if(/\.(css|svelte)$/.test(name))files.push('examples/svelte-frontend/studio/'+name);
const errors=[];
for(const file of files){
 let source=fs.readFileSync(path.join(root,file),'utf8');
 if(file.endsWith('.svelte'))source=[...source.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(m=>m[1]).join('\n');
 if(/color-mix\([^;]*#e2f755|#e2f755[\da-f]{2}\b/i.test(source))errors.push(file+': tinted lime surface');
 for(const match of source.matchAll(/#[\da-f]{3,8}\b/gi)){
  let hex=match[0].slice(1).toLowerCase();if(hex==='add')continue; // Existing ID selector.
  if(hex.length===3||hex.length===4)hex=[...hex].map(v=>v+v).join('');
  if(hex.length!==6&&hex.length!==8)continue;
  if(hex.slice(0,6)==='e2f755')continue;
  const channels=[0,2,4].map(i=>parseInt(hex.slice(i,i+2),16));
  if(Math.max(...channels)-Math.min(...channels)>6)errors.push(file+': '+match[0]);
 }
}
assert.deepEqual(errors,[],'Backend chrome accepts neutral and near-neutral grays and #E2F755 only. Website previews and editable design values are excluded.');
console.log('PASS: shared backend palette across '+files.length+' stylesheets/components');
