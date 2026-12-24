<?php
$base = '../../';
$title = 'Users';
$activePage = 'users';
$crumb = 'Administration';
$isListing = true;
$bannerImage = $base . 'assets/images/person3.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="users-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="userFilterForm" onsubmit="return false;">
    <div class="filter-search">
      <label>Search name, ID or reference
        <input type="search" id="filterSearch" placeholder="Search name, ID or reference">
      </label>
      <button type="submit" class="light-action" id="filterApplySearch">Search</button>
      <button type="button" class="light-action" id="filterClearTop" hidden>Clear filters</button>
    </div>

    <details class="more-filters" <?= $initialStatus ? 'open' : '' ?>>
      <summary id="filterSummary">Filters<?= $initialStatus ? ' · 1' : '' ?></summary>
      <div class="filtergrid">
        <label>Status
          <select id="filterStatus">
            <option value="">All statuses</option>
            <option value="draft" <?= $initialStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
            <option value="active" <?= $initialStatus === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="disabled" <?= $initialStatus === 'disabled' ? 'selected' : '' ?>>Disabled</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Category
          <select id="filterRole">
            <option value="">All types</option>
          </select>
        </label>
        <label>From date
          <input type="date" id="filterFrom">
        </label>
        <label>To date
          <input type="date" id="filterTo">
        </label>
      </div>
      <div class="row">
        <button type="submit" class="light-action" id="filterApply">Apply filters</button>
        <button type="button" class="light-action" id="filterClear">Clear filters</button>
      </div>
    </details>
    <small class="filterError" role="alert" id="filterError"></small>
  </form>

  <div class="tablebox aligned-table">
    <table id="usersTable">
      <thead>
        <tr>
          <th>Employee ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Region</th>
          <th>Contact</th>
          <th>Two-factor</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="usersBody">
        <tr>
          <td colspan="9" class="muted">Loading records...</td>
        </tr>
      </tbody>
    </table>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
  $(function () {
    const token = KV.getToken();
    const apiBase = KV.apiBase;
    const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
    const esc = KV.escapeHtml;
    let roleLabels = {};

    function badgeClassFor(status) {
      if (status === 'draft') return 'warn';
      if (status === 'disabled') return 'fail';
      return '';
    }

    function statusLabelFor(status) {
      return status ? status.charAt(0).toUpperCase() + status.slice(1) : '—';
    }

    // Load filter dropdowns from the API
    function loadFilters() {
      return $.ajax({
        url: apiBase + '/workspace/users/options',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        const d = (res && res.data) || {};
        (d.roles || []).forEach(function (r) { roleLabels[r.slug] = KV.cleanLabel(r.name); });
        KV.fillSelect('#filterRegion', d.regions || [], {
          placeholder: 'All regions',
          value: function (r) { return r.name; },
          label: function (r) { return r.name; }
        });
        KV.fillSelect('#filterRole', d.roles || [], {
          placeholder: 'All types',
          value: function (r) { return r.slug; },
          label: function (r) { return r.name; }
        });
      });
    }

    function renderRows(rows, total) {
      if (!rows.length) {
        $('#usersBody').html('<tr><td colspan="9" class="muted">No records found.</td></tr>');
        $('#users-count').text('0');
        return;
      }

      const html = rows.map(function (u) {
        if (u.record_type === 'invitation') {
          const invitationStatus = u.invitation_status === 'expired' ? 'Invitation expired' : 'Invitation sent';
          const invitationBadge = u.invitation_status === 'expired' ? 'fail' : 'warn';
          const invitationRole = roleLabels[u.role] || KV.cleanLabel(u.role) || '—';

          return '<tr>'
            + '<td class="ref-cell">' + esc(u.code || '—') + '</td>'
            + '<td><strong class="record-name">' + esc(u.name || '—') + '</strong></td>'
            + '<td>' + esc(u.email || '—') + '</td>'
            + '<td>' + esc(invitationRole) + '</td>'
            + '<td>' + esc(u.region || '—') + '</td>'
            + '<td class="ref-cell">' + esc(u.contact || '—') + '</td>'
            + '<td>—</td>'
            + '<td class="row-status"><span class="badge ' + invitationBadge + '">' + invitationStatus + '</span></td>'
            + '<td class="actions"><span class="muted">Awaiting password setup</span></td>'
            + '</tr>';
        }

        // API uses membership_id for open, edit and PDF
        const mid = u.membership_id;
        const viewUrl = 'view.php?id=' + encodeURIComponent(mid);
        const editUrl = 'new.php?id=' + encodeURIComponent(mid);
        const roleText = roleLabels[u.role] || KV.cleanLabel(u.role) || '—';

        return '<tr>'
          + '<td class="ref-cell">' + esc(u.code || '—') + '</td>'
          + '<td><strong class="record-name">' + esc(u.name || '—') + '</strong></td>'
          + '<td>' + esc(u.email || '—') + '</td>'
          + '<td>' + esc(roleText) + '</td>'
          + '<td>' + esc(u.region || '—') + '</td>'
          + '<td class="ref-cell">' + esc(u.contact || '—') + '</td>'
          + '<td>' + esc(u.mfa || '—') + '</td>'
          + '<td class="row-status"><span class="badge ' + badgeClassFor(u.status) + '">' + esc(statusLabelFor(u.status)) + '</span></td>'
          + '<td class="actions">'
          + '<a class="row-open" href="' + viewUrl + '">Open</a>'
          + '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>'
          + '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(mid) + '" title="Download PDF">PDF</button>'
          + '<a class="row-open" href="' + viewUrl + '&tab=audit" title="More">⋯</a>'
          + '</td>'
          + '</tr>';
      }).join('');

      $('#usersBody').html(html);
      $('#users-count').text(total != null ? total : rows.length);
    }

    function loadUsers() {
      const q = $('#filterSearch').val().trim();
      const st = $('#filterStatus').val();
      const rg = $('#filterRegion').val();
      const rl = $('#filterRole').val();
      const from = $('#filterFrom').val();
      const to = $('#filterTo').val();

      if (from && to && from > to) {
        $('#filterError').text('From date must be before To date.');
        return;
      }
      $('#filterError').text('');

      const activeCount = [st, rg, rl, from, to].filter(Boolean).length;
      $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
      $('#filterClearTop').prop('hidden', !q && activeCount === 0);

      const params = { per_page: 50 };
      if (q) params.search = q;
      if (st) params.status = st;
      if (rg) params.region = rg;
      if (rl) params.role = rl;
      if (from) params.date_from = from;
      if (to) params.date_to = to;

      $('#usersBody').html('<tr><td colspan="9" class="muted">Loading records...</td></tr>');

      $.ajax({
        url: apiBase + '/workspace/users',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders,
        data: params
      }).done(function (res) {
        const total = res && res.meta && res.meta.total != null ? res.meta.total : (res && res.total);
        const rows = (res && res.data) || [];
        const invitations = (res && res.pending_invitations) || [];
        renderRows(rows.concat(invitations), total);
      }).fail(function (xhr) {
        $('#usersBody').html('<tr><td colspan="9" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load users.')) + '</td></tr>');
        $('#users-count').text('0');
      });
    }

    $('#userFilterForm').on('submit', function (e) { e.preventDefault(); loadUsers(); });
    $('#filterSearch').on('input', function () {
      clearTimeout(loadUsers._t);
      loadUsers._t = setTimeout(loadUsers, 300);
    });
    $('#filterStatus, #filterRegion, #filterRole, #filterFrom, #filterTo').on('change', loadUsers);
    $('#filterClear, #filterClearTop').on('click', function () {
      $('#filterSearch, #filterStatus, #filterRegion, #filterRole, #filterFrom, #filterTo').val('').trigger('change.select2');
      if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
      if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
      loadUsers();
    });

    $(document).on('click', '[data-act="pdf"]', function () {
      const id = this.dataset.id;
      const recordName = $(this).closest('tr').find('.record-name').text().trim() || 'user';
      const fileName = 'user-profile-' + recordName.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.pdf';
      fetch(apiBase + '/workspace/users/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
        .then(function (resp) {
          if (!resp.ok) throw new Error('Could not download PDF');
          return resp.blob();
        })
        .then(function (blob) {
          const url = URL.createObjectURL(blob);
          const a = document.createElement('a');
          a.href = url;
          a.download = fileName;
          a.click();
          URL.revokeObjectURL(url);
        })
        .catch(function () {
          KV.notify('Could not generate PDF.', 'warning');
        });
    });

    // Load role labels before rows
    loadFilters().always(loadUsers);
  });
</script>
</body>

</html>
