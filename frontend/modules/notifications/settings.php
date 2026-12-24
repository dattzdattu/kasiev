<?php
$base = '../../';
$title = 'Notification templates';
$activePage = 'notification-settings';
$crumb = 'Administration';
$isListing = true;
$bannerImage = $base . 'assets/images/person3.webp';
$actionsHtml = '<button type="button" class="light-action" id="btnResetDefaults">↺ Reset defaults</button>'
    . '<button type="button" class="primary-action" id="btnSaveMatrix">Save changes</button>';

include '../../includes/workspace-start.php';
?>
<style>
  .notif-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 12px;
    margin-bottom: 14px;
  }
  .notif-stat-card {
    background: #fff;
    border: 1px solid #dce5ee;
    border-radius: 10px;
    padding: 12px 16px;
    display: flex;
    flex-direction: column;
    gap: 4px;
  }
  .notif-stat-card span {
    font-size: .78rem;
    color: #5b6d82;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .04em;
  }
  .notif-stat-card strong {
    font-size: 1.35rem;
    color: #172942;
  }
  .notif-toggle {
    width: 18px;
    height: 18px;
    accent-color: #244e77;
    cursor: pointer;
  }
  .notif-event-sub {
    display: block;
    font-size: .76rem;
    color: #6b7d92;
    margin-top: 2px;
  }
  .notif-scope-select {
    min-width: 220px;
    height: 32px;
    font-size: .82rem;
    padding: 2px 8px;
    border: 1px solid #cfd9e4;
    border-radius: 6px;
    background: #fff;
    color: #172942;
  }
  .tpl-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 29, 48, .48);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1200;
    padding: 16px;
  }
  .tpl-modal-backdrop.open {
    display: flex;
  }
  .tpl-modal {
    background: #fff;
    border-radius: 12px;
    border: 1px solid #dce5ee;
    width: 100%;
    max-width: 720px;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(15, 29, 48, .25);
  }
  .tpl-modal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 20px;
    border-bottom: 1px solid #e6edf4;
    background: #f8fafc;
    flex-shrink: 0;
  }
  .tpl-modal-head h2 {
    margin: 0;
    font-size: 1.05rem;
    color: #172942;
  }
  .tpl-modal-body {
    padding: 18px 20px;
    display: grid;
    gap: 12px;
    overflow-y: auto;
    flex: 1;
  }
  .tpl-modal-body label {
    display: block;
    font-size: .82rem;
    font-weight: 600;
    color: #24364d;
  }
  .tpl-modal-body input,
  .tpl-modal-body textarea {
    width: 100%;
    margin-top: 4px;
    padding: 8px 10px;
    border: 1px solid #cfd9e4;
    border-radius: 6px;
    font: inherit;
    font-size: .86rem;
    box-sizing: border-box;
  }
  .tpl-modal-body textarea {
    min-height: 76px;
    resize: vertical;
  }
  .tpl-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 4px;
  }
  .tpl-chip {
    background: #eef4fa;
    color: #244e77;
    border: 1px solid #cfe0f0;
    border-radius: 999px;
    padding: 2px 9px;
    font-size: .75rem;
    cursor: pointer;
  }
  .tpl-modal-foot {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 12px 20px;
    border-top: 1px solid #e6edf4;
    background: #f8fafc;
  }
</style>

<div class="notif-stats">
  <div class="notif-stat-card">
    <span>Total events</span>
    <strong id="statTotal">—</strong>
  </div>
  <div class="notif-stat-card">
    <span>In-App enabled</span>
    <strong id="statInapp">—</strong>
  </div>
  <div class="notif-stat-card">
    <span>Email enabled</span>
    <strong id="statEmail">—</strong>
  </div>
  <div class="notif-stat-card">
    <span>SMS enabled</span>
    <strong id="statSms">—</strong>
  </div>
</div>

<section class="panel listing-panel">
  <form class="filterform compact-filter" onsubmit="return false;">
    <div class="filter-search">
      <label>Search event or recipient
        <input type="search" id="filterSearch" placeholder="Search event, key, or recipient...">
      </label>
      <label style="min-width:170px;">Category
        <select id="filterCategory">
          <option value="">All categories</option>
          <option value="onboarding">Onboarding</option>
          <option value="commercial">Commercial</option>
          <option value="leasing">Leasing</option>
          <option value="finance">Finance</option>
          <option value="support">Support</option>
        </select>
      </label>
    </div>
  </form>

  <div class="tablebox aligned-table">
    <table>
      <thead>
        <tr>
          <th>Event</th>
          <th>Category</th>
          <th style="text-align:center;">In-App</th>
          <th style="text-align:center;">Email</th>
          <th style="text-align:center;">SMS</th>
          <th>Notify (Recipient Scope) <span class="req-star required-asterisk" aria-hidden="true">*</span></th>
          <th>Template</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="matrixBody">
        <tr>
          <td colspan="8" class="muted">Loading notification settings...</td>
        </tr>
      </tbody>
    </table>
  </div>
