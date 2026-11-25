/* Match the server's existing image-size limit before transferring large camera photos. */
(()=>{
 async function resize(file){
  if(!/^image\/(?:jpeg|png|webp)$/.test(file.type)||file.size>25*1024*1024||!window.createImageBitmap)return file;
  let bitmap;
  try{
   bitmap=await createImageBitmap(file,{imageOrientation:'from-image'});
   const longest=Math.max(bitmap.width,bitmap.height);
   if(longest<=1920&&file.size<=2*1024*1024)return file;
   const scale=Math.min(1,1920/longest),canvas=document.createElement('canvas');
   canvas.width=Math.max(1,Math.round(bitmap.width*scale));canvas.height=Math.max(1,Math.round(bitmap.height*scale));
   const context=canvas.getContext('2d');if(!context)return file;
   context.drawImage(bitmap,0,0,canvas.width,canvas.height);
   const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/webp',.86));
   if(!blob||blob.type!=='image/webp'||blob.size>=file.size)return file;
   return new File([blob],file.name.replace(/\.[^.]+$/,'')+'.webp',{type:'image/webp',lastModified:file.lastModified});
  }catch{return file;}finally{bitmap?.close();}
 }
 async function prepare(data){
  const entries=[...data.entries()],result=new FormData();
  for(const [name,value]of entries)result.append(name,value instanceof File&&value.size?await resize(value):value);
  return result;
 }
 window.CareImageUpload=Object.freeze({prepare});
})();
