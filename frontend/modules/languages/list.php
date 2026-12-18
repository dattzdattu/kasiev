<?php
$base = '../../';
$title = 'Language management';
$activePage = 'languages';
$crumb = 'Administration';
include '../../includes/workspace-start.php';
?>
<section class="panel language-overview">
  <div class="row language-panel-heading">
    <div><p class="eyebrow">MULTILINGUAL PLATFORM</p><h2>Language management</h2><p class="muted">Manage enabled languages and translate interface text across the portal.</p></div>
    <button type="button" class="primary" id="addLanguage">＋ Add language</button>
  </div>
  <div class="language-stats" id="languageStats"><div class="language-stat"><strong>—</strong><span>Enabled languages</span></div><div class="language-stat"><strong>—</strong><span>Default language</span></div><div class="language-stat"><strong>—</strong><span>Translation keys</span></div><div class="language-stat"><strong>—</strong><span>Overall coverage</span></div></div>
  <div class="language-list" id="languageList"><p class="muted">Loading languages…</p></div>
</section>

<section class="panel translation-panel">
  <div class="row language-panel-heading">
    <div><p class="eyebrow">MODULE TRANSLATIONS</p><h2>Translate interface text by module</h2><p class="muted">Scan the portal's interface labels, then add a translation for each enabled language.</p></div>
    <div class="translation-tools"><input id="translationSearch" type="search" placeholder="Search text or key" aria-label="Search text or key"><select id="translationModule" aria-label="Select module"><option value="">All modules</option></select><button type="button" class="secondary" id="scanModules">Scan all modules</button><button type="button" class="secondary" id="addTranslation">＋ Add text</button></div>
  </div>
  <p id="languageMessage" class="muted" role="status"></p>
  <div class="tablebox language-table-wrap"><table class="language-table"><thead id="translationHead"></thead><tbody id="translationRows"><tr><td class="muted">Loading translations…</td></tr></tbody></table></div>
</section>

