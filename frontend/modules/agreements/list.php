<?php
$base        = '../../';
$title       = 'Lease agreements';
$activePage  = 'agreements';
$crumb       = 'Leasing';
$isListing   = true;
$bannerImage = $base . 'assets/images/person1.webp';
$actionsHtml = '<a class="light-action" id="addAgreementBtn" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="agreements-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="agreementFilterForm" onsubmit="return false;">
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
            <option value="pending" <?= $initialStatus === 'pending' ? 'selected' : '' ?>>Pending approval</option>
            <option value="approved" <?= $initialStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="active" <?= $initialStatus === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="complete" <?= $initialStatus === 'complete' ? 'selected' : '' ?>>Completed</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Plan
          <select id="filterPlan">
            <option value="">All plans</option>
            <option value="Lump-sum purchase">Lump-sum purchase</option>
            <option value="12 months">12 months</option>
            <option value="24 months">24 months</option>
            <option value="36 months">36 months</option>
            <option value="Custom">Custom</option>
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
    <table id="agreementsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Driver</th>
          <th>Vehicle</th>
          <th>Plan</th>
          <th class="number-cell">Amount (TZS)</th>
          <th class="number-cell">Instalment</th>
          <th>Start date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="agreementsBody">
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
  const user = KV.getUser() || {};
  const isDriver = (user.roleSlug || '') === 'driver';
  let currentPage = 1;

  if (isDriver) {
    $('#addAgreementBtn').prop('hidden', true);
    $('#agreementFilterForm').prop('hidden', true);
  }

  function badgeClassFor(status) {
    if (status === 'draft' || status === 'pending' || status === 'approved') return 'warn';
    return '';
  }

  function statusLabelFor(status) {
    if (status === 'completed' || status === 'complete') return 'Completed';
    if (status === 'pending') return 'Pending approval';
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
      $('#agreementsBody').html('<tr><td colspan="10" class="muted">No records found.</td></tr>');
      $('#agreements-count').text('0');
      KV.renderPagination('#pagination', meta || { total: 0 });
      return;
    }

    const html = rows.map(function (a) {
      const viewUrl = 'view.php?id=' + encodeURIComponent(a.id);
      const editUrl = 'new.php?id=' + encodeURIComponent(a.id);
      const vehName = a.vehicle ? ((a.vehicle.registration_number || '') + (a.vehicle.model ? ' · ' + a.vehicle.model : '')) : '—';
      const startStr = a.start_date ? KV.formatDate(a.start_date) : '—';

      return '<tr>'
        + '<td class="ref-cell">' + esc(a.code || ('LE-' + String(a.id).padStart(6, '0'))) + '</td>'
        + '<td><strong class="record-name">' + esc(a.name || (isDriver ? (a.lease_number || ('Lease #' + a.id)) : '—')) + '</strong></td>'
        + '<td>' + esc(a.driver ? a.driver.name : (isDriver ? (user.name || '—') : '—')) + '</td>'
        + '<td>' + esc(vehName) + '</td>'
        + '<td>' + esc(a.plan || '—') + '</td>'
        + '<td class="number-cell">TZS ' + esc(Number(a.total_amount || 0).toLocaleString()) + '</td>'
        + '<td class="number-cell">TZS ' + esc(Number(a.daily_installment || 0).toLocaleString()) + '</td>'
        + '<td class="date-cell">' + esc(startStr) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(a.status) + '">' + esc(statusLabelFor(a.status)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   (!isDriver && a.status === 'active' ? '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>' : '')
        +   (!isDriver ? '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(a.id) + '">PDF</button>' : '')
        + '</td>'
        + '</tr>';
    }).join('');

    $('#agreementsBody').html(html);
    $('#agreements-count').text(meta && meta.total != null ? meta.total : rows.length);
    KV.renderPagination('#pagination', meta, function (p) {
      currentPage = p;
      loadAgreements();
    });
  }

  function loadAgreements() {
    const q = $('#filterSearch').val().trim();
    const st = $('#filterStatus').val();
    const rg = $('#filterRegion').val();
    const pl = $('#filterPlan').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    const activeCount = [st, rg, pl, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region = rg;
    if (pl) params.plan = pl;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $('#agreementsBody').html('<tr><td colspan="10" class="muted">Loading records...</td></tr>');

    if (isDriver) {
      $.ajax({
        url: apiBase + '/driver/lease',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        const lease = res && res.data ? [res.data] : [];
        renderRows(lease, { current_page: 1, last_page: 1, per_page: 10, total: lease.length });
      }).fail(function (xhr) {
        $('#agreementsBody').html('<tr><td colspan="10" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load your lease agreement.')) + '</td></tr>');
        $('#agreements-count').text('0');
      });
      return;
    }

    $.ajax({
      url: apiBase + '/workspace/agreements',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      renderRows((res && res.data) || [], res && res.meta ? res.meta : null);
    }).fail(function (xhr) {
      $('#agreementsBody').html('<tr><td colspan="10" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load agreements.')) + '</td></tr>');
      $('#agreements-count').text('0');
    });
  }

  $('#agreementFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadAgreements(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadAgreements._t);
    loadAgreements._t = setTimeout(function () { currentPage = 1; loadAgreements(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterPlan, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadAgreements(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterPlan, #filterFrom, #filterTo').val('').trigger('change.select2');
    if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
    if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
    currentPage = 1;
    loadAgreements();
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/workspace/agreements/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (resp) {
        if (!resp.ok) throw new Error('Could not download PDF');
        return resp.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'agreement-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () {
        KV.notify('Could not generate PDF.', 'warning');
      });
  });

  if (!isDriver) loadRegions();
  loadAgreements();
});
</script>
</body>
</html>
