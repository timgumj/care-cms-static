// Reveal one complete editor, after its first layout and local font have settled.
let revealing=false;
export async function finishEditorBoot(){
 if(revealing||!document.body.classList.contains('care-editor-booting'))return;
 revealing=true;
 let timer;await Promise.race([document.fonts?.ready??Promise.resolve(),new Promise(resolve=>timer=setTimeout(resolve,300))]);clearTimeout(timer);
 await new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)));
 document.body.classList.remove('care-editor-booting');
 document.querySelectorAll('[data-builder-boot],[data-article-boot]').forEach(node=>node.remove());
 document.documentElement.dataset.careEditorReady='';
}
