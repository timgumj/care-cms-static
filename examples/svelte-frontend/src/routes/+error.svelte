<script>
  import { page } from '$app/state';

  const english = $derived(/^\/en(?:\/|$)/.test(page.url.pathname));
  const missing = $derived(page.status === 404);
  const title = $derived(missing
    ? (english ? 'Page not found' : 'Seite nicht gefunden')
    : (english ? 'This page is unavailable' : 'Diese Seite ist nicht erreichbar'));
</script>

<svelte:head>
  <title>{title}</title>
  <meta name="robots" content="noindex, nofollow" />
</svelte:head>

<main lang={english ? 'en' : 'de'}>
  <p class="code">{page.status}</p>
  <h1>{title}</h1>
  {#if missing}
    <p>{english ? 'This page may have moved or been removed.' : 'Diese Seite wurde möglicherweise verschoben oder entfernt.'}</p>
  {/if}
  <a href={english ? '/en/' : '/'}>{english ? 'Go to homepage' : 'Zur Startseite'}</a>
</main>

<style>
  main { max-width: 42rem; margin-inline: auto; padding: clamp(4rem, 12vw, 9rem) 1.5rem; text-align: center; font: 1rem/1.5 Inter, system-ui, sans-serif; color: #17304f; }
  .code { margin: 0; font-size: clamp(2rem, 6vw, 4rem); font-weight: 700; }
  h1 { margin: .25em 0; line-height: 1.1; }
  a { display: inline-block; margin-top: 1rem; padding: .6rem 1rem; border: 1px solid currentColor; border-radius: 2rem; color: inherit; text-underline-offset: .15em; }
</style>
