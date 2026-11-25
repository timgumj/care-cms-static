<script>
  import ThemePage from '$lib/ThemePage.svelte';
  let { data } = $props();
</script>

{#key data.id}<ThemePage {data}/>{/key}
