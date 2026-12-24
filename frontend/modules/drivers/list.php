<?php
$base        = '../../';
$title       = 'Drivers and verification';
$activePage  = 'drivers';
$crumb       = 'Leasing';
$isListing   = true;
$bannerImage = $base . 'assets/images/person2.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="drivers-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="driverFilterForm" onsubmit="return false;">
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
            <option value="approved" <?= $initialStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= $initialStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Risk
          <select id="filterRisk">
            <option value="">All risk levels</option>
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>
          </select>
        </label>
        <label>From date
          <input type="date" id="filterFrom" placeholder="DD-MMM-YYYY">
        </label>
        <label>To date
          <input type="date" id="filterTo" placeholder="DD-MMM-YYYY">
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
    <table id="driversTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Sponsor Agent</th>
          <th>Region</th>
          <th>Contact</th>
          <th>Licence / ID</th>
          <th>Verification</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="driversBody">
        <tr><td colspan="10" class="muted">Loading records...</td></tr>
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

  function badgeClassFor(status) {
    if (status === 'review' || status === 'draft') return 'warn';
    if (status === 'rejected' || status === 'suspended') return 'fail';
    return '';
  }

  function statusLabelFor(status) {
    if (status === 'review') return 'In review';
    return status ? status.charAt(0).toUpperCase() + status.slice(1) : '—';
  }

  function loadRegions() {
    $.ajax({
      url: apiBase + '/workspace/options',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: { only: 'regions' }
    }).done(function (res) {
      KV.fillSelect('#filterRegion', (res && res.data && res.data.regions) || [], {
        placeholder: 'All regions',
        value: function (r) { return r.name; },
        label: function (r) { return r.name; }
      });
    });
  }

  function renderRows(rows, meta) {
    if (!rows.length) {
      $('#driversBody').html('<tr><td colspan="10" class="muted">No records found.</td></tr>');
      $('#drivers-count').text('0');
      KV.renderPagination('#pagination', meta || { total: 0 });
      return;
    }

    const html = rows.map(function (d) {
      const recType = d.record_type || 'driver';
      const code = d.code || ((recType === 'application' ? 'DRA-' : 'DRV-') + String(d.id).padStart(6, '0'));
      const dateStr = d.date ? KV.formatDate(d.date) : '—';
      const ver = d.verification ? (d.verification.charAt(0).toUpperCase() + d.verification.slice(1)) : '—';
      const viewUrl = 'view.php?id=' + encodeURIComponent(d.id) + '&recordType=' + encodeURIComponent(recType);
      const editUrl = 'new.php?id=' + encodeURIComponent(d.id) + '&recordType=' + encodeURIComponent(recType);

      return '<tr>'
        + '<td class="ref-cell">' + esc(code) + '</td>'
        + '<td><strong class="record-name">' + esc(d.name || '—') + '</strong></td>'
        + '<td>' + esc(d.agency || '—') + '</td>'
        + '<td>' + esc(d.region || '—') + '</td>'
        + '<td class="ref-cell">' + esc(d.contact || '—') + '</td>'
        + '<td class="ref-cell">' + esc(d.license_number || '—') + '</td>'
        + '<td>' + esc(ver) + '</td>'
        + '<td class="date-cell">' + esc(dateStr) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(d.status) + '">' + esc(statusLabelFor(d.status)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   (recType === 'driver' ? '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>' : '')
        +   '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(d.id) + '" data-type="' + esc(recType) + '">PDF</button>'
        + '</td>'
        + '</tr>';
    }).join('');

    $('#driversBody').html(html);
    $('#drivers-count').text(meta && meta.total != null ? meta.total : rows.length);
    KV.renderPagination('#pagination', meta, function (p) {
      currentPage = p;
      loadDrivers();
    });
  }

  function loadDrivers() {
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

    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region = rg;
    if (rk) params.risk = rk;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $('#driversBody').html('<tr><td colspan="10" class="muted">Loading records...</td></tr>');

    $.ajax({
      url: apiBase + '/workspace/drivers',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      renderRows((res && res.data) || [], res && res.meta ? res.meta : null);
    }).fail(function (xhr) {
      $('#driversBody').html('<tr><td colspan="10" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load drivers.')) + '</td></tr>');
      $('#drivers-count').text('0');
    });
  }

  $('#driverFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadDrivers(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadDrivers._t);
    loadDrivers._t = setTimeout(function () { currentPage = 1; loadDrivers(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterRisk, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadDrivers(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterRisk, #filterFrom, #filterTo').val('').trigger('change.select2');
    if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
    if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
    currentPage = 1;
    loadDrivers();
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    const type = this.dataset.type || 'driver';
    fetch(apiBase + '/workspace/drivers/' + id + '/pdf?record_type=' + encodeURIComponent(type), {
      headers: { Authorization: 'Bearer ' + token }
    })
      .then(function (resp) {
        if (!resp.ok) throw new Error('Could not download PDF');
        return resp.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'driver-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () {
        KV.notify('Could not generate PDF.', 'warning');
      });
  });

  loadRegions();
  loadDrivers();
});
</script>
</body>
</html>
