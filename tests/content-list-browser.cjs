const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-content-list-')),data=path.join(work,'data'),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:8098';
const username='owner-'+crypto.randomBytes(5).toString('hex'),password=crypto.randomBytes(20).toString('hex');
execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter=vita'],{cwd:root,input:password+'\n'});
const env={...process.env,CARE_FILE_ROOT:data,CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples/vita/theme')};
const mutate=code=>execFileSync(php,['-r',"require 'file-mode/src/bootstrap.php';$store=careFileStore();"+code],{cwd:root,env,encoding:'utf8'});
mutate("$store->changeTrash('vita-de-service','trash');$store->changeTrash('vita-en-service','trash');");
const server=spawn(php,['-S','127.0.0.1:8098','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:['ignore','ignore','pipe']});
server.stderr.on('data',d=>fs.appendFileSync(path.join(work,'server.log'),d));
(async()=>{let browser;try{
  for(let i=0;i<80;i++){try{if((await fetch(origin)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}
  browser=await chromium.launch(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{});
  const page=await browser.newPage({viewport:{width:1440,height:1000}});page.setDefaultTimeout(15000);page.on('dialog',d=>d.accept());
  await page.goto(origin+'/manage/login/');await page.locator('[name=username]').fill(username);await page.locator('[name=password]').fill(password);await page.locator('button[type=submit]').click();await page.waitForURL('**/manage/');
  const rows=page.locator('.file-content-datagrid tbody tr');
  for(const query of ['','?sort=title&direction=desc','?sort=path&direction=asc','?sort=updatedAt&direction=desc','?locale=en-AT']){
    await page.goto(origin+'/manage/pages/'+query);
    const first=await rows.first().locator('td').nth(2).innerText();
    assert.equal(first,query.includes('locale=en-AT')?'/en/':'/',`homepage first for ${query}`);
  }
  await page.goto(origin+'/manage/pages/');
  await rows.first().hover();
  const layout=await rows.first().evaluate(row=>{const cell=row.cells[1].getBoundingClientRect(),title=row.querySelector('.care-content-name').getBoundingClientRect(),actions=row.querySelector('.care-content-actions').getBoundingClientRect();return {top:title.top-cell.top,bottom:cell.bottom-actions.bottom,opacity:getComputedStyle(row.querySelector('.care-content-actions')).opacity};});
  assert.equal(layout.opacity,'1');assert.ok(Math.abs(layout.top-layout.bottom)<2,JSON.stringify(layout));
  const headers=(await page.locator('.file-content-datagrid th').allTextContents()).map(text=>text.trim().replace(/\s+/g,' '));
  const tableStyles=await page.locator('.file-content-datagrid').evaluate(table=>{const cell=table.tBodies[0].rows[0].cells[1],style=getComputedStyle(cell);return [style.paddingTop,style.paddingBottom,style.fontSize,style.borderBottomWidth];});
  await page.goto(origin+'/manage/trash/');
  assert.deepEqual((await page.locator('.file-content-datagrid th').allTextContents()).map(text=>text.trim().replace(/\s+/g,' ')),headers);
  assert.equal(await rows.count(),2);
  assert.deepEqual(await page.locator('.file-content-datagrid').evaluate(table=>{const cell=table.tBodies[0].rows[0].cells[1],style=getComputedStyle(cell);return [style.paddingTop,style.paddingBottom,style.fontSize,style.borderBottomWidth];}),tableStyles);
  await rows.first().hover();await rows.first().getByRole('button',{name:'Restore',exact:true}).click();await page.waitForURL('**/manage/trash/?status=restore');assert.equal(await rows.count(),1);
  await page.locator('[data-bulk-all]').check();await page.locator('[name=bulk_top]').selectOption('restore');await page.locator('button[name=apply][value=top]').click();await page.waitForURL('**/manage/trash/?status=bulk&count=1');assert.match(await rows.innerText(),/Trash is empty/);
  mutate("$store->changeTrash('vita-de-service','trash');");await page.goto(origin+'/manage/trash/');await rows.first().hover();await rows.first().getByRole('button',{name:'Remove permanently',exact:true}).click();await page.locator('dialog.care-confirm [data-confirm-accept]').click();await page.waitForURL('**/manage/trash/?status=purge');assert.match(await rows.innerText(),/Trash is empty/);
  mutate("$store->updateSiteSettings(['homepage'=>'static','home_de'=>'vita-de-about','home_en'=>'vita-en-about'],$store->workspace()['configVersion']);");
  await page.goto(origin+'/manage/pages/?sort=title&direction=desc');assert.equal(await rows.first().locator('td').nth(2).innerText(),'/about/');
  console.log('PASS: homepage ordering, balanced hover spacing, matching Trash table, restore and bulk restore.');
}finally{await browser?.close();server.kill();}})().catch(error=>{console.error(error.stack);console.error('Fixture:',work);process.exitCode=1;});
