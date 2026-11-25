import {CARE_CMS_ORIGIN} from '$app/env/private';
import {error} from '@sveltejs/kit';
export async function GET({params,fetch}){
 if(!/^[a-f0-9]{32}\.(?:jpg|png|webp|gif)$/.test(params.file))error(404);
 const response=await fetch(`${CARE_CMS_ORIGIN}/assets/uploads/${params.file}`);
 if(!response.ok)error(404);
 return new Response(response.body,{headers:{'Content-Type':response.headers.get('content-type'),'X-Content-Type-Options':'nosniff','Cache-Control':'public, max-age=300'}});
}
