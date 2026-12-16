import {defineConfig} from 'vite';
import {svelte} from '@sveltejs/vite-plugin-svelte';
import {fileURLToPath} from 'node:url';
const root=fileURLToPath(new URL('.',import.meta.url));
const output=fileURLToPath(new URL('../../../public/assets/studio-pilot',import.meta.url));
export default defineConfig(({isSsrBuild})=>({root,base:'/assets/studio-pilot/',plugins:[svelte({configFile:false,compilerOptions:{runes:true}})],build:isSsrBuild?{outDir:root+'build/server',emptyOutDir:true,ssr:'server.js',rollupOptions:{output:{entryFileNames:'entry.js'}}}:{outDir:output,emptyOutDir:true,manifest:true,rollupOptions:{input:{builder:root+'builder.html',article:root+'article.html',studio:root+'index.html',preview:root+'preview.html',site:root+'site.js'}}}}));
