import {mount} from 'svelte';
import PageBuilder from './PageBuilder.svelte';
const target=document.getElementById('care-page-builder');
const config=document.getElementById('care-builder-state');
mount(PageBuilder,{target,props:{pageId:target.dataset.pageId,initialState:config?JSON.parse(config.textContent):null}});
