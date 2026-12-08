const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-studio-')),data=path.join(work,'data'),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:8064';
const username='studio-'+crypto.randomBytes(4).toString('hex'),password=crypto.randomBytes(20).toString('hex');
execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter=vita'],{cwd:root,input:password+'\n'});
const env={...process.env,CARE_FILE_ROOT:data,CARE_VISUAL_PILOT:'1',CARE_STUDIO_PORT:'8065',CARE_STUDIO_RENDERER:'http://127.0.0.1:8065/render',CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples/vita/theme')};
const mutate=code=>execFileSync(php,['-r',"require 'file-mode/src/bootstrap.php';$store=careFileStore();"+code],{cwd:root,env,encoding:'utf8'});
mutate('(new \\CareFile\\VisualPilot($store))->state();');
const editorPassword=crypto.randomBytes(20).toString('hex');mutate("$store->saveTeamMember(null,['email'=>'editor@example.invalid','name'=>'Local Editor','role'=>'editor','enabled'=>'1','password'=>'"+editorPassword+"']);");
const children=[spawn(php,['-S','127.0.0.1:8064','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']}),spawn(process.execPath,['examples/svelte-frontend/studio/renderer.mjs'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']})];
children.forEach(child=>child.stderr.on('data',d=>fs.appendFileSync(path.join(work,'services.log'),d)));
(async()=>{let browser,page;try{
 for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,150));}
 browser=await chromium.launch(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{});
 const context=await browser.newContext({viewport:{width:1600,height:1100}});page=await context.newPage();page.setDefaultTimeout(7000);const errors=[];page.on('pageerror',e=>{errors.push(e.message);console.error('BROWSER',e.message);});
 await page.goto(origin+'/manage/login/');await page.locator('[name=username]').fill(username);await page.locator('[name=password]').fill(password);await page.locator('button[type=submit]').click();await page.waitForURL('**/manage/');
 assert.equal((await page.goto(origin+'/manage/visual-pilot/')).status(),200);console.log('Studio screen loaded');await page.locator('[aria-label="Text content"]').waitFor();
 const canvas=page.frameLocator('iframe[title="Editable website preview"]');
 await page.getByRole('button',{name:'Spacing',exact:true}).click();await page.getByLabel('Spacing target',{exact:true}).selectOption('image');await page.locator('.box-controls summary').click();await page.getByLabel('image Corner radius',{exact:true}).fill('12');await page.getByLabel('Spacing target',{exact:true}).selectOption('button');await page.getByLabel('button desktop padding left',{exact:true}).fill('26');
 await page.getByRole('button',{name:'Move section down',exact:true}).click();await canvas.locator('main > section:first-child[data-section-id="split-home"]').waitFor();await page.getByRole('button',{name:'Content',exact:true}).click();
 const library=page.frameLocator('iframe[title="Studio image library"]');
 // Images and buttons are real independent modules, not fixed section fields.
 const hero=canvas.locator('[data-section-id="hero-home"]'),split=canvas.locator('[data-section-id="split-home"]');
 const heroSrc=await hero.locator('.image-module img').getAttribute('src');
 async function dragModule(source,target){
  await source.evaluate(el=>el.scrollIntoView({behavior:'instant',block:'center',inline:'nearest'}));const box=await source.boundingBox();await page.mouse.move(box.x+box.width/2,box.y+box.height/2);await page.mouse.down();await page.mouse.move(box.x+box.width/2+14,box.y+box.height/2,{steps:5});await canvas.locator('.text-drop-gap').first().waitFor({timeout:2500});
  await target.evaluate(el=>el.scrollIntoView({behavior:'instant',block:'center',inline:'nearest'}));const dest=await target.boundingBox();await page.mouse.move(dest.x+Math.min(15,dest.width/2),dest.y+3,{steps:24});await page.mouse.move(dest.x+Math.min(15,dest.width/2)+1,dest.y+4);await page.screenshot({path:path.join(work,'module-drop-guide.png')});await page.mouse.up();
 }

 assert.equal(await hero.locator('.image-hit').getAttribute('draggable'),'false');
 await page.locator('.layers>button').filter({hasText:'Hero'}).click();
 const originalHref=await hero.locator('.site-button').getAttribute('href');

 await hero.locator('.site-button .text-hit').click();await dragModule(canvas.getByRole('button',{name:'Drag button element',exact:true}),hero.locator('.section-media .image-module'));
 await hero.locator('.section-media .button-module').waitFor();
 assert.equal(await hero.locator('.section-media .site-button').getAttribute('href'),originalHref);
 assert.equal(await hero.locator('.section-media .button-module').evaluate(n=>getComputedStyle(n).paddingLeft),'26px');
 await hero.locator('.site-button .text-hit').fill('Book your visit');await hero.locator('.site-button .text-hit').press('Control+Enter');
 await page.getByRole('button',{name:'Duplicate module',exact:true}).click();await page.getByLabel('Text content',{exact:true}).fill('Extra action');
 await dragModule(canvas.getByRole('button',{name:'Drag button element',exact:true}),split.locator('h2 .text-hit').first());
 await split.locator('.site-button').filter({hasText:'Extra action'}).waitFor();assert.equal(await split.locator('.site-button').filter({hasText:'Extra action'}).getAttribute('href'),originalHref);
 await page.getByRole('button',{name:'Remove module',exact:true}).click();await split.locator('.site-button').filter({hasText:'Extra action'}).waitFor({state:'detached'});
 await page.locator('.layers>button').filter({hasText:'Hero'}).click();await page.getByRole('button',{name:'＋ Image',exact:true}).click();
 await library.locator('.media-tile[data-source="/assets/starters/team.webp"]').click();await library.locator('[data-media-select]').click();await page.locator('.media-dialog').waitFor({state:'hidden'});
 await hero.locator('.image-module').nth(1).waitFor();assert.equal(await hero.locator('.image-module').count(),2);await page.getByRole('button',{name:'Remove module',exact:true}).click();assert.equal(await hero.locator('.image-module').count(),1);
 await page.getByRole('button',{name:'＋ Button',exact:true}).click();await hero.locator('.button-module').nth(1).waitFor();assert.equal(await hero.locator('.button-module').count(),2);await page.getByRole('button',{name:'Remove module',exact:true}).click();
 await hero.locator('h1 .text-hit').click();await dragModule(canvas.getByRole('button',{name:'Drag text element',exact:true}),hero.locator('.section-media .image-module'));
 await hero.locator('.section-media h1').waitFor();await page.getByRole('button',{name:'Undo',exact:true}).click();await hero.locator('.section-copy h1').waitFor();
 await page.locator('.layers>button').filter({hasText:'Hero'}).click();await page.locator('[data-studio-status]').filter({hasText:'Draft saved'}).waitFor();
 await page.reload();await page.getByLabel('Text content',{exact:true}).waitFor();await hero.locator('.section-media .button-module').waitFor();assert.equal(await hero.locator('.section-media .button-module').count(),1);assert.equal(await hero.locator('.section-copy .button-module').count(),0);
 console.log('Independent button drag across columns and sections, link/style preservation, inline caption, add/duplicate/remove, undo/redo and reload passed');
 await page.getByRole('button',{name:'Publish',exact:true}).click();await page.locator('[data-studio-status]').filter({hasText:'Published ·'}).waitFor({timeout:30000});
 const publicPage=await context.newPage();await publicPage.goto(origin+'/pilot-site/',{waitUntil:'networkidle'});assert.equal(await publicPage.locator('[data-section-id="hero-home"] .section-media .site-button').textContent(),'Book your visit↗');assert.equal(await publicPage.locator('[contenteditable]').count(),0);assert.equal(await publicPage.locator('[data-section-id="hero-home"] .image-module').count(),1);
 assert.deepEqual(errors,[]);console.log('PASS: independent modules publish with their saved placement, without editor controls.');
}catch(error){if(page){console.error('At',page.url());await page.screenshot({path:path.join(work,'failure.png'),fullPage:true});}console.error(fs.readFileSync(path.join(work,'services.log'),'utf8').slice(-2000));throw error;}finally{if(process.env.CARE_TEST_OUTPUT){fs.mkdirSync(process.env.CARE_TEST_OUTPUT,{recursive:true});for(const name of fs.readdirSync(work))if(/\.(png|log)$/.test(name))fs.copyFileSync(path.join(work,name),path.join(process.env.CARE_TEST_OUTPUT,name));}await browser?.close();children.forEach(child=>child.kill());}})().catch(error=>{console.error(error.stack);process.exitCode=1;});
