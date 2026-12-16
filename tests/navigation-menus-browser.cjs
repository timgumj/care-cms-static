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

  const page=await browser.newPage({viewport:{width:1600,height:1000}}),errors=[];page.on('pageerror',e=>{errors.push(e.stack||e.message);console.log('Browser error:',e.message);});
  page.on('response',r=>{if(r.request().resourceType()==='script'&&!(r.headers()['content-type']||'').includes('javascript'))console.log('Script response',r.status(),r.url(),r.headers()['content-type']);});
  await page.route('**/*',r=>r.request().resourceType()==='image'&&!r.request().url().includes('.svg')?r.abort():r.continue());
  await page.goto(origin+'/manage/login/?_locale=en');await page.locator('[name=username]').fill(username);await page.locator('[name=password]').fill(password);
  await Promise.all([page.waitForURL('**/manage/'),page.locator('button[type=submit]').click()]);
  if(await page.locator('[data-care-guide][open]').count())await page.locator('[data-care-guide] button').click();


  let menuResponse=await page.goto(origin+'/manage/menus/');assert.equal(menuResponse.status(),200,await page.locator('body').innerText());assert.ok(await page.locator('[data-menu-form]').count(),await page.locator('body').innerText());
  assert.ok(await page.locator('[data-menu-item]').count());
  assert.equal(await page.locator('.care-menu-screen h1').innerText(),'Menu');
  assert.equal(await page.locator('.cms-custom-sidebar .cms-sidebar-link').filter({hasText:/^Menu$/}).count(),1);
  assert.ok(await page.locator('.cms-sidebar-label').evaluateAll(nodes=>nodes.every(n=>getComputedStyle(n).color==='rgb(255, 255, 255)')));
  assert.equal(await page.locator('.menu-source-list').first().evaluate(n=>getComputedStyle(n).scrollbarWidth),'none');
  assert.ok(await page.locator('.menu-source-list').first().evaluate(n=>{n.scrollTop=80;return n.scrollTop>0;}),'scrolling works without a visible track');
  assert.equal(await page.locator('.cms-custom-sidebar').evaluate(n=>getComputedStyle(n).scrollbarWidth),'none');
  const heading=await page.locator('.care-screen-heading').boundingBox(),tabs=await page.locator('.menu-screen-tabs').boundingBox();assert.ok(tabs.y-(heading.y+heading.height)<=8,'heading and tabs are closely spaced');

  await page.locator('[data-new-menu]').click();await page.locator('[data-menu-create] [name=name]').fill('Practice main');
  await Promise.all([page.waitForURL(/menu=menu-/),page.locator('[data-menu-create] button[type=submit]').click()]);
  const menu=new URL(page.url()).searchParams.get('menu');assert.ok(menu);
  const source=page.locator('[data-source-group=pages]');await source.locator('[data-source-tab=all]').click();
  await source.locator('[data-source-choice]').filter({hasText:'die Praxis'}).first().locator('input').check();
  await source.locator('[data-source-add]').click();
  assert.equal(await page.locator('[data-menu-item]').count(),1);
  const custom=page.locator('[data-source-group=custom]');await custom.locator('summary').click();
  await custom.locator('[data-custom-url]').fill('#');await custom.locator('[data-custom-title]').fill('Our practice');await custom.locator('[data-add-custom]').click();
  let parent=page.locator('[data-menu-item]').nth(1);await parent.locator('[data-menu-details]').click();await parent.locator('[data-menu-up]').click();
  let child=page.locator('[data-menu-item]').nth(1);await child.locator('[data-menu-details]').click();await child.locator('[data-menu-title]').fill('About us');await child.locator('[data-menu-indent]').click();
  assert.equal(await child.locator('[data-item-depth]').inputValue(),'1');
  await child.locator('[data-menu-outdent]').click();assert.equal(await child.locator('[data-item-depth]').inputValue(),'0');
  // Real pointer movement: right nests, left outdents, vertical motion reorders.
  while(await page.locator('[data-menu-details][aria-expanded=true]').count())await page.locator('[data-menu-details][aria-expanded=true]').first().click();
  async function dragItem(row,xOffset,y){const grip=row.locator('[data-menu-drag]');await grip.scrollIntoViewIfNeeded();const box=await grip.boundingBox();await page.mouse.move(box.x+box.width/2,box.y+box.height/2);await page.mouse.down();await page.mouse.move(box.x+box.width/2+xOffset,y,{steps:12});}
  let first=page.locator('[data-menu-item]').first();let firstBox=await first.locator('.menu-item-bar').boundingBox();
  await dragItem(child,34,firstBox.y+firstBox.height-3);
  assert.ok(await page.locator('.menu-drop-marker').isVisible());assert.equal(await page.locator('.menu-drop-marker').innerText(),'');assert.equal(await page.locator('.menu-depth-ruler').count(),0);
  const markerY=await page.locator('.menu-drop-marker').evaluate(n=>n.getBoundingClientRect().top);await page.mouse.move((await child.locator('[data-menu-drag]').boundingBox()).x+48,firstBox.y+firstBox.height-3,{steps:3});assert.equal(await page.locator('.menu-drop-marker').evaluate(n=>n.getBoundingClientRect().top),markerY,'guide stays stable');
  await page.mouse.up();assert.equal(await child.locator('[data-item-depth]').inputValue(),'1','drag right nests the item');
  let childBox=await child.locator('.menu-item-bar').boundingBox();await dragItem(child,-34,childBox.y+childBox.height/2);await page.mouse.up();assert.equal(await child.locator('[data-item-depth]').inputValue(),'0','drag left outdents');
  firstBox=await first.locator('.menu-item-bar').boundingBox();await dragItem(child,0,firstBox.y-6);await page.mouse.up();assert.equal(await page.locator('[data-menu-item]').first().locator('[data-menu-title]').inputValue(),'About us','drag up reorders');
  child=page.locator('[data-menu-item]').first();const parentBox=await page.locator('[data-menu-item]').nth(1).locator('.menu-item-bar').boundingBox();await dragItem(child,34,parentBox.y+parentBox.height+5);await page.mouse.up();
  child=page.locator('[data-menu-item]').nth(1);assert.equal(await child.locator('[data-item-depth]').inputValue(),'1');
  // Escape cancels the tentative move without changing the saved hierarchy.
  firstBox=await page.locator('[data-menu-item]').first().locator('.menu-item-bar').boundingBox();await dragItem(child,-34,firstBox.y-4);await page.keyboard.press('Escape');await page.mouse.up();assert.equal(await child.locator('[data-item-depth]').inputValue(),'1');assert.equal(await page.locator('.menu-drop-marker').count(),0);
  await page.locator('[name="slots[]"][value=header]').check();
  const saved=page.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname==='/manage/menus/');await page.getByRole('button',{name:'Save menu',exact:true}).click();assert.ok((await saved).ok());await page.locator('[data-menu-feedback]').filter({hasText:'Menu settings saved.'}).waitFor();assert.equal(await page.locator('.menu-save-bar [data-menu-feedback]').count(),1,'save feedback is beside the save button');
  await page.reload();assert.equal(await page.locator('[data-menu-item]').count(),2);assert.equal(await page.locator('[data-menu-item]').nth(1).locator('[data-item-depth]').inputValue(),'1');
  const shots=path.resolve(root,'../../work/care-menu-checks');fs.mkdirSync(shots,{recursive:true});await page.locator('[data-menu-item]').nth(1).locator('[data-menu-details]').click();await page.evaluate(()=>scrollTo(0,0));await page.screenshot({path:path.join(shots,'menu-editor.png'),fullPage:true});
  const frontend=await browser.newPage({viewport:{width:1600,height:1000}});await frontend.goto(origin+'/');
  const toggle=frontend.locator('.care-desktop-links .care-nav-toggle').first();await toggle.waitFor();await frontend.locator('.care-desktop-links .care-nav-parent').first().hover();assert.equal(await toggle.getAttribute('aria-expanded'),'true');
  await frontend.locator('.care-desktop-links .care-nav-label>a').first().focus();await frontend.keyboard.press('Escape');assert.equal(await toggle.getAttribute('aria-expanded'),'false');
  assert.equal(await frontend.locator('.care-desktop-links .care-nav-children a').innerText(),'About us');await frontend.screenshot({path:path.join(shots,'frontend-desktop.png')});
  await frontend.setViewportSize({width:390,height:844});await frontend.locator('.care-mobile-navigation>summary').click();
  const mobileToggle=frontend.locator('.vita-menu-drawer .care-nav-toggle').first();await mobileToggle.click();assert.equal(await mobileToggle.getAttribute('aria-expanded'),'true');assert.ok(await frontend.locator('.vita-menu-drawer .care-nav-children a').isVisible());await frontend.screenshot({path:path.join(shots,'frontend-mobile.png')});await frontend.close();
  await page.getByRole('link',{name:'Manage locations',exact:true}).click();await page.waitForURL(/tab=locations/);await page.waitForFunction(()=>document.documentElement.dataset.careMenuReady==='true');await page.locator('[data-page-assignment]').selectOption('vita-de-about');
  await page.locator('[data-page-menu-select]').first().selectOption(menu);
  const locationSave=page.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname==='/manage/menus/');await page.getByRole('button',{name:'Save locations',exact:true}).click();const lr=await locationSave;if(!lr.ok()&&lr.status()!==303)throw Error('Locations failed: '+await lr.text());await page.waitForURL(/status=saved/);await page.screenshot({path:path.join(shots,'menu-locations.png'),fullPage:true});
  await page.goto(origin+'/manage/menus/?menu='+menu);await page.waitForFunction(()=>document.documentElement.dataset.careMenuReady==='true');await page.setViewportSize({width:390,height:844});assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'menu editor fits phone viewport');await page.screenshot({path:path.join(shots,'menu-editor-mobile.png'),fullPage:true});
  await page.getByRole('button',{name:'Delete menu',exact:true}).click();await page.locator('dialog.care-confirm').waitFor();await page.locator('dialog.care-confirm').getByRole('button',{name:'Cancel',exact:true}).click();assert.equal(await page.locator('[data-menu-form] [name=menu]').inputValue(),menu);
  await page.getByRole('button',{name:'Delete menu',exact:true}).click();const deleted=page.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname==='/manage/menus/');await page.locator('[data-confirm-accept]').click();const deleteResponse=await deleted;if(!deleteResponse.ok()&&deleteResponse.status()!==303)throw Error('Delete failed: '+await deleteResponse.text());try{await page.waitForURL(url=>!url.search.includes(menu),{timeout:5000});}catch(error){throw Error('After deletion: '+page.url()+' / '+await page.locator('[data-menu-feedback]').textContent());}
  assert.deepEqual(errors,[]);await page.close();await new Promise(resolve=>{server.once('exit',resolve);server.kill();});server=null;
  console.log('PASS: named menus, content picker, custom link, separate label, indent/outdent, pointer nesting/reordering/cancellation, save/reload, desktop hover/Escape, mobile submenu, page assignments, responsive editor and styled delete confirmation');
 }
}finally{await browser?.close();server?.kill();}})().catch(e=>{console.error(e);if(fs.existsSync(path.join(work,'server.log')))console.error(fs.readFileSync(path.join(work,'server.log'),'utf8').split('\n').filter(line=>/Warning|Notice|Fatal/.test(line)).join('\n'));process.exitCode=1;});
