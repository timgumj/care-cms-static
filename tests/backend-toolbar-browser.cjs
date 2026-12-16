const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-languages-')),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:18395';
const username='language-'+crypto.randomBytes(5).toString('hex'),password=crypto.randomBytes(20).toString('hex');
(async()=>{let browser,server;try{
 browser=await chromium.launch(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{});
 for(const starter of ['vita']){
  const data=path.join(work,starter);
  execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter='+starter,'--plugins=events'],{cwd:root,input:password+'\n',stdio:['pipe','pipe','pipe']});
  const env={...process.env,CARE_FILE_ROOT:data,CARE_PAGE_BUILDER:'1',CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples',starter,'theme')};
  server=spawn(php,['-S','127.0.0.1:18395','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']});
  server.stderr.on('data',d=>fs.appendFileSync(path.join(work,'server.log'),d));
  for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}

  const page=await browser.newPage({viewport:{width:1600,height:1000}}),errors=[];page.on('pageerror',e=>{errors.push(e.stack||e.message);console.log('Browser error:',e.message);});
  page.on('response',r=>{if(r.request().resourceType()==='script'&&!(r.headers()['content-type']||'').includes('javascript'))console.log('Script response',r.status(),r.url(),r.headers()['content-type']);});
  await page.route('**/*',r=>r.request().resourceType()==='image'&&!r.request().url().includes('.svg')?r.abort():r.continue());
  await page.goto(origin+'/manage/login/?_locale=en');await page.locator('[name=username]').fill(username);await page.locator('[name=password]').fill(password);
  await Promise.all([page.waitForURL('**/manage/'),page.locator('button[type=submit]').click()]);
  if(await page.locator('[data-care-guide][open]').count())await page.locator('[data-care-guide] button').click();



  const signatures=[],shots=path.resolve(root,'../../work/care-toolbar-checks');fs.mkdirSync(shots,{recursive:true});
  for(const [name,url] of [['dashboard','/manage/'],['pages','/manage/pages/'],['menu','/manage/menus/'],['settings','/manage/settings/general/'],['media','/manage/library/']]){
   await page.goto(origin+url);await page.mouse.move(0,100);await page.waitForFunction(()=>getComputedStyle(document.querySelector('.cms-toolbar-left>a')).borderTopColor==='rgb(85, 85, 85)');
   signatures.push(await page.locator('.cms-toolbar').evaluate(bar=>{const style=n=>{const s=getComputedStyle(n),r=n.getBoundingClientRect();return {height:r.height,font:s.fontSize,weight:s.fontWeight,padding:s.padding,border:s.border,background:s.backgroundColor,gap:s.gap};};return [style(bar),style(bar.querySelector('.cms-toolbar-brand')),style(bar.querySelector('.cms-toolbar-left>a')),style(bar.querySelector('.cms-toolbar-dropdown>summary')),style(bar.querySelector('.cms-toolbar-right'))];}));
   assert.deepEqual(signatures.at(-1),signatures[0],name+' shares the dashboard toolbar design');
   const visit=page.locator('.cms-toolbar-left>a');const initial=await visit.evaluate(n=>getComputedStyle(n).backgroundColor);await visit.hover();await page.waitForFunction(()=>getComputedStyle(document.querySelector('.cms-toolbar-left>a')).borderTopColor==='rgb(255, 255, 255)');assert.equal(await visit.evaluate(n=>getComputedStyle(n).backgroundColor),initial);assert.equal(await visit.evaluate(n=>getComputedStyle(n).borderColor),'rgb(255, 255, 255)');
   if(name==='menu'){
    const newMenu=page.locator('.cms-toolbar-left>.cms-toolbar-dropdown');await newMenu.locator('summary').click();assert.ok(await newMenu.getByRole('link',{name:'Page',exact:true}).isVisible());assert.equal(await newMenu.locator('.cms-toolbar-dropdown-panel').evaluate(n=>getComputedStyle(n).backgroundColor),'rgb(255, 255, 255)');assert.equal(await newMenu.getByRole('link',{name:'Page',exact:true}).evaluate(n=>getComputedStyle(n).color),'rgb(17, 17, 17)');await page.mouse.click(1000,100);assert.equal(await newMenu.getAttribute('open'),null);
    await page.screenshot({path:path.join(shots,'toolbar-desktop.png')});
    await page.locator('.cms-toolbar-languages summary').click();assert.ok(await page.locator('.care-language-menu a').first().isVisible());await page.keyboard.press('Escape');
    for(const width of [390,320]){await page.setViewportSize({width,height:844});assert.ok(await page.locator('.cms-toolbar').evaluate(n=>n.scrollWidth<=n.clientWidth),'toolbar fits '+width+'px');assert.ok(await page.getByRole('button',{name:'Navigation',exact:true}).isVisible());assert.ok(await page.locator('.cms-toolbar').getByLabel('Visit site',{exact:true}).isVisible());assert.ok(await page.locator('.cms-toolbar').getByLabel('New',{exact:true}).isVisible());}
    await page.screenshot({path:path.join(shots,'toolbar-mobile.png')});await page.setViewportSize({width:1600,height:1000});
   }
  }
  assert.deepEqual(errors,[]);await page.close();console.log('PASS: identical boxed toolbar on dashboard/pages/menu/settings/media, stable hover backgrounds, readable dropdowns, outside-click/Escape dismissal and 320/390px mobile layout');
 }
}finally{await browser?.close();server?.kill();}})().catch(e=>{console.error(e);process.exitCode=1;});
