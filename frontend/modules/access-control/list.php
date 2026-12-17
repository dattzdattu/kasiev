<?php
$base        = '../../';
$title       = 'Access controls';
$activePage  = 'access-control';
$crumb       = 'Administration';
$initialRole = $_GET['role'] ?? '';

include '../../includes/workspace-start.php';
?>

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

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const form = document.getElementById('permissionsForm');
  const $msg = $('#formMessage');
  const initialRole = <?= json_encode($initialRole) ?>;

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
      const isAudit = k === 'audit';
      const icon = moduleIcons[k] || '•';
      return '<tr data-module="' + esc(k) + '">'
        + '<td><span class="table-icon">' + esc(icon) + '</span> ' + esc(mod.label) + '</td>'
        + '<td>' + esc(mod.menu) + '</td>'
        + '<td><input type="checkbox" name="' + esc(k) + '.read" aria-label="' + esc(mod.label) + ' View"' + (p.read ? ' checked' : '') + (isLocked ? ' disabled' : '') + '></td>'
        + '<td><input type="checkbox" name="' + esc(k) + '.write" aria-label="' + esc(mod.label) + ' Create and edit"' + (p.write ? ' checked' : '') + ((isLocked || isAudit) ? ' disabled' : '') + '></td>'
        + '<td><input type="checkbox" name="' + esc(k) + '.approve" aria-label="' + esc(mod.label) + ' Approve"' + (p.approve ? ' checked' : '') + ((isLocked || isAudit) ? ' disabled' : '') + '></td>'
        + '<td><input type="checkbox" name="' + esc(k) + '.export" aria-label="' + esc(mod.label) + ' Export"' + (p.export ? ' checked' : '') + (isLocked ? ' disabled' : '') + '></td>'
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
      const wr = k !== 'audit' && rd && $row.find('input[name="' + k + '.write"]').is(':checked');
      const ap = k !== 'audit' && rd && $row.find('input[name="' + k + '.approve"]').is(':checked');
      const ex = rd && $row.find('input[name="' + k + '.export"]').is(':checked');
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

  loadAccessControl();
});
</script>
</body>
</html>
