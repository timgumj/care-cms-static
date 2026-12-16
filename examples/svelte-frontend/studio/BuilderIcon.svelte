<script>
 let {name,size=18}=$props();
 const paths={
  'align-inherit':'M4 5h16M4 10h10M4 15h16M4 20h10','align-left':'M4 5h16M4 10h10M4 15h16M4 20h10','align-center':'M4 5h16M7 10h10M4 15h16M7 20h10','align-right':'M4 5h16M10 10h10M4 15h16M10 20h10','align-justify':'M4 5h16M4 10h16M4 15h16M4 20h16',
  bold:'M7 3h7a5 5 0 0 1 0 10H7Zm0 10h8a4 4 0 0 1 0 8H7Z',italic:'M10 3h10M4 21h10M15 3 9 21',underline:'M6 3v8a6 6 0 0 0 12 0V3M4 21h16',strikeThrough:'M17 5c-1-2-9-3-10 2-1 5 11 3 10 8-1 5-9 4-11 2M3 11h18',
  subscript:'m4 4 9 12M13 4 4 16M17 15c3-2 5 1 2 3l-2 3h5',superscript:'m4 8 9 12M13 8 4 20M17 2c3-2 5 1 2 3l-2 3h5',
  list:'M9 5h12M9 12h12M9 19h12M3 5h.1M3 12h.1M3 19h.1',numbered:'M10 5h11M10 12h11M10 19h11M3 3h1v5M3 11c4-2 4 1 0 4h3M3 18h3l-2 2 2 1H3',quote:'M4 5h6v7H4c0 4 2 5 4 5M14 5h6v7h-6c0 4 2 5 4 5',indent:'M12 5h9M12 12h9M12 19h9M3 8l5 4-5 4',outdent:'M12 5h9M12 12h9M12 19h9M8 8l-5 4 5 4',unlink:'m3 3 18 18M10 8l3-3a4 4 0 0 1 6 6l-2 2M14 16l-3 3a4 4 0 0 1-6-6l1-1',clear:'M4 4h14M11 4 8 18M4 18h8m3-4 6 6m-6 0 6-6',characters:'M5 19h5v-2a7 7 0 1 1 4 0v2h5',break:'M20 5v8H4m5-5-5 5 5 5',divider:'M3 12h18',
  layers:'m3 7 9-4 9 4-9 4Zm0 5 9 4 9-4M3 17l9 4 9-4',
  plus:'M12 5v14M5 12h14',
  settings:'m10 3-.6 2.2-1.6.9-2.2-.6-2 3.4 1.6 1.6v1.9l-1.6 1.6 2 3.4 2.2-.6 1.6.9.6 2.3h4l.6-2.3 1.6-.9 2.2.6 2-3.4-1.6-1.6v-1.9l1.6-1.6-2-3.4-2.2.6-1.6-.9L14 3Z',
  duplicate:'M8 8h12v12H8ZM16 8V3H3v13h5',
  trash:'M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7',
  wireframe:'M3 3h18v18H3ZM3 8h18M9 8v13M12 12h6M12 16h6',
  help:'M9 8a3 3 0 0 1 6 0c0 3-3 2-3 5M12 17v.1',
  palette:'M12 3a9 9 0 1 0 0 18h1a2 2 0 0 0 1-3.7c-1.4-.8-.8-3.3 1-3.3h3a3 3 0 0 0 3-3c0-4.4-4-8-9-8Z',
  workspace:'M3 4h18v16H3ZM3 8h18M8 8v12M16 8v12',
  library:'M3 4h7v7H3ZM14 4h7v7h-7ZM3 15h7v6H3ZM14 15h7v6h-7',
  close:'m6 6 12 12M6 18 18 6',
  desktop:'M3 3h18v13H3ZM8 21h8M12 16v5',tablet:'M5 2h14v20H5ZM11 18h2',mobile:'M7 2h10v20H7ZM11 18h2',
  drag:'M8 4h.1M16 4h.1M8 12h.1M16 12h.1M8 20h.1M16 20h.1',
  search:'M10 3a7 7 0 1 0 0 14 7 7 0 0 0 0-14Zm5 12 6 6',
  undo:'M9 4 3 10l6 6M3 10h10a7 7 0 0 1 7 7',redo:'m15 4 6 6-6 6M21 10H11a7 7 0 0 0-7 7',
  preview:'M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Zm10-2a2 2 0 1 0 0 4 2 2 0 0 0 0-4',
  expand:'M9 3H3v6m12-6h6v6M3 15v6h6m12-6v6h-6',collapse:'M3 9h6V3m12 6h-6V3M9 21v-6H3m12 6v-6h6',
  exit:'M10 4h10v16H10m3-8H3m4-4-4 4 4 4',external:'M13 4h7v7m0-7-8 8m5 1v7H4V7h7',
  columns:'M3 4h18v16H3ZM12 4v16',spacing:'M4 5h16M4 19h16m-8-12-3 3m3-3 3 3m-3 7-3-3m3 3 3-3m-3-7v10',
  image:'M3 3h18v18H3Zm0 14 6-6 4 4 3-3 5 5',text:'M4 5h16M12 5v15M8 20h8',
  section:'M3 4h18v16H3ZM6 8h12M6 12h7',link:'m10 8 3-3a4 4 0 0 1 6 6l-3 3M14 16l-3 3a4 4 0 0 1-6-6l3-3M8 16l8-8'
 };
</script>
{#if name==='left'||name==='chevron'}
 <span aria-hidden="true" class="care-chevron" class:care-chevron--left={name==='left'} class:care-chevron--right={name==='chevron'}></span>
{:else if name.startsWith('arrow-')}
 <span aria-hidden="true" class={'care-arrow care-arrow--'+name.slice(6)}></span>
{:else}
 <svg aria-hidden="true" width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width={name==='drag'?3:1.6} stroke-linecap="round" stroke-linejoin="round"><path d={paths[name]||paths.section}/>{#if name==='settings'}<circle cx="12" cy="11.5" r="3"/>{:else if name==='help'}<circle cx="12" cy="12" r="10"/>{:else if name==='palette'}<circle cx="7" cy="11" r=".7"/><circle cx="10" cy="7" r=".7"/><circle cx="15" cy="7" r=".7"/>{/if}</svg>
{/if}
