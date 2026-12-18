<?php
$base        = '../../';
$title       = 'Access controls';
$activePage  = 'access-control';
$crumb       = 'Administration';
$initialRole = $_GET['role'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel module-catalog-panel">
  <div class="row">
    <div><h2>Workspace modules</h2><p class="muted">Manage sidebar modules and the actions available in access control.</p></div>
    <button type="button" class="primary" id="addModule">＋ Add module</button>
  </div>
  <div class="tablebox">
    <table class="permission-table">
      <thead><tr><th>Module</th><th>Key</th><th>Menu group</th><th>Permissions</th><th>Status</th><th></th></tr></thead>
      <tbody id="moduleCatalog"><tr><td colspan="6" class="muted">Loading modules…</td></tr></tbody>
    </table>
  </div>
</section>

<div class="access-grid">
  <section class="panel">
    <div class="role-list" id="roleList">
      <p class="muted">Loading roles...</p>
    </div>
  </section>

  <section class="panel">
    <h3 id="roleTitle">Loading...</h3>
    <p class="muted" id="roleScope"></p>

    <form id="permissionsForm" data-role="">
      <div class="tablebox">
        <table class="permission-table">
          <thead>
            <tr>
              <th>Module</th>
              <th>Menu</th>
              <th>View</th>
              <th>Create and edit</th>
              <th>Approve</th>
              <th>Export</th>
            </tr>
          </thead>
          <tbody id="permissionsBody">
            <tr><td colspan="6" class="muted">Loading permissions...</td></tr>
          </tbody>
        </table>
      </div>

      <div class="row permission-save" id="saveWrap" hidden>
        <button type="submit" class="primary" id="saveBtn">Save permissions</button>
      </div>
      <p id="formMessage" role="alert"></p>
    </form>
  </section>
</div>

<dialog id="moduleDialog" class="module-dialog">
  <form id="moduleForm">
    <h2>Add workspace module</h2>
    <label>Module label<input name="label" required maxlength="150" placeholder="e.g. Customer records"></label>
    <label>Module key<input name="key" required maxlength="60" pattern="[a-z][a-z0-9-]*" placeholder="e.g. customers"></label>
    <label>Menu group<input name="menu" required maxlength="100" placeholder="e.g. Commercial"></label>
    <label>Page path<input name="href" required maxlength="255" pattern="modules/[a-z0-9-]+/[a-z0-9-]+\.php" placeholder="modules/customers/list.php"></label>
    <label>Icon<input name="icon" maxlength="20" value="•" placeholder="◎"></label>
    <label>Required permission code (optional)<input name="required_permission" maxlength="100" placeholder="manage_organisations"></label>
    <fieldset class="module-actions"><legend>Available role permissions</legend>
      <label><input type="checkbox" name="supports_write" checked> Create and edit</label>
      <label><input type="checkbox" name="supports_approve" checked> Approve</label>
      <label><input type="checkbox" name="supports_export" checked> Export</label>
    </fieldset>
    <div class="row"><button type="button" class="secondary" id="cancelModule">Cancel</button><button type="submit" class="primary" id="saveModule">Save module</button></div>
    <p id="moduleFormMessage" role="alert"></p>
  </form>
</dialog>

<?php include '../../includes/workspace-end.php'; ?>
<style>
.module-catalog-panel{margin-bottom:18px}.module-catalog-panel>.row{justify-content:space-between;align-items:center;margin-bottom:14px}.module-catalog-panel h2{margin:0 0 4px}.module-catalog-panel .muted{margin:0}.module-dialog{border:1px solid #dce5ef;border-radius:16px;padding:24px;width:min(520px,calc(100% - 32px));box-shadow:0 24px 70px #172a4430}.module-dialog::backdrop{background:#0d203c80}.module-dialog form{display:grid;gap:12px}.module-dialog label{display:grid;gap:5px}.module-dialog .row{justify-content:flex-end}.module-actions{display:flex;gap:16px;flex-wrap:wrap;border:1px solid #dce5ef;border-radius:10px;padding:12px}.module-actions label{display:flex;align-items:center;gap:6px}.module-actions input{width:auto}.module-status{white-space:nowrap}
</style>
<script>
$(function () {
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const form = document.getElementById('permissionsForm');
  const $msg = $('#formMessage');
  const initialRole = <?= json_encode($initialRole) ?>;
  const moduleDialog = document.getElementById('moduleDialog');
  const moduleForm = document.getElementById('moduleForm');

  const moduleIcons = {
    agents: '◎', vehicles: '◈', quotes: '▤', sales: '▣', invoices: '◩',
    drivers: '♙', agreements: '▧', handovers: '⇄', clearance: '✓', contracts: '▤',
    installments: '◷', payments: '▰', reconciliation: '≋', arrears: '⚑',
    support: '◌', users: '♙', audit: '≡'
  };

  let modules = [];
  let roles = [];
  let activeSlug = initialRole;

  function renderRoles() {
    if (!roles.length) {
      $('#roleList').html('<p class="muted">No roles found.</p>');
      return;
    }
    const html = roles.map(function (r) {
      const cls = r.slug === activeSlug ? 'chosen' : '';
      return '<button type="button" class="' + cls + '" data-role-slug="' + esc(r.slug) + '">' + esc(r.name) + '</button>';
    }).join('');
    $('#roleList').html(html);
  }

  function renderMatrix() {
    const role = roles.find(function (r) { return r.slug === activeSlug; }) || roles[0];
    if (!role) return;
    activeSlug = role.slug;
    form.dataset.role = role.slug;
    $msg.attr('class', '').text('');

    $('#roleTitle').text(role.name);
    $('#roleScope').text(role.description || 'Organisation records in authorised modules');
    $('#saveWrap').prop('hidden', !role.is_editable);

    const perms = role.permissions || {};
    const html = modules.map(function (mod) {
      const k = mod.key;
      const p = perms[k] || {};
      const isLocked = !role.is_editable;
      const supportsWrite = mod.supports_write !== false;
      const supportsApprove = mod.supports_approve !== false;
      const supportsExport = mod.supports_export !== false;
      const icon = moduleIcons[k] || '•';
      return '<tr data-module="' + esc(k) + '">'
        + '<td><span class="table-icon">' + esc(icon) + '</span> ' + esc(mod.label) + '</td>'
        + '<td>' + esc(mod.menu) + '</td>'
        + '<td><input type="checkbox" name="' + esc(k) + '.read" aria-label="' + esc(mod.label) + ' View"' + (p.read ? ' checked' : '') + (isLocked ? ' disabled' : '') + '></td>'
        + '<td><input type="checkbox" name="' + esc(k) + '.write" aria-label="' + esc(mod.label) + ' Create and edit"' + (p.write ? ' checked' : '') + ((isLocked || !supportsWrite) ? ' disabled' : '') + '></td>'
        + '<td><input type="checkbox" name="' + esc(k) + '.approve" aria-label="' + esc(mod.label) + ' Approve"' + (p.approve ? ' checked' : '') + ((isLocked || !supportsApprove) ? ' disabled' : '') + '></td>'
        + '<td><input type="checkbox" name="' + esc(k) + '.export" aria-label="' + esc(mod.label) + ' Export"' + (p.export ? ' checked' : '') + ((isLocked || !supportsExport) ? ' disabled' : '') + '></td>'
        + '</tr>';
    }).join('');
    $('#permissionsBody').html(html);
  }

  function loadAccessControl() {
    $.ajax({
      url: apiBase + '/admin/access-control',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      modules = res?.data?.modules || [];
      roles = res?.data?.roles || [];
      if (!activeSlug || !roles.some(function (r) { return r.slug === activeSlug; })) {
        activeSlug = (roles.find(function (r) { return r.is_editable; }) || roles[0] || {}).slug || '';
      }
      renderRoles();
      renderMatrix();
    }).fail(function (xhr) {
      $('#roleTitle').text('Access restricted');
      $('#roleList').html('<p class="muted">Unavailable</p>');
      $('#permissionsBody').html('<tr><td colspan="6" class="muted">' + esc(KV.errorMessage(xhr, 'Could not load access controls.')) + '</td></tr>');
    });
  }

  function loadModuleCatalog() {
    $.ajax({ url: apiBase + '/admin/modules', method: 'GET', dataType: 'json', headers: authHeaders }).done(function (res) {
      const catalog = res?.data?.modules || [];
      $('#moduleCatalog').html(catalog.map(function (module) {
        const actions = ['View'];
        if (module.supports_write) actions.push('Create and edit');
        if (module.supports_approve) actions.push('Approve');
        if (module.supports_export) actions.push('Export');
        return '<tr><td>' + esc(module.icon || '•') + ' ' + esc(module.label) + '</td><td>' + esc(module.key) + '</td><td>' + esc(module.menu) + '</td><td>' + esc(actions.join(', ')) + '</td><td class="module-status">' + (module.is_active ? 'Active' : 'Disabled') + '</td><td><button type="button" class="secondary" data-toggle-module="' + module.id + '" data-active="' + (module.is_active ? '1' : '0') + '">' + (module.is_active ? 'Disable' : 'Enable') + '</button></td></tr>';
      }).join('') || '<tr><td colspan="6" class="muted">No modules configured.</td></tr>');
    }).fail(function (xhr) {
      $('#moduleCatalog').html('<tr><td colspan="6" class="muted">' + esc(KV.errorMessage(xhr, 'Could not load workspace modules.')) + '</td></tr>');
    });
  }

  $(document).on('click', '[data-role-slug]', function () {
    activeSlug = this.dataset.roleSlug;
    const url = new URL(location.href);
    url.searchParams.set('role', activeSlug);
    history.replaceState(null, '', url.toString());
    renderRoles();
    renderMatrix();
  });

  $(form).on('change', 'input[type="checkbox"]', function () {
    const $row = $(this).closest('tr');
    const mod = $row.data('module');
    const name = this.name;

    if (name.endsWith('.read') && !this.checked) {
      $row.find('input[name="' + mod + '.write"], input[name="' + mod + '.approve"], input[name="' + mod + '.export"]').prop('checked', false);
    }
    if (name.endsWith('.write')) {
      if (this.checked) {
        $row.find('input[name="' + mod + '.read"]').prop('checked', true);
      } else {
        $row.find('input[name="' + mod + '.approve"]').prop('checked', false);
      }
    }
    if (name.endsWith('.approve') && this.checked) {
      $row.find('input[name="' + mod + '.read"]').prop('checked', true);
    }
    if (name.endsWith('.export') && this.checked) {
      $row.find('input[name="' + mod + '.read"]').prop('checked', true);
    }
  });

  $(form).on('submit', function (e) {
    e.preventDefault();
    const roleSlug = form.dataset.role;
    if (!roleSlug) return;

    const permissions = {};
    $('#permissionsBody tr').each(function () {
      const k = $(this).data('module');
      const $row = $(this);
      const rd = $row.find('input[name="' + k + '.read"]').is(':checked');
      const module = modules.find(function (entry) { return entry.key === k; }) || {};
      const wr = module.supports_write !== false && rd && $row.find('input[name="' + k + '.write"]').is(':checked');
      const ap = module.supports_approve !== false && rd && $row.find('input[name="' + k + '.approve"]').is(':checked');
      const ex = module.supports_export !== false && rd && $row.find('input[name="' + k + '.export"]').is(':checked');
      permissions[k] = { read: rd, write: wr, approve: ap, export: ex };
    });

    const $btn = $('#saveBtn').prop('disabled', true);
    $msg.attr('class', '').text('');

    $.ajax({
      url: apiBase + '/admin/access-control/roles/' + encodeURIComponent(roleSlug) + '/permissions',
      method: 'PATCH',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ permissions: permissions })
    }).done(function (res) {
      if (res && res.data) {
        const idx = roles.findIndex(function (r) { return r.slug === res.data.slug; });
        if (idx !== -1) roles[idx] = res.data;
        renderMatrix();
      }
      const text = res?.message || 'Permissions saved.';
      $msg.attr('class', 'notice success').text(text);
      KV.notify(text, 'success');
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not save permissions.'));
    }).always(function () {
      $btn.prop('disabled', false);
    });
  });

  $('#addModule').on('click', function () { $('#moduleFormMessage').text(''); moduleDialog.showModal(); });
  $('#cancelModule').on('click', function () { moduleDialog.close(); });
  $('#moduleForm').on('submit', function (event) {
    event.preventDefault();
    const payload = Object.fromEntries(new FormData(moduleForm).entries());
    ['supports_write', 'supports_approve', 'supports_export'].forEach(function (key) { payload[key] = moduleForm.elements[key].checked; });
    $.ajax({ url: apiBase + '/admin/modules', method: 'POST', contentType: 'application/json', dataType: 'json', headers: authHeaders, data: JSON.stringify(payload) }).done(function () {
      moduleDialog.close(); moduleForm.reset(); loadModuleCatalog(); loadAccessControl();
      KV.notify('Module added. Its permissions are now available in the role matrix.', 'success');
    }).fail(function (xhr) { $('#moduleFormMessage').text(KV.errorMessage(xhr, 'Could not add this module.')); });
  });
  $(document).on('click', '[data-toggle-module]', function () {
    const button = this;
    $.ajax({ url: apiBase + '/admin/modules/' + button.dataset.toggleModule, method: 'PATCH', contentType: 'application/json', dataType: 'json', headers: authHeaders, data: JSON.stringify({ is_active: button.dataset.active !== '1' }) }).done(function () { loadModuleCatalog(); loadAccessControl(); }).fail(function (xhr) { KV.notify(KV.errorMessage(xhr, 'Could not update this module.'), 'warning'); });
  });

  loadModuleCatalog();
  loadAccessControl();
});
</script>
</body>
</html>
