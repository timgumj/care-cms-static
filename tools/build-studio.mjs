import {execFileSync} from 'node:child_process';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..'),cwd=path.join(root,'examples/svelte-frontend');
for(const args of [[],['--ssr','server.js']])execFileSync(process.execPath,['node_modules/vite/bin/vite.js','build','--config','studio/vite.config.mjs',...args],{cwd,stdio:'inherit',windowsHide:true});
