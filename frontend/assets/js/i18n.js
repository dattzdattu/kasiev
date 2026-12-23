/* Database-backed interface translations, with the original bundled strings as a fallback. */
(function () {
  const cfg = window.KV_CONFIG || {};
  const api = String(cfg.apiBase || '').replace(/\/+$/, '');
  const originals = new WeakMap();
  const legacyLocales = ['sw', 'en', 'fr'];
  let languages = [];
  let databaseTranslations = {};
  let observer;
  let translationRequest = 0;

  function savedLocale() {
    const queryLocale = new URLSearchParams(window.location.search).get('l');
    if (queryLocale && /^\d+$/.test(queryLocale)) return legacyLocales[Number(queryLocale)] || 'sw';
    if (queryLocale && /^[a-z]{2,3}(?:-[A-Z]{2})?$/.test(queryLocale)) return queryLocale;
    const value = localStorage.getItem('kasiev-lang');
    if (value && /^\d+$/.test(value)) return legacyLocales[Number(value)] || 'sw';
    if (value) return value;
    try {
      const user = JSON.parse(localStorage.getItem(cfg.userKey || 'kasiev-user') || '{}');
      return user.preferred_locale || 'sw';
    } catch (error) {
      return 'sw';
    }
  }

  KV.locale = savedLocale();
  KV.lang = Math.max(0, legacyLocales.indexOf(KV.locale));
  KV.tr = function (swahili, english, french) {
    const values = { sw: swahili, en: english, fr: french };
    return values[KV.locale] || english || swahili;
  };

  function translate(text) {
    if (!text) return text;
    const trimmed = text.trim();
    if (!trimmed) return text;
    let value = databaseTranslations[trimmed];
    if ((!value || value === trimmed) && KV_EN_TEXT && KV_EN_TEXT[trimmed] && KV.locale !== 'en') {
      const localeIndex = KV.locale === 'sw' ? 0 : KV.locale === 'fr' ? 1 : -1;
      const fallback = localeIndex >= 0 ? KV_EN_TEXT[trimmed][localeIndex] : null;
      if (fallback) value = fallback;
    }
    if ((!value || value === trimmed) && KV_TEXT && KV_TEXT[trimmed] && KV.locale !== 'sw') {
      const fallback = KV_TEXT[trimmed][legacyLocales.indexOf(KV.locale) - 1];
      if (fallback) value = fallback;
    }
    if (!value || value === trimmed) return text;
    const start = text.indexOf(trimmed);
    return text.slice(0, start) + value + text.slice(start + trimmed.length);
  }

  function apply(root) {
    if (!root) return;
    if (root.nodeType === Node.ELEMENT_NODE) {
      if (!originals.has(root)) {
        const rootAttrs = {};
        ['aria-label', 'title', 'alt', 'placeholder', 'label', 'data-i18n-text'].forEach(function (name) {
          if (root.hasAttribute(name)) rootAttrs[name] = root.getAttribute(name);
        });
        if (root.matches('input[type="button"],input[type="submit"],input[type="reset"]') && root.hasAttribute('value')) rootAttrs.value = root.getAttribute('value');
        originals.set(root, { text: root.nodeValue, attrs: rootAttrs });
      }
      const rootSaved = originals.get(root);
      Object.keys(rootSaved.attrs).forEach(function (name) { root.setAttribute(name, translate(rootSaved.attrs[name])); });
    }
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_ALL);
    let node;
    while ((node = walker.nextNode())) {
      if (node.nodeType === Node.TEXT_NODE && node.parentElement?.closest('script,style,noscript,textarea,input')) continue;
      if (!originals.has(node)) {
        const attrs = {};
        if (node.nodeType === Node.ELEMENT_NODE) {
          ['aria-label', 'title', 'alt', 'placeholder', 'label', 'data-i18n-text'].forEach(function (name) {
            if (node.hasAttribute(name)) attrs[name] = node.getAttribute(name);
          });
          if (node.matches('input[type="button"],input[type="submit"],input[type="reset"]') && node.hasAttribute('value')) attrs.value = node.getAttribute('value');
        }
        originals.set(node, { text: node.nodeValue, attrs: attrs });
      }
      const saved = originals.get(node);
      if (node.nodeType === Node.TEXT_NODE) {
        node.nodeValue = translate(saved.text);
      } else if (node.nodeType === Node.ELEMENT_NODE) {
        Object.keys(saved.attrs).forEach(function (name) {
          const translated = translate(saved.attrs[name]);
          node.setAttribute(name, translated);
          if (name === 'data-i18n-text' && node.textContent !== translated) node.textContent = translated;
        });
      }
    }
    document.documentElement.lang = KV.locale;
  }

  function updateLanguageMenu() {
    const select = document.getElementById('language');
    if (!select || !languages.length) return;
    select.innerHTML = languages.map(function (language) {
      return '<option value="' + String(language.code).replace(/["&<>]/g, '') + '">' + String(language.native_name).replace(/[&<>]/g, '') + '</option>';
    }).join('');
    if (!languages.some(function (language) { return language.code === KV.locale; })) {
      const preferred = languages.find(function (language) { return language.is_default; }) || languages[0];
      KV.locale = preferred.code;
    }
    select.value = KV.locale;
  }

  function currentModule() {
    const segments = location.pathname.split('/').filter(Boolean);
    const modulesIndex = segments.lastIndexOf('modules');
    if (modulesIndex !== -1 && segments[modulesIndex + 1]) return segments[modulesIndex + 1];

    const page = segments[segments.length - 1] || '';
    if (page === 'login.php') return 'login';
    if (page === 'agent-apply.php') return 'agent-registration';
    if (page === 'driver-apply.php' || page === 'driver-enrollment.php') return 'driver-registration';
    return 'landing';
  }

  function fetchTranslations() {
    const requestId = ++translationRequest;
    return fetch(api + '/languages', { headers: { Accept: 'application/json' } })
      .then(function (response) { if (!response.ok) throw new Error('Language list unavailable'); return response.json(); })
      .then(function (response) {
        if (requestId !== translationRequest) return null;
        languages = response.data || [];
        updateLanguageMenu();
        const locale = encodeURIComponent(KV.locale);
        const module = encodeURIComponent(currentModule());
        return fetch(api + '/translations?locale=' + locale + '&module=' + module, { headers: { Accept: 'application/json' } });
      })
      .then(function (response) { if (!response || requestId !== translationRequest) return null; if (!response.ok) throw new Error('Translations unavailable'); return response.json(); })
      .then(function (response) { if (response && requestId === translationRequest) databaseTranslations = response.data.translations || {}; })
      .catch(function () {})
      .then(function () { if (requestId === translationRequest) apply(document.body); });
  }

  KV.refreshTranslations = fetchTranslations;

  function persistLanguage(locale) {
    KV.locale = locale;
    KV.lang = Math.max(0, legacyLocales.indexOf(locale));
    localStorage.setItem('kasiev-lang', locale);
    databaseTranslations = {};
    fetchTranslations().then(function () {
      const token = KV.getToken && KV.getToken();
      if (token) {
        fetch(api + '/auth/language', {
          method: 'PUT',
          headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: 'Bearer ' + token },
          body: JSON.stringify({ locale: locale })
        }).catch(function () {});
      }
      $('#formMessage').text('').removeClass('notice danger');
    });
  }

  $(document).on('change', '#language', function () { persistLanguage(this.value); });
  fetchTranslations();
  if (window.MutationObserver) {
    observer = new MutationObserver(function (changes) {
      changes.forEach(function (change) {
        change.addedNodes.forEach(function (node) {
          if (node.nodeType === Node.ELEMENT_NODE) apply(node);
          else if (node.nodeType === Node.TEXT_NODE) {
            if (!originals.has(node)) originals.set(node, { text: node.nodeValue, attrs: {} });
            node.nodeValue = translate(originals.get(node).text);
          }
        });
      });
    });
    observer.observe(document.body, { childList: true, subtree: true });
  }
})();
