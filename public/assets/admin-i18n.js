(() => {
  const payload = document.getElementById('care-admin-i18n');
  const data = payload ? JSON.parse(payload.textContent) : {locale: 'en', messages: {}};
  globalThis.CareAdminI18n = Object.freeze({
    locale: data.locale,
    text(english, german = '', locale = data.locale) {
      if (locale === 'de' && german) return german;
      const key=data.aliases?.[english]??english;
      if (locale==='en') return key;
      return locale === data.locale ? data.messages[english] ?? data.messages[key] ?? key : key;
    },
  });
})();