</section>

<div class="tpl-modal-backdrop" id="tplModalBackdrop" aria-hidden="true">
  <div class="tpl-modal" role="dialog" aria-modal="true" aria-labelledby="tplModalTitle">
    <div class="tpl-modal-head">
      <h2 id="tplModalTitle">Edit notification template</h2>
      <button type="button" class="light-action" id="tplCloseBtn">✕</button>
    </div>
    <div class="tpl-modal-body">
      <div>
        <span class="muted" style="font-size:.8rem;">Available variables (click to insert at cursor):</span>
        <small id="tplInsertedHint" style="margin-left:8px;font-size:.78rem;color:#15803d;font-weight:600;"></small>
        <div class="tpl-chips" id="tplPlaceholders"></div>
        <div style="display:flex;gap:8px;margin-top:8px;align-items:center;">
          <input type="text" id="newVarInput" placeholder="e.g. phone or {phone}" style="margin-top:0;max-width:220px;">
          <button type="button" class="light-action" id="addVarBtn">+ Add variable</button>
        </div>
      </div>
      <label>In-App Title
        <input type="text" id="tplInappTitle" maxlength="200">
      </label>
      <label>In-App Message Body
        <textarea id="tplInappBody"></textarea>
      </label>
      <label>Email Subject
        <input type="text" id="tplEmailSubject" maxlength="200">
      </label>
      <label>Email Body
        <textarea id="tplEmailBody" style="min-height:110px;"></textarea>
      </label>
      <label>SMS Body (optional)
        <textarea id="tplSmsBody" style="min-height:54px;"></textarea>
      </label>
      <label>Additional custom emails (comma-separated, optional)
        <input type="text" id="tplCustomEmails" placeholder="ops@example.com, finance@example.com">
      </label>
    </div>
    <div class="tpl-modal-foot">
      <button type="button" class="light-action" id="tplCancelBtn">Cancel</button>
      <button type="button" class="primary-action" id="tplApplyBtn">Apply template</button>
    </div>
  </div>
