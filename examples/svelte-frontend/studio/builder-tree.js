// Placement rules shared by the tree, canvas and palette. No mutation before a valid drop.
export const isContainer=n=>n?.type==='element'&&['main','section','div','article','aside','header','footer','nav','li','blockquote','figure'].includes(n.tag);
export function treeIndex(document){
 const records=[],byId=new Map();
 function walk(list,parent=null){for(const node of list){const record={node,parent,list};records.push(record);byId.set(node.id,record);walk(node.children||[],node);}}
 walk(document.nodes);return {records,byId};
}
export function moduleRecord(index,id){
 let record=index.byId.get(id);if(!record)return null;
 if(record.node.type==='text'&&record.parent)record=index.byId.get(record.parent.id);
 while(record?.parent&&['span','strong','em','b','i','u','s','sub','sup','small','time'].includes(record.node.tag)&&['p','a','h1','h2','h3','h4','h5','h6','span','strong','em','b','i','u','s','sub','sup','li'].includes(record.parent.tag))record=index.byId.get(record.parent.id);
 return record;
}
function below(index,id,ancestor){let record=index.byId.get(id);while(record){if(record.node.id===ancestor)return true;record=record.parent?index.byId.get(record.parent.id):null;}return false;}
export function planDrop(document,payload,spot,roots=[],index=treeIndex(document)){
 if(!payload||!spot||!['move','module','pattern','binding'].includes(payload.kind)||!['before','after','inside'].includes(spot.position))return null;
 const from=payload.kind==='move'?moduleRecord(index,payload.id):null;
 if(payload.kind==='move'&&(!from||from.node.tag==='img'||from.node.type==='locked'||from.node.tag==='main'))return null;
 let target=spot.target?moduleRecord(index,spot.target):null,list,parent=null,at;
 if(spot.target&&!target)return null;
 if(from&&target&&below(index,target.node.id,from.node.id))return null;
 if(spot.position==='inside'){
  if(target&&!isContainer(target.node))return null;
  if(!target){const main=document.nodes.find(n=>n.tag==='main');target=main?index.byId.get(main.id):null;}
  parent=target?.node||null;list=parent?parent.children:document.nodes;at=list.length;
 }else{
  if(!target)return null;
  while(target.parent&&!isContainer(target.parent))target=index.byId.get(target.parent.id);
  if(from&&below(index,target.node.id,from.node.id))return null;
  if(target.node.tag==='main'){
   parent=target.node;list=parent.children;at=spot.position==='before'?0:list.length;
  }else{parent=target.parent;list=target.list;at=list.indexOf(target.node)+(spot.position==='after'?1:0);}
 }
 const incoming=from?[from.node]:roots;
 if(parent&&incoming.some(n=>n.tag==='main'))return null;
 if(parent?.module==='slider'&&incoming.some(n=>n.module!=='slide'))return null;
 if(from?.node.module==='slide'&&(parent?.module!=='slider'||from.parent?.module==='slider'&&from.parent!==parent&&from.parent.children.length<=1))return null;
 if(parent?.module==='slider'&&parent!==from?.parent&&parent.children.length+incoming.length>12)return null;
 if(from&&from.list===list){const old=list.indexOf(from.node);if(old<at)at--;if(old===at)return null;}
 return {list,index:at,parent,from,spot:{target:target?.node.id||'',position:spot.position}};
}
export function commitDrop(plan,nodes=[]){
 if(!plan)return [];
 const incoming=plan.from?[plan.from.node]:nodes;
 if(plan.from)plan.from.list.splice(plan.from.list.indexOf(plan.from.node),1);
 plan.list.splice(plan.index,0,...incoming);return incoming;
}
