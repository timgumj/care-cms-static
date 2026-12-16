import {mount,tick} from 'svelte';
import {finishEditorBoot} from './editor-boot.js';
import ArticleEditor from './ArticleEditor.svelte';

const config = document.getElementById('care-article-config');
if (config) mount(ArticleEditor, {
  target: document.getElementById('care-article-editor'),
  props: {config: JSON.parse(config.textContent)},
});

tick().then(finishEditorBoot);
