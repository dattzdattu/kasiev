/* Language switch: the pages are written in Kiswahili; i18n-data.js holds [English, French]. */
(function () {
  const NAV = {
    'Jinsi inavyofanya kazi': ['How it works', 'Fonctionnement'],
    'Nafasi za kazi': ['Workspaces', 'Espaces de travail']
  };
  const originals = new WeakMap();
  KV.lang = Number(localStorage.getItem('kasiev-lang')) || 0;
  KV.tr = function (sw, en, fr) { return [sw, en, fr][KV.lang]; };

  function translate(text, inNav) {
    const key = text.trim();
    if (!KV.lang || !KV_TEXT[key]) return text;
    const value = ((inNav && NAV[key]) || KV_TEXT[key])[KV.lang - 1];
    return text.replace(key, value);
  }

  function apply() {
    const root = document.getElementById('app');
    if (!root) return;
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_ALL);
    let node;
    while ((node = walker.nextNode())) {
      if (!originals.has(node)) {
        const attrs = {};
        if (node.nodeType === 1) {
          ['aria-label', 'title', 'label', 'alt'].forEach(function (name) {
            if (node.getAttribute(name)) attrs[name] = node.getAttribute(name);
          });
        }
        originals.set(node, { text: node.nodeValue, attrs: attrs });
      }
      const saved = originals.get(node);
      if (node.nodeType === 3) {
        node.nodeValue = translate(saved.text, !!node.parentElement.closest('.product-nav'));
      } else {
        Object.keys(saved.attrs).forEach(function (name) {
          node.setAttribute(name, translate(saved.attrs[name]));
        });
      }
    }
    document.documentElement.lang = ['sw', 'en', 'fr'][KV.lang];
  }

  $('#language').val(String(KV.lang)).on('change', function () {
    KV.lang = Number(this.value);
    localStorage.setItem('kasiev-lang', KV.lang);
    $('#formMessage').text('').removeClass('notice danger');
    apply();
  });
  apply();
})();
