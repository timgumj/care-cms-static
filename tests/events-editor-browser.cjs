const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-languages-')),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:18391';
const username='language-'+crypto.randomBytes(5).toString('hex'),password=crypto.randomBytes(20).toString('hex');
(async()=>{let browser,server;try{
 browser=await chromium.launch(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{});
 for(const starter of ['vita']){
  const data=path.join(work,starter);
  execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter='+starter,'--plugins=events'],{cwd:root,input:password+'\n',stdio:['pipe','pipe','pipe']});
  const env={...process.env,CARE_FILE_ROOT:data,CARE_PAGE_BUILDER:'1',CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples',starter,'theme')};
  server=spawn(php,['-S','127.0.0.1:18391','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']});
  server.stderr.on('data',d=>fs.appendFileSync(path.join(work,'server.log'),d));
  for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}

  const page=await browser.newPage({viewport:{width:1600,height:1000}}),errors=[];page.on('pageerror',e=>errors.push(e.stack||e.message));
  page.on('response',r=>{if(r.request().resourceType()==='script'&&!(r.headers()['content-type']||'').includes('javascript'))console.log('Script response',r.status(),r.url(),r.headers()['content-type']);});
  await page.route('**/*',r=>r.request().resourceType()==='image'?r.abort():r.continue());
  await page.goto(origin+'/manage/login/?_locale=en');await page.locator('[name=username]').fill(username);await page.locator('[name=password]').fill(password);
  await Promise.all([page.waitForURL('**/manage/'),page.locator('button[type=submit]').click()]);
  if(await page.locator('[data-care-guide][open]').count())await page.locator('[data-care-guide] button').click();
  await page.goto(origin+'/manage/events/new/');
  const values={event_start_date:'2026-12-19',event_opening_date:'2026-12-20',event_date:'2026-12-21',event_start_time:'13:00',event_end_time:'20:00',event_location:'Test venue',event_address:'Vienna test address',event_website:'https://example.invalid/event'};
  await page.locator('.event-metadata').waitFor({timeout:60000});
  assert.ok(page.url().includes('/manage/builder/'),'Add event opens the editor directly');assert.equal(await page.locator('[data-entry-create]').count(),0,'no setup form');
  await page.getByLabel('Page title',{exact:true}).fill('Event field regression');
  const labels={event_start_date:'Start date',event_opening_date:'Opening date',event_date:'Closing date',event_start_time:'Opening time',event_end_time:'Closing time',event_location:'Venue',event_address:'Address',event_website:'Event website'};
  for(const [key,value]of Object.entries(values)){const input=page.getByLabel(labels[key],{exact:true});await input.fill(value);if(key.includes('time'))assert.equal(await input.getAttribute('type'),'time');if(key.includes('date'))assert.equal(await input.getAttribute('type'),'date');}
  fs.mkdirSync(path.resolve(root,'../../work/care-event-checks'),{recursive:true});
  const id=page.url().match(/builder\/([^/]+)/)[1];const state=await(await page.request.get(origin+'/manage/builder/'+id+'/state/')).json();
  assert.ok(state.page.autoDraft,'new working event remains private until saving');
  assert.equal(await page.locator('.event-fields input').count(),8);
  assert.equal(await page.locator('.event-fields').evaluate(n=>getComputedStyle(n).gridTemplateColumns.split(' ').length),3);
  assert.ok(await page.locator('.canvas-area').evaluate(n=>!!n.querySelector('.event-metadata')),'description and fields share one scrolling centre column');
  if(await page.locator('.editor-overview').isVisible())await page.locator('.editor-overview').getByRole('button',{name:'Featured image',exact:true}).click();
  assert.ok(await page.locator('.inspector .page-details').isVisible(),'featured image controls are available on opening the event');
  await page.locator('.event-metadata').scrollIntoViewIfNeeded();await page.screenshot({path:path.resolve(root,'../../work/care-event-checks/event-editor.png')});
  const update=page.waitForResponse(r=>r.url().endsWith('/save/')&&r.request().method()==='POST');await page.getByRole('button',{name:'Publish event',exact:true}).click();assert.ok((await update).ok(),'event publishes successfully');
  await page.goto(origin+'/events/');const listing=await page.locator('.care-events').innerText();assert.ok(listing.includes('Event field regression')&&listing.includes('19.12.2026')&&listing.includes('20.12.2026')&&listing.includes('21.12.2026'),'frontend renders start, opening and closing dates');
  assert.equal(await page.locator('[data-event-ends],[data-event-archive]').count(),0,'general event pages have no Eva expiry/archive hooks');
  await page.goto(origin+'/manage/articles/');assert.ok(!(await page.locator('main').innerText()).includes('Event field regression'),'events stay separate from ordinary articles');
  assert.deepEqual(errors,[]);await page.close();await new Promise(resolve=>{server.once('exit',resolve);server.kill();});server=null;
  console.log('PASS: new event date/time/venue/link fields, persistence, three-column editor, shared scrolling, featured image controls, publishing, all frontend dates, no Eva archive automation');
 }
}finally{await browser?.close();server?.kill();}})().catch(e=>{console.error(e);process.exitCode=1;});
