(()=>{const dialog=document.querySelector('[data-media-details]'),url=document.querySelector('#media-public-url');if(!dialog||!url)return;
 const link=document.createElement('a');link.href='/manage/media/links/';link.className='media-button';link.textContent=document.documentElement.lang.startsWith('de')?'Dieses Bild überall ersetzen':'Replace this image everywhere';
 link.addEventListener('click',()=>{try{link.href='/manage/media/links/?source='+encodeURIComponent(new URL(url.value,location.origin).pathname);}catch{link.href='/manage/media/links/';}});
 dialog.querySelector('[data-public-url]')?.append(link);
})();
