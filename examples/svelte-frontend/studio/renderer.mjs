import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import {fileURLToPath} from 'node:url';
import {renderPage} from './build/server/entry.js';
const here=path.dirname(fileURLToPath(import.meta.url)),root=path.resolve(here,'../../..');
const assets=path.join(root,'public/assets/studio-pilot');
const manifest=JSON.parse(fs.readFileSync(path.join(assets,'.vite/manifest.json'),'utf8'));
const entry=manifest['site.js'];if(!entry)throw new Error('Build the studio assets before starting its renderer.');
const css=[...new Set(Object.values(manifest).flatMap(item=>item.css||[]))];
const data=process.env.CARE_FILE_ROOT;if(!data)throw new Error('Set the local pilot data directory.');
const key=fs.readFileSync(path.join(data,'visual-pilot/renderer-key'),'utf8').trim();
const escape=value=>String(value).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const port=Number(process.env.CARE_STUDIO_PORT||8061);if(!Number.isInteger(port)||port<1024||port>65535)throw new Error('Invalid local renderer port.');
const server=http.createServer(async(req,res)=>{
 if(req.method!=='POST'||req.url!=='/render'){res.writeHead(404);res.end();return;}
 try{
  let bytes=0,parts=[];for await(const chunk of req){bytes+=chunk.length;if(bytes>300000)throw new Error('Too large');parts.push(chunk);}
  const body=Buffer.concat(parts),time=String(req.headers['x-care-time']||''),sig=String(req.headers['x-care-signature']||'');
  const expected=crypto.createHmac('sha256',key).update(time+'.').update(body).digest('hex');
  if(!/^\d{10}$/.test(time)||Math.abs(Date.now()/1000-Number(time))>30||!/^[a-f0-9]{64}$/.test(sig)||!crypto.timingSafeEqual(Buffer.from(sig),Buffer.from(expected))){res.writeHead(403);res.end('Forbidden');return;}
  const doc=JSON.parse(body),pages={};if(doc.schema!==1||doc.pages?.length!==2)throw new Error('Invalid document');
  for(const page of doc.pages){
   if(!['home','about'].includes(page.id))throw new Error('Invalid page');
   const rendered=renderPage(doc,page.id),props=JSON.stringify({doc,page:page.id,editing:false}).replace(/</g,'\\u003c').replace(/&/g,'\\u0026');
   pages[page.id]='<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'+escape(page.title+' | '+doc.site.name)+' — local pilot</title>'+css.map(file=>'<link rel="stylesheet" href="/assets/studio-pilot/'+file+'">').join('')+rendered.head+'</head><body style="margin:0"><div id="care-pilot-page">'+rendered.body+'</div><script type="application/json" id="care-pilot-data">'+props+'</script><script type="module" src="/assets/studio-pilot/'+entry.file+'"></script></body></html>';
  }
  res.writeHead(200,{'Content-Type':'application/json'});res.end(JSON.stringify({pages}));
 }catch{res.writeHead(422,{'Content-Type':'application/json'});res.end(JSON.stringify({error:'Unable to render the pilot snapshot.'}));}
});
server.listen(port,'127.0.0.1',()=>console.log('Care local publishing renderer listening on '+port));
