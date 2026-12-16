// Keep keyboard and assistive-technology navigation inside the editor in full screen.
export function editorFocus(editor, active) {
 const inertSiblings = [];
 function restore() {
  for (const element of inertSiblings.splice(0)) element.inert = false;
 }
 function update(enabled) {
  restore();
  if (!enabled) return;
  for (let element = editor; element.parentElement && element !== document.body; element = element.parentElement) {
   for (const sibling of element.parentElement.children) {
    if (sibling === element || !(sibling instanceof HTMLElement) || sibling.inert) continue;
    sibling.inert = true;
    inertSiblings.push(sibling);
   }
  }
 }
 update(active);
 return {update,destroy:restore};
}
