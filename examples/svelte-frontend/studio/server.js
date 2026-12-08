import {render} from 'svelte/server';
import Page from './Page.svelte';
export function renderPage(doc,page){return render(Page,{props:{doc,page,editing:false}});}
