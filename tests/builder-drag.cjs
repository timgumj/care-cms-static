const assert=require('node:assert/strict'),path=require('node:path'),{pathToFileURL}=require('node:url');
(async()=>{
 const {planDrop,commitDrop,moduleRecord,treeIndex}=await import(pathToFileURL(path.resolve(__dirname,'../examples/svelte-frontend/studio/builder-tree.js')));
 const text=(id,tag='p')=>({id,type:'element',tag,props:{},children:[{id:id+'-text',type:'text',text:id}]}),doc={version:1,nodes:[{id:'main',type:'element',tag:'main',children:[{id:'section',type:'element',tag:'section',children:[text('heading','h1'),text('first'),text('last'),{id:'empty',type:'element',tag:'div',children:[]}]}]}]};
 let plan=planDrop(doc,{kind:'module',type:'paragraph'},{target:'heading',position:'before'},[text('new')]);commitDrop(plan,[text('new')]);assert.equal(doc.nodes[0].children[0].children[0].id,'new');
 plan=planDrop(doc,{kind:'move',id:'new'},{target:'last',position:'after'});commitDrop(plan);assert.deepEqual(doc.nodes[0].children[0].children.slice(0,4).map(n=>n.id),['heading','first','last','new']);
 plan=planDrop(doc,{kind:'move',id:'new'},{target:'empty',position:'inside'});commitDrop(plan);assert.equal(doc.nodes[0].children[0].children.at(-1).children[0].id,'new');
 const before=JSON.stringify(doc);assert.equal(planDrop(doc,{kind:'move',id:'section'},{target:'empty',position:'inside'}),null);assert.equal(planDrop(doc,{kind:'move',id:'main'},{target:'empty',position:'inside'}),null);assert.equal(JSON.stringify(doc),before);
 assert.equal(planDrop(doc,{kind:'move',id:'new'},{target:'new',position:'before'}),null);assert.equal(planDrop(doc,{kind:'move',id:'new'},{target:'empty',position:'inside'}),null,'no-op moves create no history change');
 assert.equal(moduleRecord(treeIndex(doc),'heading-text').node.id,'heading','selecting text exposes the whole heading module');
 const picture=text('picture','img');picture.children=[];doc.nodes[0].children[0].children.push(picture);assert.equal(planDrop(doc,{kind:'move',id:'picture'},{target:'heading',position:'before'}),null,'image dragging remains disabled');
 assert.equal(planDrop(doc,{kind:'module'},{target:'heading',position:'inside'},[text('invalid')]),null);assert.equal(planDrop(doc,{kind:'module'},{target:'empty',position:'inside'},[{id:'nested-main',tag:'main'}]),null);
 const blank={version:1,nodes:[]};commitDrop(planDrop(blank,{kind:'module'},{target:'',position:'inside'},[text('first')]),[text('first')]);assert.equal(blank.nodes.length,1);
 console.log('PASS: before/after/empty-column placement, whole-module selection, cycle/no-op rejection, untouched cancelled moves and disabled image dragging.');
})().catch(e=>{console.error(e);process.exitCode=1;});
