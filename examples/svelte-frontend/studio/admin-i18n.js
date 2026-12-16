// The dashboard supplies one local catalog. No network service or website text involved.
import eventFields from '../../../resources/editor/event-field-labels.json';
export const adminText = (english, german = '', locale = 'en') =>
  globalThis.CareAdminI18n?.text(english, german, locale) ?? (locale === 'de' && german ? german : english);
export const adminLabel = (label, locale = 'en') =>
  adminText(label?.en ?? '', label?.de ?? '', locale);

export const adminDevice = (device, locale) => adminText(({desktop:"Desktop",tablet:"Tablet",mobile:"Mobile"})[device]??device,({desktop:"Desktop",tablet:"Tablet",mobile:"Mobil"})[device]??device,locale);
export const adminFieldLabel = (field,locale) => field.labels?.[locale] || (field.plugin==='events'&&field.label===eventFields[field.key]?.en ? adminLabel(eventFields[field.key],locale) : field.label);
export const adminFieldHelp = (field,locale) => field.helpLabels?.[locale] || (field.plugin==='events'&&field.help===eventFields.time_help.en ? adminLabel(eventFields.time_help,locale) : field.help);
