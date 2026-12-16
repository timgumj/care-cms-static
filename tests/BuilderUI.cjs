async function clickEditor(page,name){
 const reveal=page.getByRole('button',{name:'Show editor toolbar',exact:true});if(await reveal.isVisible())await reveal.click();
 if(['Save draft','Publish page','Publish template','Save page as layout'].includes(name)){const menu=page.getByLabel('Save options',{exact:true});if(!await page.getByRole('button',{name,exact:true}).isVisible())await menu.click();}
 else if(name==='Patterns'){const patterns=page.getByRole('button',{name:'Content library',exact:true});if(await patterns.getAttribute('aria-pressed')!=='true')await patterns.click();return;}
 else if(['Content','Design','Advanced'].includes(name)&&!await page.locator('.inspector').isVisible())await page.getByRole('button',{name:'Block settings',exact:true}).click();
 await page.getByRole('button',{name,exact:true}).click();
}
async function openSection(page, group){
 const section=page.locator('.inspector [data-setting-group="'+group+'"]');
 await section.locator(':scope > summary').waitFor();
 if(!await section.evaluate(node=>node.open))await section.locator(':scope > summary').click();
}
async function openModules(page){if(!await page.locator('.module-buttons').isVisible())await page.getByRole('button',{name:'Add blocks',exact:true}).click();}
async function duplicateSelected(canvas){await canvas.locator('[data-care-builder-selected]').first().hover();await canvas.getByRole('button',{name:'Duplicate block',exact:true}).click();}
module.exports={clickEditor,openSection,openModules,duplicateSelected};
