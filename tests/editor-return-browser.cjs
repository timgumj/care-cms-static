const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-editor-return-')),data=path.join(work,'data'),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:8075';
const username='owner-'+crypto.randomBytes(5).toString('hex'),password=crypto.randomBytes(20).toString('hex'),clientPassword=crypto.randomBytes(20).toString('hex');
execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter=vita'],{cwd:root,input:password+'\n'});
const env={...process.env,CARE_FILE_ROOT:data,CARE_VISUAL_PILOT:'0',CARE_PAGE_BUILDER:'0',CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples/vita/theme')};
const mutate=code=>execFileSync(php,['-r',"require 'file-mode/src/bootstrap.php';$store=careFileStore();"+code],{cwd:root,env,encoding:'utf8'});
mutate("$store->saveTeamMember(null,['email'=>'client@example.invalid','name'=>'Client','role'=>'editor','enabled'=>'1','password'=>'"+clientPassword+"']);");
const clientId=mutate("foreach($store->accounts() as $id=>$a)if($a['username']==='client@example.invalid')echo $id;").trim();
const server=spawn(php,['-S','127.0.0.1:8075','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']});server.stderr.on('data',d=>fs.appendFileSync(path.join(work,'server.log'),d));
(async()=>{let browser,page;try{
 for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}
 browser=await chromium.launch(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{});
 const errors=[],context=await browser.newContext({viewport:{width:1600,height:1100}});page=await context.newPage();page.on('pageerror',e=>{errors.push(e.message);console.error('BROWSER',e.message);});
 async function login(p,user,pw){await p.goto(origin+'/manage/login/');await p.locator('[name=username]').fill(user);await p.locator('[name=password]').fill(pw);await p.locator('button[type=submit]').click();await p.waitForURL('**/manage/');}
 await login(page,username,password);
 for(const id of ['vita-en-home','vita-en-about']){
  await page.goto(origin+'/manage/edit/'+id+'/?mode=content');await page.locator('[data-connected-preview]').waitFor();await page.locator('[data-fullscreen]').click();await page.locator('[data-return-workspace]').waitFor({state:'visible'});
  assert.equal(await page.evaluate(()=>!!document.fullscreenElement||document.querySelector('.connected-fallback-fullscreen')!==null),true);
  await page.screenshot({path:path.join(work,id+'-fullscreen-return.png')});await page.locator('[data-return-workspace]').click();await page.waitForFunction(()=>!document.fullscreenElement&&!document.querySelector('.connected-fallback-fullscreen'));assert.equal(await page.locator('#cms-admin-sidebar').isVisible(),true);
 }
 await page.goto(origin+'/manage/edit/vita-en-home/?mode=design');await page.locator('.gjs-frame').waitFor();await page.locator('[data-fullscreen-toggle]').click();await page.locator('.pm-return-workspace').waitFor({state:'visible'});assert.equal(await page.locator('.pm-builder-fullscreen').count(),1);await page.screenshot({path:path.join(work,'designer-fullscreen-return.png')});await page.locator('.pm-return-workspace').click();assert.equal(await page.locator('.pm-builder-fullscreen').count(),0);assert.equal(await page.locator('#cms-admin-sidebar').isVisible(),true);
 assert.deepEqual(errors,[]);console.log('PASS: existing Home and About content editors and the designer editor all restore the CMS workspace with a dedicated return button.');
}catch(e){if(page)await page.screenshot({path:path.join(work,'failure.png'),fullPage:true});console.error(fs.readFileSync(path.join(work,'server.log'),'utf8').slice(-2200));throw e;}finally{await browser?.close();server.kill();if(process.env.CARE_TEST_OUTPUT){fs.mkdirSync(process.env.CARE_TEST_OUTPUT,{recursive:true});for(const name of fs.readdirSync(work))if(/\.(png|log)$/.test(name))fs.copyFileSync(path.join(work,name),path.join(process.env.CARE_TEST_OUTPUT,name));}}})().catch(e=>{console.error(e.stack);process.exitCode=1;});
