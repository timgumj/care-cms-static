import {copyFile,mkdir} from 'node:fs/promises';
const destination=new URL('../public/assets/vendor/grapesjs/',import.meta.url);
await mkdir(destination,{recursive:true});
await copyFile(new URL('../node_modules/grapesjs/dist/grapes.min.js',import.meta.url),new URL('grapes.min.js',destination));
await copyFile(new URL('../node_modules/grapesjs/dist/css/grapes.min.css',import.meta.url),new URL('grapes.min.css',destination));
console.log('Prepared self-hosted editor assets from the locked npm dependency.');
