const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright'),{expect}=require('playwright/test');
const {clickEditor}=require('./BuilderUI.cjs');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-ai-editor-')),data=path.join(work,'data');
const php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:8086';
const username='test-'+crypto.randomBytes(5).toString('hex'),password=crypto.randomBytes(20).toString('hex');
execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter=vita'],{cwd:root,input:password+'\n'});
const env={...process.env,CARE_FILE_ROOT:data,CARE_PAGE_BUILDER:'1',CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples/vita/theme')};
const key=execFileSync(php,['-r',"require 'file-mode/src/bootstrap.php';echo (new CareFile\\AiApi(careFileStore()))->createKey('Browser test');"],{cwd:root,env,encoding:'utf8'}).trim();
const server=spawn(php,['-S','127.0.0.1:8086','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']});
server.stderr.on('data',d=>fs.appendFileSync(path.join(work,'server.log'),d));
async function api(url,body){
 const response=await fetch(origin+url,{method:body?'POST':'GET',headers:{Authorization:'Bearer '+key,...(body?{'Content-Type':'application/json'}:{})},...(body?{body:JSON.stringify(body)}:{})});
 assert.equal(response.status,200,'AI request succeeds');return response.json();
}
(async()=>{let browser,page;try{
 for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}
 const endpoint='/api/ai/v1/pages/vita-en-about/',entry=await api(endpoint);let changed=false;
 function edit(nodes){for(const node of nodes){if(!changed&&node.tag==='h1'){node.children=[{id:'ai-browser-title',type:'text',text:'An AI draft in the visual editor'}];changed=true;}else if(node.children)edit(node.children);}}
 edit(entry.document.nodes);assert.ok(changed);
 await api(endpoint,{version:entry.page.version,fields:{},document:entry.document,publish:false});
 browser=await chromium.launch(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{});
 page=await browser.newPage({viewport:{width:1600,height:1000}});const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.goto(origin+'/manage/login/');await page.locator('[name=username]').fill(username);await page.locator('[name=password]').fill(password);await page.locator('button[type=submit]').click();await page.waitForURL('**/manage/');
 await page.goto(origin+'/manage/connect/');
 await expect(page.getByRole('heading',{name:'Choose how to connect',exact:true})).toBeVisible();
 await expect(page.locator('#care-ai-prompt')).toContainText('entry.builder.document');
 await expect(page.locator('#care-ai-edit-prompt')).toContainText('publish=false');
 await page.goto(origin+'/manage/builder/vita-en-about/');await page.locator('iframe.canvas-ready').waitFor();
 const canvas=page.frameLocator('iframe[title="Real page builder preview"]'),heading=canvas.locator('h1 [contenteditable=true]').first();
 await expect(heading).toHaveText('An AI draft in the visual editor');await heading.click();
 await expect(page.getByLabel('Module text',{exact:true})).toHaveText('An AI draft in the visual editor');
 await page.getByLabel('Module text',{exact:true}).fill('A visual edit after the AI draft');await expect(heading).toHaveText('A visual edit after the AI draft');
 await clickEditor(page,'Save draft');
 await expect(page.getByRole('status').filter({hasText:'Draft saved'})).toBeVisible();
 const saved=await api(endpoint);assert.ok(JSON.stringify(saved.document).includes('A visual edit after the AI draft'));
 assert.ok(!(await (await fetch(origin+'/en/about/')).text()).includes('A visual edit after the AI draft'),'draft is not published');
 await api(endpoint,{version:saved.page.version,fields:{},document:saved.document,publish:true});
 assert.ok((await (await fetch(origin+'/en/about/')).text()).includes('A visual edit after the AI draft'),'publish shows the final visual edit');
 await page.reload();await page.locator('iframe.canvas-ready').waitFor();await expect(canvas.locator('h1 [contenteditable=true]').first()).toHaveText('A visual edit after the AI draft');
 await page.goto(origin+'/manage/settings/reading/');
 await page.locator('[name=website_languages]').selectOption('de');
 await expect(page.locator('[data-care-home-language=en]')).toBeHidden();
 await page.getByRole('button',{name:'Save settings',exact:true}).click();await page.waitForURL('**status=saved');
 const site=await api('/api/ai/v1/site/');assert.deepEqual(site.languages,['de-AT']);
 const globalEndpoint='/api/ai/v1/layouts/de-AT/header/',global=await api(globalEndpoint);
 const globalDocument={version:1,nodes:[{id:'global-header',type:'element',tag:'header',props:{},children:[{id:'heading',type:'element',tag:'h2',module:'heading',props:{},children:[{id:'wording',type:'text',text:'AI-created shared header'}]}]}]};
 await api(globalEndpoint,{version:global.version,document:globalDocument,publish:false});
 await page.goto(origin+'/manage/design/');await page.getByRole('link',{name:'Edit global header · de',exact:true}).click();
 await page.locator('iframe.canvas-ready').waitFor();await expect(page.locator('.page-metadata')).toHaveCount(0);
 const globalHeading=canvas.locator('h2 [contenteditable=true]').first();await expect(globalHeading).toHaveText('AI-created shared header');await globalHeading.click();
 await page.getByLabel('Module text',{exact:true}).fill('Visually edited shared header');await expect(globalHeading).toHaveText('Visually edited shared header');
 await page.getByLabel('Save options',{exact:true}).click();await page.getByRole('button',{name:'Publish global layout',exact:true}).click();await expect(page.getByRole('status').filter({hasText:'Published'})).toBeVisible();
 for(const path of ['/','/about/']){const html=await(await fetch(origin+path)).text();assert.ok(html.includes('Visually edited shared header'));assert.ok(!html.includes('class="care-language"'));}
 await page.goto(origin+'/manage/content-view/care-global-de-header/');await expect(page.locator('header')).toHaveCount(1);await expect(page.getByRole('heading',{name:'Visually edited shared header'})).toBeVisible();
 assert.deepEqual(errors,[]);
 console.log('PASS: AI/visual page round trip, single-language Reading controls, global header visual editing, shared publication and saved layout preview.');
}catch(error){if(page)await page.screenshot({path:path.join(work,'failure.png'),fullPage:true});console.error('Test artifacts: '+work);throw error;
}finally{await browser?.close();server.kill();}})().catch(error=>{console.error(error.stack);process.exitCode=1;});
