const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-languages-')),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:18392';
const username='language-'+crypto.randomBytes(5).toString('hex'),password=crypto.randomBytes(20).toString('hex');
(async()=>{let browser,server;try{
 browser=await chromium.launch(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{});
 for(const starter of ['vita']){
  const data=path.join(work,starter);
  execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter='+starter,'--plugins=events'],{cwd:root,input:password+'\n',stdio:['pipe','pipe','pipe']});
  const env={...process.env,CARE_FILE_ROOT:data,CARE_PAGE_BUILDER:'1',CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples',starter,'theme')};
  server=spawn(php,['-S','127.0.0.1:18392','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']});
  server.stderr.on('data',d=>fs.appendFileSync(path.join(work,'server.log'),d));
  for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}

  const page=await browser.newPage({viewport:{width:1600,height:1000}}),errors=[];page.on('pageerror',e=>errors.push(e.stack||e.message));
  page.on('response',r=>{if(r.request().resourceType()==='script'&&!(r.headers()['content-type']||'').includes('javascript'))console.log('Script response',r.status(),r.url(),r.headers()['content-type']);});
  await page.route('**/*',r=>r.request().resourceType()==='image'?r.abort():r.continue());
  await page.goto(origin+'/manage/login/?_locale=en');await page.locator('[name=username]').fill(username);await page.locator('[name=password]').fill(password);
  await Promise.all([page.waitForURL('**/manage/'),page.locator('button[type=submit]').click()]);
  if(await page.locator('[data-care-guide][open]').count())await page.locator('[data-care-guide] button').click();

  const publicBefore=await(await page.request.get(origin+'/')).text();
  await page.goto(origin+'/manage/new/?kind=page');await page.locator('.builder-toolbar').waitFor();
  assert.ok(page.url().includes('/manage/builder/'));assert.equal(await page.locator('[data-entry-create]').count(),0);assert.equal(await page.getByLabel('Page title',{exact:true}).inputValue(),'');
  const firstUrl=page.url(),id=firstUrl.match(/builder\/([^/]+)/)[1];
  assert.equal(await page.locator('.page-metadata').isVisible(),true);assert.ok(await page.locator('.care-permalink').getByRole('button',{name:'Edit',exact:true}).isVisible());
  await page.goto(origin+'/manage/pages/');assert.ok(!(await page.locator('main').innerText()).includes('draft-'),'working entries stay out of lists');
  await page.goto(origin+'/manage/new/?kind=page');assert.equal(page.url(),firstUrl,'reopening an untouched working entry does not create duplicates');await page.locator('.builder-toolbar').waitFor();
  await page.getByLabel('Page title',{exact:true}).fill('Direkter Seitenstart');await page.getByLabel('Page summary',{exact:true}).fill('Beschreibung direkt im Editor.');
  const saved=page.waitForResponse(r=>r.url().endsWith('/save/')&&r.request().method()==='POST');await page.getByRole('button',{name:'Save',exact:true}).click();const response=await saved;assert.ok(response.ok(),await response.text());const result=await response.json();
  assert.equal(result.page.path,'/direkter-seitenstart/');assert.equal(result.page.autoDraft,undefined);assert.equal(result.page.description,'Beschreibung direkt im Editor.');
  const live=await page.request.get(origin+'/direkter-seitenstart/');assert.equal(live.status(),404,'saving the first draft does not publish it');
  await page.goto(origin+'/manage/new/?kind=page');assert.notEqual(page.url(),firstUrl,'Add page starts a fresh editor after saving the previous page');await page.locator('.builder-toolbar').waitFor();assert.equal(await page.getByLabel('Page title',{exact:true}).inputValue(),'');
  await page.goto(origin+'/manage/new/?kind=article');await page.locator('.article-shell').waitFor();assert.equal(await page.locator('[data-entry-create]').count(),0,'Add article opens its full writing editor');
  await page.goto(origin+'/manage/new/?kind=article&mode=design');await page.locator('.builder-toolbar').waitFor();assert.equal(await page.locator('[data-entry-create]').count(),0,'layout-based articles open the visual editor directly too');
  assert.equal(await(await page.request.get(origin+'/')).text(),publicBefore,'opening and drafting content does not change the homepage');
  assert.deepEqual(errors,[]);await page.close();await new Promise(resolve=>{server.once('exit',resolve);server.kill();});server=null;
  console.log('PASS: direct page/article/layout editor entry, no intermediary forms, private working entries, no duplicate empty drafts, title-based first-save URL, no implicit publication');
 }
}finally{await browser?.close();server?.kill();}})().catch(e=>{console.error(e);process.exitCode=1;});
