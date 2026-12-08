import { hydrate } from 'svelte';
import Page from './Page.svelte';
const config=document.getElementById('care-pilot-data');
if(config)hydrate(Page,{target:document.getElementById('care-pilot-page'),props:JSON.parse(config.textContent)});
