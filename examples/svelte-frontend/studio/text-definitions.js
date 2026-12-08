import schema from '../../../resources/editor/text-definitions.json';
export const textDefinitions=schema;
export const textDevices=schema.devices;
export const textLimit=(scope='studio')=>schema.limits[scope];
export const createTextStyle=()=>structuredClone(schema.defaultStyle);
export const textTypeForTag=tag=>Object.entries(schema.types).find(([,d])=>d.tags.includes(tag))?.[0]||null;
export const textTagOptions=[...schema.types.paragraph.tags,...schema.types.heading.tags];
export const textDefault=(tag,language='en')=>{const type=textTypeForTag(tag);return schema.types[type||'heading'].defaultText[language]||schema.types[type||'heading'].defaultText.en;};