</div>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + KV.getToken() };
  const esc = KV.escapeHtml;

  let settings = [];
  let scopeOptions = [];
  let editingId = null;

  function updateSummary() {
    $('#statTotal').text(settings.length);
    $('#statInapp').text(settings.filter(function (s) { return s.is_inapp_enabled; }).length);
    $('#statEmail').text(settings.filter(function (s) { return s.is_email_enabled; }).length);
    $('#statSms').text(settings.filter(function (s) { return s.is_sms_enabled; }).length);
  }

  function scopeSelectHtml(row) {
    let html = '<select class="notif-scope-select" data-field="recipient_scope" data-id="' + row.id + '" required>';
    scopeOptions.forEach(function (opt) {
      const sel = opt.value === row.recipient_scope ? ' selected' : '';
      html += '<option value="' + esc(opt.value) + '"' + sel + '>' + esc(opt.label) + '</option>';
    });
    html += '</select>';
    return html;
  }

  function renderTable() {
    const q = ($('#filterSearch').val() || '').trim().toLowerCase();
    const cat = ($('#filterCategory').val() || '').trim().toLowerCase();

    const filtered = settings.filter(function (row) {
      if (cat && String(row.category || '').toLowerCase() !== cat) return false;
      if (q) {
        const hay = [row.event_name, row.event_key, row.notify_label, row.category].join(' ').toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    if (!filtered.length) {
      $('#matrixBody').html('<tr><td colspan="8" class="muted">No matching events found.</td></tr>');
      return;
    }

    const html = filtered.map(function (row) {
      return '<tr>'
        + '<td><strong class="record-name">' + esc(row.event_name) + '</strong>'
        + '<span class="notif-event-sub">' + esc(row.event_key) + (row.notify_label ? ' · ' + esc(row.notify_label) : '') + '</span></td>'
        + '<td><span class="badge">' + esc(KV.cleanLabel(row.category)) + '</span></td>'
        + '<td style="text-align:center;"><input type="checkbox" class="notif-toggle" data-field="is_inapp_enabled" data-id="' + row.id + '"' + (row.is_inapp_enabled ? ' checked' : '') + '></td>'
        + '<td style="text-align:center;"><input type="checkbox" class="notif-toggle" data-field="is_email_enabled" data-id="' + row.id + '"' + (row.is_email_enabled ? ' checked' : '') + '></td>'
        + '<td style="text-align:center;"><input type="checkbox" class="notif-toggle" data-field="is_sms_enabled" data-id="' + row.id + '"' + (row.is_sms_enabled ? ' checked' : '') + '></td>'
        + '<td>' + scopeSelectHtml(row) + '</td>'
        + '<td><button type="button" class="light-action" data-act="edit-tpl" data-id="' + row.id + '">Edit template</button></td>'
        + '<td class="actions"><button type="button" class="row-open" data-act="test-row" data-id="' + row.id + '">Test</button></td>'
        + '</tr>';
    }).join('');

    $('#matrixBody').html(html);
  }

  function loadSettings() {
    $.ajax({
      url: apiBase + '/admin/notification-settings',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const data = (res && res.data) || {};
      settings = Array.isArray(data.settings) ? data.settings : [];
      scopeOptions = Array.isArray(data.recipient_scope_options) ? data.recipient_scope_options : [];
      updateSummary();
      renderTable();
    }).fail(function (xhr) {
      $('#matrixBody').html('<tr><td colspan="8" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load notification settings.')) + '</td></tr>');
    });
  }

  function saveSettings(singleRow) {
    const list = singleRow ? [singleRow] : settings;
    const payload = list.map(function (s) {
      return {
        id: s.id,
        is_inapp_enabled: Boolean(s.is_inapp_enabled),
        is_email_enabled: Boolean(s.is_email_enabled),
        is_sms_enabled: Boolean(s.is_sms_enabled),
        recipient_scope: s.recipient_scope,
        custom_emails: s.custom_emails || null,
        inapp_title_template: s.inapp_title_template || null,
        inapp_body_template: s.inapp_body_template || null,
        email_subject_template: s.email_subject_template || null,
        email_body_template: s.email_body_template || null,
        sms_body_template: s.sms_body_template || null,
        placeholders: Array.isArray(s.placeholders) ? s.placeholders : []
      };
    });

    $.ajax({
      url: apiBase + '/admin/notification-settings',
      method: 'PUT',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ settings: payload })
    }).done(function (res) {
      if (res && Array.isArray(res.data)) {
        settings = res.data;
        updateSummary();
      }
      if (singleRow) {
        if (window.Swal) {
          Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Template updated.',
            showConfirmButton: false,
            timer: 2000,
            heightAuto: false
          });
        }
      } else {
        KV.notify((res && res.message) || 'Notification settings saved.', 'success');
      }
    }).fail(function (xhr) {
      KV.notify(KV.errorMessage(xhr, 'Failed to save notification settings.'), 'warning');
    });
  }

  $(document).on('change', '.notif-toggle', function () {
    const id = Number(this.dataset.id);
    const field = this.dataset.field;
    const row = settings.find(function (s) { return s.id === id; });
    if (row) {
      row[field] = this.checked;
      updateSummary();
    }
  });

  $(document).on('change', '.notif-scope-select', function () {
    const id = Number(this.dataset.id);
    const row = settings.find(function (s) { return s.id === id; });
    if (row) row.recipient_scope = this.value;
  });

  let lastFocusedField = null;
  const globalPlaceholders = ['{date}', '{organisation_name}', '{agency_name}', '{driver_name}', '{user_name}', '{email}', '{decision_note}'];

  $('#tplInappTitle, #tplInappBody, #tplEmailSubject, #tplEmailBody, #tplSmsBody').on('focus', function () {
    lastFocusedField = this;
  });

  function renderModalPlaceholders(row) {
    const eventChips = Array.isArray(row.placeholders) ? row.placeholders : [];
    const mergedChips = eventChips.slice();
    globalPlaceholders.forEach(function (g) {
      if (mergedChips.indexOf(g) === -1) mergedChips.push(g);
    });
    $('#tplPlaceholders').html(mergedChips.map(function (p) {
      return '<button type="button" class="tpl-chip" data-ph="' + esc(p) + '">' + esc(p) + '</button>';
    }).join(''));
  }

  $(document).on('click', '[data-act="edit-tpl"]', function () {
    const id = Number(this.dataset.id);
    const row = settings.find(function (s) { return s.id === id; });
    if (!row) return;
    editingId = id;
    lastFocusedField = document.getElementById('tplEmailBody');
    $('#tplInsertedHint').text('');
    $('#newVarInput').val('');
    $('#tplModalTitle').text('Edit template · ' + row.event_name);
    $('#tplInappTitle').val(row.inapp_title_template || '');
    $('#tplInappBody').val(row.inapp_body_template || '');
    $('#tplEmailSubject').val(row.email_subject_template || '');
    $('#tplEmailBody').val(row.email_body_template || '');
    $('#tplSmsBody').val(row.sms_body_template || '');
    $('#tplCustomEmails').val(row.custom_emails || '');

    renderModalPlaceholders(row);

    $('#tplModalBackdrop').addClass('open').attr('aria-hidden', 'false');
  });

  function addCustomVariable() {
    const row = settings.find(function (s) { return s.id === editingId; });
    if (!row) return;
    let raw = ($('#newVarInput').val() || '').trim().replace(/^\{+|\}+$/g, '');
    raw = raw.replace(/[^a-zA-Z0-9_]/g, '_').replace(/_+/g, '_').replace(/^_|_$/g, '');
    if (!raw) return;
    const token = '{' + raw + '}';
    if (!Array.isArray(row.placeholders)) row.placeholders = [];
    if (row.placeholders.indexOf(token) === -1) {
      row.placeholders.push(token);
    }
    renderModalPlaceholders(row);
    $('#newVarInput').val('');
    $('#tplInsertedHint').text('Added ' + token);
  }

  $('#addVarBtn').on('click', addCustomVariable);
  $('#newVarInput').on('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      addCustomVariable();
    }
  });

  $(document).on('click', '.tpl-chip', function () {
    const ph = this.dataset.ph || '';
    if (!ph) return;
    const target = lastFocusedField || document.getElementById('tplEmailBody');
    if (target) {
      const start = typeof target.selectionStart === 'number' ? target.selectionStart : target.value.length;
      const end = typeof target.selectionEnd === 'number' ? target.selectionEnd : target.value.length;
      const val = target.value;
      target.value = val.slice(0, start) + ph + val.slice(end);
      target.focus();
      target.setSelectionRange(start + ph.length, start + ph.length);
    }
    if (navigator.clipboard) {
      navigator.clipboard.writeText(ph).catch(function () {});
    }
    $('#tplInsertedHint').text('Inserted ' + ph);
    clearTimeout($('#tplInsertedHint').data('t'));
    $('#tplInsertedHint').data('t', setTimeout(function () { $('#tplInsertedHint').text(''); }, 1800));
  });

  function closeModal() {
    $('#tplModalBackdrop').removeClass('open').attr('aria-hidden', 'true');
    editingId = null;
  }

  $('#tplCloseBtn, #tplCancelBtn').on('click', closeModal);
  $('#tplApplyBtn').on('click', function () {
    const row = settings.find(function (s) { return s.id === editingId; });
    if (row) {
      row.inapp_title_template = $('#tplInappTitle').val().trim();
      row.inapp_body_template = $('#tplInappBody').val().trim();
      row.email_subject_template = $('#tplEmailSubject').val().trim();
      row.email_body_template = $('#tplEmailBody').val().trim();
      row.sms_body_template = $('#tplSmsBody').val().trim();
      row.custom_emails = $('#tplCustomEmails').val().trim();
    }
    closeModal();
    if (row) saveSettings(row);
  });

  $(document).on('click', '[data-act="test-row"]', function () {
    const id = Number(this.dataset.id);
    $.ajax({
      url: apiBase + '/admin/notification-settings/' + id + '/test',
      method: 'POST',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      KV.notify((res && res.message) || 'Test notification sent.', 'success');
      if (typeof KV.refreshNotifications === 'function') KV.refreshNotifications();
    }).fail(function (xhr) {
      KV.notify(KV.errorMessage(xhr, 'Failed to send test notification.'), 'warning');
    });
  });

  $('#btnSaveMatrix').on('click', function () { saveSettings(); });
  $('#btnResetDefaults').on('click', function () {
    $.ajax({
      url: apiBase + '/admin/notification-settings/reset',
      method: 'POST',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && Array.isArray(res.data)) {
        settings = res.data;
        updateSummary();
        renderTable();
      }
      KV.notify((res && res.message) || 'Defaults restored.', 'success');
    }).fail(function (xhr) {
      KV.notify(KV.errorMessage(xhr, 'Failed to reset defaults.'), 'warning');
    });
  });

  $('#filterSearch').on('input', renderTable);
  $('#filterCategory').on('change', renderTable);

  loadSettings();
});
</script>
</body>
</html>

