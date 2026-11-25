(() => {
  'use strict';

  function videoUrl(input) {
    // Read the source of a pasted iframe as text. Its markup is never inserted.
    const source = input.match(/^\s*<iframe\b[^>]*?\ssrc\s*=\s*(["'])([^"'<>]+)\1/i)?.[2] ?? input.trim();
    let url;
    try { url = new URL(source); } catch { return null; }
    if (url.protocol !== 'https:' || url.username || url.password || url.port) return null;

    const segments = url.pathname.split('/').filter(Boolean);
    const [first, second] = segments;
    if (['youtu.be', 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com'].includes(url.hostname)) {
      const id = url.hostname === 'youtu.be' && segments.length === 1 ? first
        : first === 'watch' && segments.length === 1 ? url.searchParams.get('v')
        : ['embed', 'shorts', 'live'].includes(first) && segments.length === 2 ? second : null;
      return id && /^[\w-]{11}$/.test(id) ? 'https://www.youtube-nocookie.com/embed/' + id : null;
    }
    if (['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'].includes(url.hostname)) {
      const player = url.hostname === 'player.vimeo.com';
      const id = player ? (first === 'video' && segments.length === 2 ? second : '') : (segments.length <= 2 ? first : '');
      if (!id || !/^\d{1,15}$/.test(id)) return null;
      const hash = player ? url.searchParams.get('h') : second;
      return 'https://player.vimeo.com/video/' + id + (hash && /^[a-z0-9]{6,32}$/i.test(hash) ? '?h=' + hash : '');
    }
    return null;
  }

  window.CareEmbeds = { videoUrl };
  document.addEventListener('click', event => {
    const link = event.target.closest?.('a.care-embed-link');
    if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const url = videoUrl(link.getAttribute('href') || '');
    if (!url) return;
    event.preventDefault();
    const player = document.createElement('iframe');
    player.className = 'care-embed-player';
    player.title = link.textContent.trim();
    player.allowFullscreen = true;
    player.referrerPolicy = 'strict-origin-when-cross-origin';
    player.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation');
    player.tabIndex = 0;
    player.src = url;
    link.replaceWith(player);
    player.focus();
  });
})();
