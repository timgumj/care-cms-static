const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process'),{chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),work=fs.mkdtempSync(path.join(os.tmpdir(),'care-dashboard-')),data=path.join(work,'data'),php=process.env.PHP_BINARY||'php',origin='http://127.0.0.1:18371';
const username='dashboard-'+crypto.randomBytes(5).toString('hex'),password=crypto.randomBytes(20).toString('hex');
execFileSync(php,['bin/install.php','--data='+data,'--username='+username,'--password-stdin','--origin='+origin,'--starter=vita'],{cwd:root,input:password+'\n'});
const env={...process.env,CARE_FILE_ROOT:data,CARE_STATIC_PUBLISH:'1',CARE_FRONTEND_ORIGIN:origin,CARE_THEME_MEDIA_ROOT:path.join(root,'examples/vita/theme')};
const server=spawn(php,['-S','127.0.0.1:18371','-t','public','public/index.php'],{cwd:root,env,windowsHide:true,stdio:'ignore'});
(async()=>{let browser;try{
  let ready=false;
  for(let i=0;i<80;i++){try{if((await fetch(origin)).ok){ready=true;break;}}catch{}await new Promise(r=>setTimeout(r,150));}
  assert.ok(ready,'test server must start');
  browser=await chromium.launch(process.env.CARE_BROWSER_CHANNEL?{channel:process.env.CARE_BROWSER_CHANNEL}:{});
  for(const locale of ['en','de']){
    const page=await browser.newPage({viewport:{width:1366,height:768}});
    await page.goto(origin+'/manage/login/?_locale='+locale);
    await page.locator('[name=username]').fill(username);await page.locator('[name=password]').fill(password);
    await Promise.all([page.waitForURL('**/manage/'),page.locator('button[type=submit]').click()]);
    const guide=page.locator('[data-care-guide][open]');
    if(await guide.isVisible())await guide.locator('button').click();
    for(const [width,height] of [[1024,768],[1280,720],[1366,768],[1440,900],[1920,1080]]){
      await page.setViewportSize({width,height});
      const dimensions=await page.evaluate(()=>({width:document.documentElement.scrollWidth,height:document.documentElement.scrollHeight,viewportWidth:innerWidth,viewportHeight:innerHeight,sections:[...document.querySelectorAll('.cms-dashboard > *, .cms-dashboard-top-row > *, .cms-dashboard-bottom-row > *, .cms-dashboard-quick-info, .cms-dashboard-activity, .cms-dashboard-traffic, .cms-analytics-stats')].map(n=>({name:n.className,top:Math.round(n.getBoundingClientRect().top),height:Math.round(n.getBoundingClientRect().height)}))}));
      assert.ok(dimensions.width<=dimensions.viewportWidth+1,`${locale} dashboard overflows horizontally at ${width}x${height}: ${JSON.stringify(dimensions)}`);
      assert.ok(dimensions.height<=dimensions.viewportHeight+1,`${locale} dashboard overflows vertically at ${width}x${height}: ${JSON.stringify(dimensions)}`);
      if(width===1024){
        const activity=await page.locator('.cms-dashboard-activity').evaluate(n=>({rect:n.getBoundingClientRect().toJSON(),display:getComputedStyle(n).display,visibility:getComputedStyle(n).visibility}));
        assert.ok(activity.rect?.height>0,`activity remains visible on a short desktop viewport: ${JSON.stringify(activity)}`);
      }
    }
    const desktopArrangement=await page.evaluate(()=>{
      const rect=selector=>{const r=document.querySelector(selector).getBoundingClientRect();return {left:r.left,top:r.top,right:r.right,bottom:r.bottom};};
      return {topColumns:getComputedStyle(document.querySelector('.cms-dashboard-top-row')).gridTemplateColumns.split(' ').length,bottomColumns:getComputedStyle(document.querySelector('.cms-dashboard-bottom-row')).gridTemplateColumns.split(' ').length,welcome:rect('.cms-dashboard-welcome'),compose:rect('.cms-dashboard-compose'),quickInfo:rect('.cms-dashboard-quick-info'),activity:rect('.cms-dashboard-activity')};
    });
    assert.equal(desktopArrangement.topColumns,2,'desktop welcome and create cards use two columns');
    assert.equal(desktopArrangement.bottomColumns,2,'desktop info and activity cards use two columns');
    assert.ok(desktopArrangement.welcome.left<desktopArrangement.compose.left,'welcome card appears to the left of create actions');
    assert.ok(desktopArrangement.quickInfo.left<desktopArrangement.activity.left,'quick info appears to the left of activity');
    const shellColors=await page.evaluate(()=>({toolbar:getComputedStyle(document.querySelector('.cms-toolbar')).backgroundColor,sidebar:getComputedStyle(document.querySelector('.cms-custom-sidebar')).backgroundColor}));
    assert.equal(shellColors.toolbar,'rgb(17, 17, 17)','dashboard toolbar keeps its black appearance');
    assert.equal(shellColors.sidebar,'rgb(17, 17, 17)','dashboard sidebar keeps its existing appearance');
    assert.equal(await page.locator('.cms-custom-sidebar > .cms-sidebar-brand').count(),0,'sidebar omits its redundant brand block');
    assert.ok(await page.locator('.cms-sidebar-nav .cms-sidebar-link').first().evaluate(n=>n.getBoundingClientRect().height)>=32,'sidebar links retain their original vertical spacing');
    const collapseArrow=await page.locator('.cms-sidebar-collapse .care-arrow').evaluate(node=>{
      const style=getComputedStyle(node);
      return [style.width,style.maskImage];
    });
    assert.equal(collapseArrow[0],'16px');
    assert.match(collapseArrow[1],/care-arrow\.svg/);
    const greeting=await page.locator('.cms-overview-title h1').textContent();
    assert.match(greeting,/Welcome!|Willkommen!/,'dashboard uses an exclamation after the greeting');
    assert.ok(greeting.includes(username),'dashboard greeting names the signed-in user');
    const greetingStyle=await page.locator('.cms-dashboard-greeting').evaluate(n=>({
      background:getComputedStyle(n).backgroundColor,
      borderWidth:getComputedStyle(n).borderWidth,
      welcomeWeight:getComputedStyle(n.querySelector('h1 strong')).fontWeight,
      nameWeight:getComputedStyle(n.querySelector('h1 span')).fontWeight,
      casing:getComputedStyle(n.querySelector('h1 strong')).textTransform
    }));
    assert.equal(greetingStyle.background,'rgba(0, 0, 0, 0)','greeting has no surrounding box');
    assert.equal(greetingStyle.borderWidth,'0px','greeting has no surrounding border');
    assert.equal(greetingStyle.welcomeWeight,'700','welcome label is bold');
    assert.equal(greetingStyle.nameWeight,'400','signed-in name is lighter');
    assert.equal(greetingStyle.casing,'uppercase','welcome label is uppercase');
    assert.equal(await page.locator('.cms-dashboard .cms-panel').first().evaluate(n=>getComputedStyle(n).borderRadius),'0px','dashboard panels have square corners');
    assert.equal(await page.locator('.cms-dashboard-compose-actions > a').first().evaluate(n=>getComputedStyle(n).borderRadius),'0px','dashboard action tiles have square corners');
    assert.ok(await page.locator('.cms-overview-heading .cms-outline-button').evaluateAll(nodes=>nodes.every(n=>getComputedStyle(n).borderRadius==='0px')),'quick guide and visit-site controls have square corners');
    assert.equal(await page.locator('#cms-activity').textContent(),locale==='en'?'Recent activities':'Letzte Aktivitäten','activity panel uses the recent activities heading');
    const activityRow=await page.locator('.cms-dashboard-activity-copy').first().evaluate(n=>({
      titleTop:n.querySelector('strong').getBoundingClientRect().top,
      detailsTop:n.querySelector('small').getBoundingClientRect().top,
      titleLeft:n.querySelector('strong').getBoundingClientRect().left,
      detailsLeft:n.querySelector('small').getBoundingClientRect().left,
      details:n.querySelector('small').textContent,
      flexDirection:getComputedStyle(n).flexDirection,
      justifyContent:getComputedStyle(n).justifyContent,
      titleDecoration:getComputedStyle(n.querySelector('strong')).textDecorationLine
    }));
    assert.ok(activityRow.titleTop<activityRow.detailsTop,`activity link precedes its details on separate lines: ${JSON.stringify(activityRow)}`);
    assert.ok(Math.abs(activityRow.titleLeft-activityRow.detailsLeft)<1,`activity text lines share a left edge: ${JSON.stringify(activityRow)}`);
    assert.equal(activityRow.flexDirection,'column','activity content is arranged in a column');
    assert.equal(activityRow.justifyContent,'center','activity content is vertically centered');
    assert.match(activityRow.details,locale==='en'?/Page ·/:/Seite ·/,'activity details show the page type and date');
    assert.equal(activityRow.titleDecoration,'underline','activity title looks like a link before hover');
    assert.equal(await page.locator('.cms-dashboard-compose-actions .is-primary').evaluate(n=>getComputedStyle(n).backgroundColor),'rgb(226, 247, 85)','primary create action uses the lime accent');
    assert.equal(await page.locator('.cms-dashboard-traffic-heading p').textContent(),locale==='en'?'Last 30 days · no cookies':'30 Tage · ohne Cookies','traffic explanation stays concise');
    await page.setViewportSize({width:390,height:900});
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),`${locale} mobile dashboard must not overflow horizontally`);
    assert.equal(await page.locator('.cms-dashboard-top-row').evaluate(n=>getComputedStyle(n).gridTemplateColumns.split(' ').length),1,'mobile dashboard stacks welcome and create cards');
    assert.equal(await page.locator('.cms-dashboard-bottom-row').evaluate(n=>getComputedStyle(n).gridTemplateColumns.split(' ').length),1,'mobile dashboard stacks info and activity cards');
    await page.close();
  }
  console.log('PASS: desktop dashboard fits the viewport and mobile dashboard avoids horizontal overflow in both languages.');
}finally{await browser?.close();server.kill();}})().catch(error=>{console.error(error.stack);process.exitCode=1;});
