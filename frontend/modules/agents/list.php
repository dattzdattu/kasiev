<?php
$base        = '../../';
$title       = 'Agent applications';
$activePage  = 'agents';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/person1.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="agents-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="agentFilterForm" onsubmit="return false;">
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
            <option value="review" <?= $initialStatus === 'review' ? 'selected' : '' ?>>In review</option>
            <option value="active" <?= $initialStatus === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="suspended" <?= $initialStatus === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            <option value="rejected" <?= $initialStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Category
          <select id="filterRisk">
            <option value="">All types</option>
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>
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
    <table id="agentsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Region</th>
          <th>Contact</th>
          <th>Email</th>
          <th>Licence / ID</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="agentsBody">
        <tr><td colspan="9" class="muted">Loading records...</td></tr>
      </tbody>
    </table>
  </div>
  <div class="table-pagination" id="pagination"></div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  let currentPage = 1;
  let cachedRows = [];

  function badgeClassFor(status) {
    if (status === 'review' || status === 'draft') return 'warn';
    if (status === 'suspended' || status === 'rejected' || status === 'inactive') return 'fail';
    return '';
  }

  function statusLabelFor(status) {
    if (status === 'review') return 'In review';
    return status ? status.charAt(0).toUpperCase() + status.slice(1) : '—';
  }

  function normalizeAgency(a) {
    return {
      id: a.id,
      recordType: 'agency',
      code: 'AGT-' + String(a.id).padStart(3, '0'),
      name: a.name || '—',
      region: a.region ? a.region.name : '—',
      contact: a.phone || '—',
      email: a.email || '—',
      license: a.license_number || '—',
      date: a.onboarding_date || (a.created_at ? a.created_at.slice(0, 10) : ''),
      status: a.status || 'active'
    };
  }

  function normalizeApplication(app) {
    const d = app.details || {};
    return {
      id: app.id,
      agency_id: app.agency_id,
      recordType: 'application',
      code: 'APP-' + String(app.id).padStart(3, '0'),
      name: d.name || '—',
      region: d.region || '—',
      contact: d.contact || '—',
      email: d.email || '—',
      license: d.license || '—',
      date: app.submitted_at ? app.submitted_at.slice(0, 10) : (app.created_at ? app.created_at.slice(0, 10) : ''),
      status: app.status || 'review'
    };
  }

  function renderRows(rows) {
    cachedRows = rows || [];
    const paged = KV.paginateArray(cachedRows, currentPage, 10);
    currentPage = paged.meta.current_page;
    const pageRows = paged.items;

    if (!pageRows.length) {
      $('#agentsBody').html('<tr><td colspan="9" class="muted">No records found.</td></tr>');
      $('#agents-count').text('0');
      KV.renderPagination('#pagination', paged.meta);
      return;
    }

    const html = pageRows.map(function (row) {
      const viewUrl = 'view.php?id=' + encodeURIComponent(row.id) + '&recordType=' + encodeURIComponent(row.recordType);
      const editUrl = 'new.php?id=' + encodeURIComponent(row.id) + '&recordType=' + encodeURIComponent(row.recordType);
      const dateStr = row.date ? KV.formatDate(row.date) : '—';

      return '<tr>'
        + '<td class="ref-cell">' + esc(row.code) + '</td>'
        + '<td><strong class="record-name">' + esc(row.name) + '</strong></td>'
        + '<td>' + esc(row.region) + '</td>'
        + '<td class="ref-cell">' + esc(row.contact) + '</td>'
        + '<td>' + esc(row.email) + '</td>'
        + '<td class="ref-cell">' + esc(row.license) + '</td>'
        + '<td class="date-cell">' + esc(dateStr) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(row.status) + '">' + esc(statusLabelFor(row.status)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   (row.recordType === 'agency' ? '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>' : '')
        +   '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(row.id) + '" data-type="' + esc(row.recordType) + '">PDF</button>'
        +   '<a class="row-open" href="' + viewUrl + '&tab=audit" title="More">⋯</a>'
        + '</td>'
        + '</tr>';
    }).join('');

    $('#agentsBody').html(html);
    $('#agents-count').text(cachedRows.length);
    KV.renderPagination('#pagination', paged.meta, function (p) {
      currentPage = p;
      renderRows(cachedRows);
    });
  }

  function loadRegions() {
    $.ajax({
      url: apiBase + '/regions',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const list = (res && res.data) || [];
      const opts = ['<option value="">All regions</option>'].concat(list.map(function (r) {
        return '<option value="' + esc(r.id) + '">' + esc(r.name) + '</option>';
      }));
      $('#filterRegion').html(opts.join('')).trigger('change.select2');
    });
  }

  function loadAgents() {
    const q = $('#filterSearch').val().trim();
    const st = $('#filterStatus').val();
    const rg = $('#filterRegion').val();
    const rk = $('#filterRisk').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    const activeCount = [st, rg, rk, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    const params = { per_page: 50 };
    if (q) params.search = q;
    if (rg) params.region_id = rg;
    if (rk) params.risk_level = rk;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    const wantAgencies = !st || ['active', 'inactive', 'suspended', 'approved'].includes(st);
    const wantApps = !st || ['draft', 'review', 'rejected'].includes(st);

    const reqAgencies = wantAgencies
      ? $.ajax({
          url: apiBase + '/agencies',
          method: 'GET',
          dataType: 'json',
          headers: authHeaders,
          data: $.extend({}, params, st ? { status: st } : {})
        })
      : $.Deferred().resolve({ data: [] }).promise();

    const reqApps = wantApps
      ? $.ajax({
          url: apiBase + '/agent-applications',
          method: 'GET',
          dataType: 'json',
          headers: authHeaders,
          data: $.extend({}, params, st ? { status: st } : {})
        })
      : $.Deferred().resolve({ data: [] }).promise();

    $('#agentsBody').html('<tr><td colspan="9" class="muted">Loading records...</td></tr>');

    $.when(reqAgencies, reqApps).done(function (agRes, appRes) {
      const agData = (agRes && agRes[0] ? agRes[0].data : agRes?.data) || [];
      const appData = (appRes && appRes[0] ? appRes[0].data : appRes?.data) || [];

      const agencies = agData.map(normalizeAgency);
      const agencyIds = new Set(agencies.map(function (a) { return a.id; }));
      const apps = appData
        .map(normalizeApplication)
        .filter(function (app) { return !(app.status === 'approved' && app.agency_id && agencyIds.has(app.agency_id)); });

      renderRows(apps.concat(agencies));
    }).fail(function (xhr) {
      $('#agentsBody').html('<tr><td colspan="9" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load agents.')) + '</td></tr>');
    });
  }

  $('#agentFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadAgents(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadAgents._t);
    loadAgents._t = setTimeout(function () { currentPage = 1; loadAgents(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterRisk, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadAgents(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterRisk, #filterFrom, #filterTo').val('').trigger('change.select2');
    if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
    if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
    currentPage = 1;
    loadAgents();
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    const type = this.dataset.type;
    const path = type === 'application' ? '/agent-applications/' + id + '/pdf' : '/agencies/' + id + '/pdf';

    fetch(KV.apiBase + path, { headers: { Authorization: 'Bearer ' + KV.getToken() } })
      .then(function (resp) {
        if (!resp.ok) throw new Error('Could not download PDF');
        return resp.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'agent-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () {
        KV.notify('Could not generate PDF.', 'warning');
      });
  });

  loadRegions();
  loadAgents();
});
</script>
</body>
</html>
