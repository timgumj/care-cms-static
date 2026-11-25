import {CARE_CMS_ORIGIN} from '$app/env/private';
export async function readPage(path,query,cookie=''){
 const origin=CARE_CMS_ORIGIN;
 if(!origin||!/^http:\/\/127\.0\.0\.1:\d{4,5}$/.test(origin))throw new Error('Start both services with the PHP demo and Svelte frontend.');
 const params=new URLSearchParams({path});
 for(const key of ['draft','expires','signature'])if(query.has(key))params.set(key,query.get(key));
 const response=await fetch(`${origin}/api/content/?${params}`,{signal:AbortSignal.timeout(8000)});
 if(!response.ok)return null;
 const result=await response.json(),entry=result.entry,template=entry.templateData;
 if(!template)return null;
 let studio={};
 if(cookie&&!result.preview){const context=await fetch(`${origin}/api/studio-context/?path=${encodeURIComponent(path)}`,{headers:{cookie}});if(context.ok)studio=await context.json();}
 return {...entry,preview:result.preview,template,cmsOrigin:origin,studio};
}
