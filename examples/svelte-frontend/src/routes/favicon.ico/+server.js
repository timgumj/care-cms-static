import {CARE_CMS_ORIGIN} from '$app/env/private';
export async function GET({fetch}){
 const response=await fetch(`${CARE_CMS_ORIGIN}/favicon.ico`);
 return new Response(response.ok?response.body:null,{status:response.ok?200:404,headers:{'Content-Type':'image/x-icon','Cache-Control':'public, max-age=300, must-revalidate'}});
}
