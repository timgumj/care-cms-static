const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-languages-')),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:18389';
const username='language-'+crypto.randomBytes(5).toString('hex'),password=crypto.randomBytes(20).toString('hex');
(async()=>{let browser,server;try{
 browser=await chromium.launch(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{});
 for(const starter of ['vita','blank']){
  const data=path.join(work,starter);
  execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter='+starter],{cwd:root,input:password+'\n',stdio:['pipe','pipe','pipe']});
  const env={...process.env,CARE_FILE_ROOT:data,CARE_PAGE_BUILDER:'1',CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples',starter,'theme')};
  server=spawn(php,['-S','127.0.0.1:18389','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']});
  server.stderr.on('data',d=>fs.appendFileSync(path.join(work,'server.log'),d));
  for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}
  const before=await(await fetch(origin)).text();
  for(const locale of (process.env.CARE_TEST_LOCALE?[process.env.CARE_TEST_LOCALE]:['en','de','es','fr','ar','zh-Hans'])){
   const page=await browser.newPage({viewport:{width:1440,height:1000}}),errors=[];
   // Language checks need the real HTML and CSS, not hundreds of image downloads.
   await page.route('**/*',route=>route.request().resourceType()==='image'?route.abort():route.continue());
   page.on('pageerror',e=>errors.push(e.message));
   await page.goto(origin+'/manage/login/?_locale='+locale);
   assert.equal(await page.locator('html').getAttribute('lang'),locale);
   assert.equal(await page.locator('html').getAttribute('dir'),locale==='ar'?'rtl':'ltr');
   assert.equal(await page.locator('.admin-language-switch a').count(),6);
   const passwordToggle=page.locator('[data-toggle-password]');
   const loginMessages=JSON.parse(fs.readFileSync(path.join(root,'resources/admin-languages',locale+'.json'),'utf8'));
   assert.equal(await passwordToggle.getAttribute('aria-label'),locale==='de'?'Passwort anzeigen':loginMessages['Show password']);
   await page.locator('[name=username]').fill(username);await page.locator('[name=password]').fill(password);
   await Promise.all([page.waitForURL('**/manage/'),page.locator('button[type=submit]').click()]);
   await page.goto(origin+'/manage/settings/general/');
   assert.equal(await page.locator('select[name=admin_language] option').count(),6);
   assert.equal(await page.locator('html').getAttribute('lang'),locale);
   await page.locator('.cms-toolbar-languages summary').click();
   const languages=page.locator('.care-language-menu a');
   assert.equal(await languages.count(),6);
   for(const link of await languages.all()){
    assert.ok(await link.isVisible(),'every language is visible in the open dropdown');
    assert.deepEqual(await link.evaluate(n=>({foreground:getComputedStyle(n.querySelector('bdi')).color,background:getComputedStyle(n).backgroundColor})),{foreground:'rgb(0, 0, 0)',background:'rgb(255, 255, 255)'},'language names use black text on white');
   }
   await page.locator('.cms-toolbar-languages summary').click();
   assert.equal(await page.locator('select[name=language] option').count(),starter==='vita'?2:1,'content languages remain independent');
   assert.equal(await page.evaluate(()=>CareAdminI18n.text('Settings')),JSON.parse(fs.readFileSync(path.join(root,'resources/admin-languages',locale+'.json'),'utf8')).Settings);
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),locale+' settings must fit');
   await page.goto(origin+'/manage/library/');
   assert.equal(await page.locator('[data-media-library]').getAttribute('data-ui-locale'),locale);
   if(starter==='vita'){
    await page.goto(origin+'/manage/builder/vita-de-home/');
    await page.locator('.builder-toolbar').waitFor();
    assert.ok(await page.locator('.builder-toolbar').innerText());
    const state=await(await page.request.get(origin+'/manage/builder/vita-de-home/state/')).json();
    assert.equal(state.language,locale);assert.equal(state.page.locale,'de-AT');
    const messages=JSON.parse(fs.readFileSync(path.join(root,'resources/admin-languages',locale+'.json'),'utf8'));
    await page.locator('.builder-toolbar .save-split > button').filter({hasText:messages.Save||'Save'}).waitFor();
    assert.ok((await page.locator('.builder-toolbar').innerText()).includes(messages.Save||'Save'),'builder uses the selected catalog');
    const canvas=page.frameLocator('iframe[title="Real page builder preview"]');
    await canvas.locator('body').waitFor({timeout:60000});
    assert.equal(await canvas.locator('body').evaluate(n=>getComputedStyle(n).direction),'ltr','German website preview retains its direction');
    if(locale==='ar'){
     const screenshots=path.resolve(root,'../../work/care-language-checks');fs.mkdirSync(screenshots,{recursive:true});
     await page.screenshot({path:path.join(screenshots,'ar-editor.png')});
     await page.goto(origin+'/manage/settings/general/');await page.setViewportSize({width:390,height:844});
     assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Arabic mobile settings fit the viewport');
     await page.waitForFunction(()=>document.querySelector('.cms-custom-sidebar').getBoundingClientRect().left>=innerWidth-1,{},{timeout:3000});
     await page.screenshot({path:path.join(screenshots,'ar-mobile.png')});
     await page.locator('.cms-mobile-sidebar-toggle').click();
     await page.waitForFunction(()=>document.querySelector('.cms-custom-sidebar').getBoundingClientRect().left<innerWidth-20,{},{timeout:3000});
    }
   }
   await page.goto(origin+'/manage/new/?kind=article');
   await page.locator('.article-shell').waitFor();
   assert.equal(await page.locator('html').getAttribute('lang'),locale);
   assert.deepEqual(errors,[],'no browser exceptions in '+locale);
   await page.close();
  }
  assert.equal(await(await fetch(origin)).text(),before,'dashboard languages must not change the website');
  const profile=await browser.newPage();await profile.goto(origin+'/manage/login/');
  await profile.locator('[name=username]').fill(username);await profile.locator('[name=password]').fill(password);
  await Promise.all([profile.waitForURL('**/manage/'),profile.locator('button[type=submit]').click()]);
  await profile.goto(origin+'/manage/profile/owner/');await profile.locator('select[name=language]').selectOption('fr');
  // The current profile URL already matches the old wildcard. Wait for the save redirect.
  await Promise.all([profile.waitForURL(url=>url.pathname==='/manage/profile/owner/'&&url.searchParams.get('status')==='saved'),profile.locator('button[value=locale]').click()]);
  await profile.reload();assert.equal(await profile.locator('html').getAttribute('lang'),'fr','saved profile language wins');
  const logoutToken=await profile.locator('form[action="/manage/logout/"] [name=_token]').inputValue();
  await profile.request.post(origin+'/manage/logout/',{form:{_token:logoutToken}});
  await profile.goto(origin+'/manage/login/');await profile.locator('[name=username]').fill(username);await profile.locator('[name=password]').fill(password);
  await Promise.all([profile.waitForURL('**/manage/'),profile.locator('button[type=submit]').click()]);
  assert.equal(await profile.locator('html').getAttribute('lang'),'fr','profile preference survives a new sign-in');
  await profile.close();
  await new Promise(resolve=>{server.once('exit',resolve);server.kill();});server=null;
  console.log('PASS: '+(process.env.CARE_TEST_LOCALE||'six dashboard languages')+', independent content languages, media, editors, profile persistence, '+starter);
 }
 console.log('Browser checks saved in '+work);
}finally{await browser?.close();server?.kill();}})().catch(e=>{console.error(e);process.exitCode=1;});
