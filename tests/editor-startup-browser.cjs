const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-languages-')),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:18394';
const username='language-'+crypto.randomBytes(5).toString('hex'),password=crypto.randomBytes(20).toString('hex');
(async()=>{let browser,server;try{
 browser=await chromium.launch(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{});
 for(const starter of ['vita']){
  const data=path.join(work,starter);
  execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter='+starter,'--plugins=events'],{cwd:root,input:password+'\n',stdio:['pipe','pipe','pipe']});
  const env={...process.env,CARE_FILE_ROOT:data,CARE_PAGE_BUILDER:'1',CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples',starter,'theme')};
  server=spawn(php,['-S','127.0.0.1:18394','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']});
  server.stderr.on('data',d=>fs.appendFileSync(path.join(work,'server.log'),d));
  for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}

  const page=await browser.newPage({viewport:{width:1600,height:1000}}),errors=[];page.on('pageerror',e=>errors.push(e.stack||e.message));
  page.on('response',r=>{if(r.request().resourceType()==='script'&&!(r.headers()['content-type']||'').includes('javascript'))console.log('Script response',r.status(),r.url(),r.headers()['content-type']);});
  await page.route('**/*',r=>r.request().resourceType()==='image'?r.abort():r.continue());
  await page.goto(origin+'/manage/login/?_locale=en');await page.locator('[name=username]').fill(username);await page.locator('[name=password]').fill(password);
  await Promise.all([page.waitForURL('**/manage/'),page.locator('button[type=submit]').click()]);
  if(await page.locator('[data-care-guide][open]').count())await page.locator('[data-care-guide] button').click();

  const ids=JSON.parse(execFileSync(php,['-r',"require 'file-mode/src/bootstrap.php';$s=careFileStore();$p=$s->createEntry(['title'=>'Permalink post','slug'=>'permalink-post','kind'=>'article','locale'=>'de-AT']);$e=$s->createEntry(['title'=>'Permalink event','slug'=>'permalink-event','kind'=>'article','locale'=>'de-AT','category'=>'event-general']);$d=$s->createAutoDraft('page',false,'owner');echo json_encode(['post'=>$p,'event'=>$e,'draft'=>$d['id']]);"],{cwd:root,env,encoding:'utf8'}));
  const timings=[];page.on('response',async r=>{if(/\/manage\/builder\//.test(r.url())){await r.finished();const t=r.request().timing();timings.push({path:new URL(r.url()).pathname,ms:Math.round(t.responseEnd-t.startTime+t.startTime)});}});const started=Date.now();
  await page.goto(origin+'/manage/builder/vita-de-about/');await page.locator('.care-permalink').waitFor();await page.locator('iframe.canvas-ready').waitFor();await page.locator('html[data-care-editor-ready]').waitFor();assert.equal(await page.locator('.inspector-overview').count(),1);assert.equal(await page.locator('.inspector .tabs button').count(),1);assert.equal(timings.some(t=>t.path.endsWith('/state/')),false);assert.equal(await page.locator('.inspector .tabs button').evaluate(el=>getComputedStyle(el).paddingLeft),'10px');assert.equal(await page.locator('.inspector').evaluate(el=>getComputedStyle(el).scrollbarWidth),'none');
  console.log(JSON.stringify({editorReadyMs:Date.now()-started,requests:timings}));await page.close();
 }
}finally{await browser?.close();server?.kill();}})().catch(e=>{console.error(e);process.exitCode=1;});
