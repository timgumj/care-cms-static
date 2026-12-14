async function clickEditor(page,name){
 const reveal=page.getByRole('button',{name:'Show editor toolbar',exact:true});if(await reveal.isVisible())await reveal.click();
 if(['Save draft','Publish page','Publish template','Save page as layout'].includes(name)){const menu=page.getByLabel('Save options',{exact:true});if(!await page.getByRole('button',{name,exact:true}).isVisible())await menu.click();}
 else if(name==='Patterns'){await page.getByRole('button',{name:'Pattern library',exact:true}).click();return;}
 else if(['Content','Design','Layout','Spacing'].includes(name)&&!await page.locator('.inspector').isVisible())await page.getByRole('button',{name:'Module settings',exact:true}).click();
 if(['Layout','Spacing','Appearance'].includes(name)&&!await page.getByRole('button',{name,exact:true}).isVisible())await page.getByRole('button',{name:'Design',exact:true}).click();
 await page.getByRole('button',{name,exact:true}).click();
}
async function openModules(page){if(!await page.locator('.module-buttons').isVisible())await page.getByRole('button',{name:'Add modules',exact:true}).click();}
async function duplicateSelected(canvas){await canvas.locator('[data-care-builder-selected]').first().hover();await canvas.getByRole('button',{name:'Duplicate module',exact:true}).click();}
module.exports={clickEditor,openModules,duplicateSelected};
