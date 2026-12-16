<script>
 import BuilderIcon from './BuilderIcon.svelte';
 let {active,disabled=false,t,onclick}=$props();
 const label=$derived(active?t('Return to normal view','Zur normalen Ansicht'):t('Full screen','Vollbild'));
</script>

<button type="button" class="fullscreen-control" class:fullscreen-return={active} aria-label={label} title={label} aria-pressed={active} {onclick} {disabled}>
 <BuilderIcon name={active?'collapse':'expand'} size={17}/><span>{label}</span>
</button>
