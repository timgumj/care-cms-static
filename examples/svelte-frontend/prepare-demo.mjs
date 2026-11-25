import {cp,mkdir} from 'node:fs/promises';
const destination=new URL('./static/theme/',import.meta.url);
await mkdir(destination,{recursive:true});
await cp(new URL('../demo/theme/',import.meta.url),destination,{recursive:true});
