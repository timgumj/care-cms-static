const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-public-demo-')),data=path.join(work,'data'),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:8082';
execFileSync(php,['bin/install.php','--data='+data,'--username=private-owner@example.invalid','--password-stdin','--origin='+origin,'--starter=vita'],{cwd:root,input:crypto.randomBytes(24).toString('hex')+'\n'});
const server=spawn(php,['-S','127.0.0.1:8082','-t','public','public/index.php'],{cwd:root,env:{...process.env,CARE_FILE_ROOT:data,CARE_PUBLIC_DEMO:'1',CARE_PAGE_BUILDER:'1',CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples/vita/theme')},windowsHide:true,stdio:['ignore','ignore','pipe']});server.stderr.on('data',d=>fs.appendFileSync(path.join(work,'server.log'),d));
(async()=>{let browser;try{
 for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}
 browser=await chromium.launch({headless:true,...(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{})});
 const first=await browser.newContext({viewport:{width:1440,height:1000}}),second=await browser.newContext(),page=await first.newPage();page.setDefaultTimeout(20000);
 await page.goto(origin+'/demo/');await page.getByRole('button',{name:'Enter demo',exact:true}).click();await page.waitForURL('**/manage/').catch(async e=>{console.error(page.url(),(await page.locator('body').innerText()).slice(0,1200));throw e;});
 assert.ok((await page.locator('.cms-custom-sidebar').innerText()).includes('Admin Only'));
 for(const route of ['/manage/accounts/','/manage/plugins/','/manage/plugins/connect/','/manage/settings/general/','/manage/profile/','/api/v1/schema/']){const r=await first.request.get(origin+route);assert.equal(r.status(),403,route);assert.ok((await r.text()).includes('Admin Only'));}
 const state=await (await first.request.get(origin+'/manage/builder/vita-en-about/state/')).json();assert.ok(state.document&&state.token);
 let changed=false;const edit=nodes=>{for(const n of nodes){if(!changed&&n.type==='text'&&n.text.trim()){n.text='Private visitor content probe';changed=true;return;}if(n.children)edit(n.children);}};edit(state.document.nodes);assert.ok(changed);
 const fields=Object.fromEntries(['title','seoTitle','description','category','featuredImage','featuredAlt','path','fields'].filter(k=>state.page[k]!==undefined).map(k=>[k,state.page[k]]));
 const saved=await first.request.post(origin+'/manage/builder/vita-en-about/save/',{headers:{'X-CSRF-Token':state.token},data:{document:state.document,fields,version:state.page.version,publish:true}});assert.equal(saved.status(),200,await saved.text());
 const route=state.page.path;assert.ok((await (await first.request.get(origin+route)).text()).includes('Private visitor content probe'),'Changes publish in the visitor workspace');assert.ok(!(await (await second.request.get(origin+route)).text()).includes('Private visitor content probe'),'Another visitor sees the untouched demo');
 assert.equal((await first.request.post(origin+'/manage/media/upload/',{data:{}})).status(),403);
 assert.equal((await first.request.post(origin+'/manage/content/vita-en-about/purge/',{data:{}})).status(),403);
 assert.equal((await first.request.post(origin+'/manage/bulk/',{form:{_token:state.token,apply:'top',bulk_top:'purge',source:'trash','ids[]':'vita-en-about'}})).status(),403);
 assert.equal((await first.request.post(origin+'/demo/start/',{headers:{Origin:'https://unrelated.invalid'}})).status(),403);
 assert.equal((await first.request.get(origin+'/manage/library/')).status(),200);
 page.on('pageerror',e=>console.error('Demo browser:',e.message));page.on('response',r=>{if(r.status()>=400)console.error('Demo response:',r.status(),r.url());});
 await page.goto(origin+'/manage/builder/vita-en-about/');await page.locator('iframe.canvas-ready').waitFor().catch(async e=>{console.error((await page.locator('body').innerText()).slice(-1800));throw e;});assert.ok(await page.getByLabel('Page title',{exact:true}).isVisible());
 await page.screenshot({path:path.join(root,'dist','public-demo-editor.png'),fullPage:true});
 await page.goto(origin+'/demo/');await page.getByRole('button',{name:'Enter demo',exact:true}).click();await page.waitForURL('**/manage/');assert.ok(!(await (await first.request.get(origin+route)).text()).includes('Private visitor content probe'),'Starting again resets only this visitor');
 const cookie=(await first.cookies()).find(c=>c.name==='care_vita_demo');assert.ok(cookie?.httpOnly&&cookie.sameSite==='Lax');
 assert.ok(!JSON.stringify(JSON.parse(fs.readFileSync(path.join(data,'workspace.json'),'utf8'))).includes('Private visitor content probe'),'The installation baseline was not changed');
 console.log('Passed isolated visitor editing/publishing, reset, private baseline preservation, Admin Only server guards, blocked uploads/purge/integrations and cross-site entry checks.');
}finally{await browser?.close();server.kill();}})().catch(e=>{console.error(e);console.error('Fixture logs:',path.join(work,'server.log'));const log=fs.readFileSync(path.join(work,'server.log'),'utf8');console.error(log.split('\n').filter(l=>/Fatal|Warning|Uncaught/.test(l)).slice(-5).join('\n'));process.exitCode=1;});