<dialog id="languageDialog" class="language-dialog"><form id="languageForm"><h2>Add language</h2><label>Language name<input name="name" required maxlength="100" placeholder="e.g. Hindi"></label><label>Native name<input name="native_name" required maxlength="100" placeholder="e.g. हिन्दी"></label><label>Language code<input name="code" required maxlength="10" pattern="[a-z]{2,3}(-[A-Z]{2})?" placeholder="e.g. hi"></label><div class="row"><button type="button" class="secondary" id="cancelLanguage">Cancel</button><button type="submit" class="primary">Save language</button></div><p id="languageFormMessage" role="alert"></p></form></dialog>
<dialog id="translationDialog" class="language-dialog"><form id="translationForm"><h2>Add interface text</h2><label>Module<input name="module" required maxlength="100" placeholder="e.g. login"></label><label>Key<input name="key" required maxlength="190" placeholder="e.g. login.submit"></label><label>Source text<input name="source_text" required maxlength="5000" placeholder="Text shown in the default language"></label><div class="row"><button type="button" class="secondary" id="cancelTranslation">Cancel</button><button type="submit" class="primary">Add text</button></div><p id="translationFormMessage" role="alert"></p></form></dialog>
<?php include '../../includes/workspace-end.php'; ?>
<style>
.language-panel-heading{justify-content:space-between;align-items:flex-start;gap:18px}.language-panel-heading h2{margin:4px 0}.language-panel-heading .muted{margin:4px 0}.eyebrow{font-size:11px;letter-spacing:.16em;color:#315cff;margin:0}.language-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:18px 0}.language-stat{border:1px solid #dce5ef;border-radius:12px;padding:14px;display:grid;gap:4px}.language-stat strong{font-size:20px}.language-stat span{font-size:12px;color:#70809a}.language-list{display:grid;gap:8px}.language-card{display:grid;grid-template-columns:minmax(150px,1fr) 100px minmax(90px,160px) auto;gap:12px;align-items:center;border:1px solid #dce5ef;border-radius:12px;padding:12px}.language-identity{display:flex;gap:12px;align-items:center}.language-code{width:40px;height:40px;border-radius:11px;background:#0e6e75;color:white;display:grid;place-items:center;font-weight:700;text-transform:uppercase}.language-identity small{display:block;color:#77859a}.language-progress{height:6px;border-radius:6px;background:#e8edf2;overflow:hidden}.language-progress i{display:block;height:100%;background:#16a39d}.language-actions{display:flex;gap:8px;flex-wrap:wrap}.language-actions button,.translation-tools button{white-space:nowrap}.language-badge{font-size:11px;padding:4px 8px;background:#e8f7f3;color:#10756f;border-radius:20px}.translation-tools{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end}.translation-tools input,.translation-tools select{min-width:150px;max-width:235px}.language-table-wrap{overflow-x:auto}.language-table{min-width:900px;width:100%;border-collapse:collapse}.language-table th,.language-table td{border-bottom:1px solid #e2e9f0;padding:9px;text-align:left;vertical-align:middle}.language-table th{font-size:12px;color:#65758a;background:#f6f8fb}.language-table td input,.language-table td textarea,.language-table td select{width:100%;min-width:125px}.language-table textarea{min-height:54px;resize:vertical}.language-dialog{border:1px solid #dce5ef;border-radius:16px;padding:24px;width:min(440px,calc(100% - 32px));box-shadow:0 24px 70px #172a4430}.language-dialog::backdrop{background:#0d203c80}.language-dialog form{display:grid;gap:14px}.language-dialog label{display:grid;gap:6px}.language-dialog .row{justify-content:flex-end}.translation-key small{color:#7d899a;display:block;margin-top:3px}@media(max-width:800px){.language-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.language-card{grid-template-columns:1fr 1fr}.language-actions{grid-column:1/-1}.language-panel-heading{flex-direction:column}.translation-tools{justify-content:flex-start}}
</style>
<script>
$(function () {
  const api = KV.apiBase;
  const headers = { Accept: 'application/json', Authorization: 'Bearer ' + KV.getToken() };
  const esc = KV.escapeHtml;
  const message = function (text, bad) { $('#languageMessage').text(text || '').toggleClass('danger', !!bad); };
  let languages = [];
  let items = [];
  let debounce;

  function request(options) { return $.ajax(Object.assign({ dataType: 'json', headers: headers }, options)); }
  function refreshOverview() {
    request({ url: api + '/admin/languages' }).done(function (res) {
      const data = res.data || {};
      languages = data.languages || [];
      const enabled = languages.filter(function (lang) { return lang.is_active; });
      const coverage = enabled.length ? (enabled.reduce(function (sum, lang) { return sum + Number(lang.coverage || 0); }, 0) / enabled.length).toFixed(1) : '0.0';
      $('#languageStats').html('<div class="language-stat"><strong>' + enabled.length + '</strong><span>Enabled languages</span></div><div class="language-stat"><strong>' + esc((languages.find(function (lang) { return lang.is_default; }) || {}).native_name || '—') + '</strong><span>Default language</span></div><div class="language-stat"><strong>' + Number(data.key_count || 0) + '</strong><span>Translation keys</span></div><div class="language-stat"><strong>' + coverage + '%</strong><span>Translation coverage</span></div>');
      $('#languageList').html(languages.map(function (lang) {
        const actions = (lang.is_default ? '<span class="language-badge">Default</span>' : '<button type="button" class="secondary" data-default="' + lang.id + '">Set default</button>')
          + '<button type="button" class="secondary" data-toggle-language="' + lang.id + '" data-enabled="' + (lang.is_active ? '1' : '0') + '">' + (lang.is_active ? 'Disable' : 'Enable') + '</button>';
        return '<div class="language-card"><div class="language-identity"><span class="language-code">' + esc(lang.code) + '</span><span><strong>' + esc(lang.name) + '</strong><small>' + esc(lang.native_name) + ' · ' + esc(lang.code) + '</small></span></div><span>' + (lang.is_active ? '<span class="language-badge">Active</span>' : '<span class="language-badge">Disabled</span>') + '</span><span><strong>' + Number(lang.coverage || 0).toFixed(1) + '%</strong><small> Translation coverage</small><span class="language-progress"><i style="width:' + Math.min(100, Number(lang.coverage || 0)) + '%"></i></span></span><div class="language-actions">' + actions + '</div></div>';
      }).join(''));
      refreshModuleOptions(data.modules || []);
      loadTranslations();
    }).fail(function (xhr) { message(KV.errorMessage(xhr, 'Could not load language settings.'), true); });
  }

  function refreshModuleOptions(modules) {
    const selected = $('#translationModule').val() || '';
    $('#translationModule').html('<option value="">All modules</option>' + modules.map(function (module) { return '<option value="' + esc(module) + '">' + esc(module) + '</option>'; }).join('')).val(selected);
  }

  function loadTranslations() {
    const filters = {};
    const module = $('#translationModule').val();
    const search = $('#translationSearch').val().trim();
    if (module) filters.module = module;
    if (search) filters.search = search;
    request({ url: api + '/admin/translations', data: filters }).done(function (res) {
      items = res.data.items || [];
      languages = res.data.languages || languages.filter(function (lang) { return lang.is_active; });
      $('#translationHead').html('<tr><th>Module</th><th>Field / menu key</th>' + languages.map(function (lang) { return '<th>' + esc(lang.native_name) + '<small>' + esc(lang.code) + '</small></th>'; }).join('') + '<th></th></tr>');
      if (!items.length) { $('#translationRows').html('<tr><td colspan="' + (languages.length + 3) + '" class="muted">No labels found. Scan the modules or add a text key.</td></tr>'); return; }
      $('#translationRows').html(items.map(function (item) {
        const values = {};
        (item.translations || []).forEach(function (translation) { values[translation.language.code] = translation.value || ''; });
        return '<tr data-key-id="' + item.id + '"><td><input data-module value="' + esc(item.module) + '" readonly></td><td class="translation-key"><input value="' + esc(item.key) + '" readonly><small>' + esc(item.source_text) + '</small></td>' + languages.map(function (lang) { return '<td><textarea data-locale="' + esc(lang.code) + '" aria-label="' + esc(lang.native_name + ' translation for ' + item.key) + '" placeholder="Add ' + esc(lang.native_name) + '">' + esc(values[lang.code] || '') + '</textarea></td>'; }).join('') + '<td><button type="button" class="secondary" data-save-row>Save</button></td></tr>';
      }).join(''));
    }).fail(function (xhr) { message(KV.errorMessage(xhr, 'Could not load translation keys.'), true); });
  }

  function scanPages() {
    const frontendPathIndex = location.pathname.indexOf('/frontend/');
    const rootPath = frontendPathIndex !== -1
      ? location.pathname.slice(0, frontendPathIndex) + '/frontend/'
      : new URL('../../', location.href).pathname;
    const pages = [rootPath + 'index.php', rootPath + 'login.php', rootPath + 'agent-apply.php', rootPath + 'driver-apply.php', rootPath + 'driver-enrollment.php'];
    document.querySelectorAll('#ops-sidebar a[href*="/modules/"]').forEach(function (link) { pages.push(new URL(link.href).pathname); });
    const found = new Map();
    function addText(module, text) {
      const source = String(text || '').replace(/\s+/g, ' ').trim();
      if (!source || source.length > 5000 || /^\d+$/.test(source)) return;
      const key = source.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, '_').replace(/^_|_$/g, '').slice(0, 175) || 'label';
      const legacy = window.KV_TEXT && window.KV_TEXT[source];
      const translations = legacy ? { sw: source, en: legacy[0], fr: legacy[1] } : { en: source };
      found.set(module + '|' + key, { module: module, key: key, source_text: source, translations: translations });
    }
    function inspect(html, pathname) {
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const pathParts = pathname.split('/');
      let module = 'landing';
      if (pathname.includes('/modules/')) module = pathParts[pathParts.indexOf('modules') + 1] || 'workspace';
      else if (/login\.php$/.test(pathname)) module = 'login';
      else if (/agent-apply\.php$/.test(pathname)) module = 'agent-registration';
      else if (/driver-(?:apply|enrollment)\.php$/.test(pathname)) module = 'driver-registration';
      doc.querySelectorAll('body *').forEach(function (el) {
        if (['SCRIPT', 'STYLE', 'NOSCRIPT', 'SVG', 'PATH'].includes(el.tagName) || el.closest('script,style,svg')) return;
        Array.from(el.childNodes).forEach(function (node) { if (node.nodeType === Node.TEXT_NODE) addText(module, node.nodeValue); });
        ['placeholder', 'aria-label', 'title', 'alt', 'label'].forEach(function (attribute) { if (el.hasAttribute(attribute)) addText(module, el.getAttribute(attribute)); });
        if (el.matches('input[type="button"],input[type="submit"],input[type="reset"]') && el.hasAttribute('value')) addText(module, el.getAttribute('value'));
      });
    }
    return Promise.all(Array.from(new Set(pages)).map(function (path) { return fetch(path).then(function (res) { return res.text().then(function (html) { inspect(html, path); const doc = new DOMParser().parseFromString(html, 'text/html'); doc.querySelectorAll('a[href*="/modules/"]').forEach(function (link) { const next = new URL(link.getAttribute('href'), location.origin + path); if (next.origin === location.origin && next.pathname.includes('/modules/')) pages.push(next.pathname); }); }); }).catch(function () {}); })).then(function () {
      const uniquePages = Array.from(new Set(pages));
      return Promise.all(uniquePages.filter(function (path) { return path.includes('/modules/'); }).map(function (path) { return fetch(path).then(function (res) { return res.text(); }).then(function (html) { inspect(html, path); }).catch(function () {}); }));
    }).then(function () { return Array.from(found.values()); });
  }

  $('#addLanguage').on('click', function () { $('#languageFormMessage').text(''); $('#languageDialog')[0].showModal(); });
  $('#cancelLanguage').on('click', function () { $('#languageDialog')[0].close(); });
  $('#languageForm').on('submit', function (event) {
    event.preventDefault(); const data = Object.fromEntries(new FormData(this).entries());
    request({ url: api + '/admin/languages', method: 'POST', contentType: 'application/json', data: JSON.stringify(data) }).done(function () { $('#languageDialog')[0].close(); $('#languageForm')[0].reset(); message('Language added.'); refreshOverview(); }).fail(function (xhr) { $('#languageFormMessage').text(KV.errorMessage(xhr, 'Could not add this language.')); });
  });
  $(document).on('click', '[data-default]', function () { request({ url: api + '/admin/languages/' + this.dataset.default + '/default', method: 'PUT' }).done(function () { message('Default language updated.'); refreshOverview(); }).fail(function (xhr) { message(KV.errorMessage(xhr, 'Could not set the default language.'), true); }); });
  $(document).on('click', '[data-toggle-language]', function () { const button = this; request({ url: api + '/admin/languages/' + button.dataset.toggleLanguage, method: 'PATCH', contentType: 'application/json', data: JSON.stringify({ is_active: button.dataset.enabled !== '1' }) }).done(function () { message('Language status updated.'); refreshOverview(); }).fail(function (xhr) { message(KV.errorMessage(xhr, 'Could not update this language.'), true); }); });
  $('#translationModule').on('change', loadTranslations);
  $('#translationSearch').on('input', function () { clearTimeout(debounce); debounce = setTimeout(loadTranslations, 250); });
  $('#scanModules').on('click', function () {
    const button = this; button.disabled = true; message('Scanning public and workspace screens…');
    scanPages().then(function (entries) {
      const batchSize = 500;
      let totals = { total: 0, created: 0 };
      return entries.reduce(function (chain, entry, index) {
        if (index % batchSize === 0) {
          const batch = entries.slice(index, index + batchSize);
          chain = chain.then(function () {
            message('Saving scanned labels ' + (index + 1) + '�' + Math.min(index + batch.length, entries.length) + ' of ' + entries.length + '�');
            return request({ url: api + '/admin/translations/scan', method: 'POST', contentType: 'application/json', data: JSON.stringify({ items: batch }) }).then(function (res) {
              totals.total += Number((res.data || {}).total || 0);
              totals.created += Number((res.data || {}).created || 0);
            });
          });
        }
        return chain;
      }, Promise.resolve()).then(function () { return totals; });
    }).then(function (res) { message('Scanned ' + res.total + ' labels; added ' + res.created + ' new keys.'); refreshOverview(); }).catch(function (xhr) { message(KV.errorMessage(xhr, 'Could not scan the pages.'), true); }).finally(function () { button.disabled = false; });
  });
  $('#addTranslation').on('click', function () { $('#translationFormMessage').text(''); $('#translationDialog')[0].showModal(); });
  $('#cancelTranslation').on('click', function () { $('#translationDialog')[0].close(); });
  $('#translationForm').on('submit', function (event) {
    event.preventDefault(); const data = Object.fromEntries(new FormData(this).entries());
    request({ url: api + '/admin/translations/scan', method: 'POST', contentType: 'application/json', data: JSON.stringify({ items: [data] }) }).done(function () { $('#translationDialog')[0].close(); $('#translationForm')[0].reset(); refreshOverview(); }).fail(function (xhr) { $('#translationFormMessage').text(KV.errorMessage(xhr, 'Could not add this text key.')); });
  });
  $(document).on('click', '[data-save-row]', function () {
    const row = $(this).closest('tr'); const values = {};
    row.find('[data-locale]').each(function () { values[this.dataset.locale] = this.value; });
    request({ url: api + '/admin/translations/' + row.data('key-id'), method: 'PATCH', contentType: 'application/json', data: JSON.stringify({ translations: values }) }).done(function () { message('Translations saved.'); refreshOverview(); if (KV.refreshTranslations) KV.refreshTranslations(); }).fail(function (xhr) { message(KV.errorMessage(xhr, 'Could not save these translations.'), true); });
  });
  refreshOverview();
});
</script>
