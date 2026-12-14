const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-plugins-')),data=path.join(work,'data'),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:8079';
const username='owner-'+crypto.randomBytes(5).toString('hex'),password=crypto.randomBytes(20).toString('hex'),clientPassword=crypto.randomBytes(20).toString('hex');
execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter=vita','--plugins=none'],{cwd:root,input:password+'\n'});
const env={...process.env,CARE_FILE_ROOT:data,CARE_PAGE_BUILDER:'1',CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples/vita/theme')};
execFileSync(php,['-r',"require 'file-mode/src/bootstrap.php';careFileStore()->saveTeamMember(null,['email'=>'client@example.invalid','name'=>'Content editor','role'=>'editor','enabled'=>'1','password'=>'"+clientPassword+"']);"],{cwd:root,env});
const server=spawn(php,['-S','127.0.0.1:8079','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']});server.stderr.on('data',d=>fs.appendFileSync(path.join(work,'server.log'),d));
(async()=>{let browser;try{
 for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}
 browser=await chromium.launch({headless:true,...(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{})});const context=await browser.newContext({viewport:{width:1600,height:1000}}),page=await context.newPage();page.setDefaultTimeout(20000);const errors=[];page.on('pageerror',e=>errors.push(e.message));
 const login=async(p,user,pw)=>{await p.goto(origin+'/manage/login/');await p.locator('[name=username]').fill(user);await p.locator('[name=password]').fill(pw);await p.locator('button[type=submit]').click();await p.waitForURL('**/manage/');};
 await login(page,username,password);assert.equal(await page.locator('.cms-custom-sidebar a[href="/manage/events/"]').count(),0);assert.equal((await page.request.get(origin+'/manage/events/')).status(),404);
 await page.goto(origin+'/manage/plugins/');assert.equal(await page.getByRole('heading',{name:'Plugins',exact:true}).count(),1);
 const pluginForm=id=>page.locator(`form:has(input[name=plugin][value="${id}"])`);
 const pluginCard=id=>page.locator('#plugin-'+id);
 const switchPlugin=async(id,label)=>{
  await pluginForm(id).getByRole('button',{name:label,exact:true}).click();
  await page.waitForURL(url=>url.pathname==='/manage/plugins/'&&url.searchParams.get('status')==='saved'&&url.hash==='#plugin-'+id);
 };
 for(const href of ['integrations/','settings/add-ons/','booking/','connect/','inquiries/','email/']){
  assert.equal(await page.locator(`.cms-custom-sidebar a[href="/manage/${href}"]`).count(),0,'plugin setup belongs to one navigation entry');
 }
 assert.equal(await page.locator('.cms-custom-sidebar a[href="/manage/plugins/"]').count(),1);
 await page.goto(origin+'/manage/integrations/');assert.equal(new URL(page.url()).pathname,'/manage/plugins/');

 await switchPlugin('cookie-consent','Activate');
 assert.equal(await pluginCard('cookie-consent').locator('[data-state=setup]').textContent(),'Setup needed');
 await pluginCard('cookie-consent').getByRole('link',{name:'Set up'}).click();
 await page.locator('[name=siteId]').fill('123');await page.locator('[name=cookiePolicyId]').fill('456');
 await page.getByRole('button',{name:'Save cookie settings'}).click();await page.waitForURL('**/manage/plugins/cookie-consent/?status=saved');
 const html=async(route='/en/')=>(await page.request.get(origin+route)).text();
 assert.match(await html(),/name="care-consent-provider"/);
 await page.getByRole('link',{name:'Back to Plugins'}).click();
 await switchPlugin('cookie-consent','Deactivate');assert.doesNotMatch(await html(),/name="care-consent-provider"/);
 await switchPlugin('cookie-consent','Activate');assert.match(await html(),/data-site-id="123"/);
 await pluginCard('cookie-consent').getByRole('link',{name:'Manage'}).click();
 await page.locator('[name=provider]').selectOption('custom');
 await page.locator('[name=embed]').fill('<script>window.careBannerConfig = "ready";</script><script defer src="https://banner.example.test/consent.js" data-site="demo"></script>');
 await page.locator('[name=allowedOrigins]').fill('https://api.banner.example.test');
 await page.getByRole('button',{name:'Save cookie settings'}).click();await page.waitForURL('**/manage/plugins/cookie-consent/?status=saved');
 await page.route('https://banner.example.test/consent.js',route=>route.fulfill({contentType:'text/javascript',body:'document.documentElement.dataset.cookieBanner = window.careBannerConfig;'}));
 const customPage=await page.goto(origin+'/en/');
 assert.match(await customPage.text(),/name="care-consent-provider" content="custom"/);
 assert.match(customPage.headers()['content-security-policy'],/https:\/\/api\.banner\.example\.test/);
 await page.waitForFunction(()=>document.documentElement.dataset.cookieBanner==='ready');
 await page.goto(origin+'/manage/plugins/cookie-consent/');
 assert.equal(await page.locator('script[src="https://banner.example.test/consent.js"]').count(),0,'custom banner code loads on the public site only');
 await page.getByRole('link',{name:'Back to Plugins'}).click();
 await switchPlugin('cookie-consent','Deactivate');
 assert.doesNotMatch(await html(),/name="care-consent-provider" content="custom"/);

 await switchPlugin('newsletter','Activate');await pluginCard('newsletter').getByRole('link',{name:'Set up'}).click();
 await page.locator('[name=formId]').fill('987654');await page.getByRole('button',{name:'Save newsletter settings'}).click();await page.waitForURL('**/manage/plugins/newsletter/?status=saved');
 assert.match(await html('/en/newsletter/'),/id="care-newsletter-config"/);
 await page.getByRole('link',{name:'Back to Plugins'}).click();await switchPlugin('newsletter','Deactivate');
 assert.doesNotMatch(await html('/en/newsletter/'),/id="care-newsletter-config"/);

 await switchPlugin('google-sheets','Activate');await pluginCard('google-sheets').getByRole('link',{name:'Set up'}).click();
 await page.waitForURL('**/manage/plugins/google-sheets/');await page.getByRole('heading',{name:'Google Sheets',exact:true}).waitFor();
 await page.getByRole('link',{name:'Back to Plugins'}).click();await switchPlugin('google-sheets','Deactivate');
 await switchPlugin('google-maps','Activate');await pluginCard('google-maps').getByRole('link',{name:'Set up'}).click();
 await page.getByLabel('Browser API key').fill('local-test-key');await page.getByRole('button',{name:'Save Google Maps settings'}).click();await page.waitForURL('**/manage/plugins/google-maps/?status=saved');
 assert.match(await html(),/"maps":true/);
 await page.getByRole('link',{name:'Back to Plugins'}).click();await switchPlugin('google-maps','Deactivate');assert.match(await html(),/"maps":false/);
 await switchPlugin('google-fonts','Activate');assert.match(await html(),/fonts\.googleapis\.com/);
 await switchPlugin('google-fonts','Deactivate');assert.doesNotMatch(await html(),/fonts\.googleapis\.com/);

 await switchPlugin('booking','Activate');await pluginCard('booking').getByRole('link',{name:'Set up'}).click();
 await page.waitForURL('**/manage/plugins/booking/');await page.locator('select[name="provider"]').selectOption('google');
 await page.getByLabel('Booking link',{exact:true}).fill('https://calendar.google.com/calendar/appointments/schedules/test');
 await page.getByRole('button',{name:'Publish booking link'}).click();await page.waitForURL('**/manage/plugins/booking/?status=saved');
 assert.match(await html('/en/planner/'),/calendar\.google\.com\/calendar\/appointments\/schedules\/test/);
 await page.getByRole('link',{name:'Back to Plugins'}).click();await switchPlugin('booking','Deactivate');assert.doesNotMatch(await html('/en/planner/'),/appointments\/schedules\/test/);
 await switchPlugin('booking','Activate');assert.match(await html('/en/planner/'),/appointments\/schedules\/test/);
 await switchPlugin('booking','Deactivate');

 assert.match(await html('/en/contact/'),/id="contact-form"/);
 await switchPlugin('forms','Deactivate');assert.doesNotMatch(await html('/en/contact/'),/id="contact-form"/);
 assert.equal((await page.request.post(origin+'/inquiry/',{form:{page:'vita-en-contact'}})).status(),404);
 await switchPlugin('forms','Activate');assert.match(await html('/en/contact/'),/id="contact-form"/);
 const missing=await page.request.get(origin+'/en/missing-page/');assert.equal(missing.status(),404);assert.match(await missing.text(),/href="\/en\/">Go to homepage/);

 await switchPlugin('events','Activate');
 assert.ok(await page.locator('.cms-custom-sidebar a[href="/manage/events/"]').count()>0);
 await page.goto(origin+'/manage/events/new/');await page.locator('[name=title]').fill('Plugin browser event');await page.locator('[name=slug]').fill('plugin-browser-event');await page.locator('[name=locale]').selectOption('en-AT');await page.getByRole('button',{name:'Create draft',exact:true}).click();await page.waitForURL('**/manage/builder/*/');
 await page.getByRole('button',{name:'Publish event',exact:true}).waitFor();await page.locator('iframe.canvas-ready').waitFor();
 assert.ok(await page.getByRole('button',{name:'Choose featured image',exact:true}).isVisible());
 assert.equal(await page.locator('.event-fields').evaluate(el=>getComputedStyle(el).gridTemplateColumns.split(' ').length),3);
 await page.getByLabel('Closing date',{exact:true}).fill('2030-12-21');await page.getByLabel('Opening time',{exact:true}).fill('18:00');await page.getByLabel('Closing time',{exact:true}).fill('20:00');await page.getByLabel('Event website',{exact:true}).fill('https://example.invalid/event');
 await page.getByRole('button',{name:'Publish event',exact:true}).click();await page.getByRole('button',{name:'Update event',exact:true}).waitFor();
 await page.goto(origin+'/en/events/',{waitUntil:'networkidle'});assert.ok((await page.locator('.care-events').textContent()).includes('20:00 Uhr'));assert.equal(await page.locator('.care-event-link svg').count(),1);assert.equal(await page.locator('.care-event-row').evaluate(el=>getComputedStyle(el).borderTopWidth),'1px');
 const dashboard=page.waitForResponse(r=>r.url()===origin+'/manage/'&&r.request().resourceType()==='document');await page.locator('.cms-toolbar a[href="/manage/"]').click();assert.equal((await dashboard).status(),200);
 await page.goto(origin+'/manage/plugins/');await switchPlugin('events','Deactivate');assert.equal((await page.request.get(origin+'/en/events/')).status(),404);assert.equal((await page.request.get(origin+'/en/events/plugin-browser-event/')).status(),404);
 await switchPlugin('events','Activate');assert.match(await html('/en/events/'),/Plugin browser event/);
 await switchPlugin('announcements','Activate');assert.equal((await page.request.get(origin+'/manage/announcements/')).status(),200);
 await switchPlugin('announcements','Deactivate');assert.equal((await page.request.get(origin+'/manage/announcements/')).status(),404);
 for(const width of [1440,390]){await page.setViewportSize({width,height:950});assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Plugin cards fit desktop and mobile');}
 const client=await browser.newPage();await login(client,'client@example.invalid',clientPassword);assert.equal((await client.request.get(origin+'/manage/plugins/')).status(),403);assert.equal(await client.locator('.cms-custom-sidebar a[href="/manage/plugins/"]').count(),0);
 assert.deepEqual(errors,[]);console.log('Passed plugin activation/deactivation, event creation/editing/publishing, frontend routing, restored data, mobile layout and administrator-only controls.');
}finally{await browser?.close();server.kill();}})().catch(e=>{console.error(e);console.error('Fixture logs:',path.join(work,'server.log'));process.exitCode=1;});
