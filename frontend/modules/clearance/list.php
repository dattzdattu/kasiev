<?php
$base        = '../../';
$title       = 'Clearance and ownership';
$activePage  = 'clearance';
$crumb       = 'Leasing';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike-detail.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="clearance-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="clearanceFilterForm" onsubmit="return false;">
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
            <option value="review" <?= $initialStatus === 'review' ? 'selected' : '' ?>>In review</option>
            <option value="approved" <?= $initialStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="complete" <?= $initialStatus === 'complete' ? 'selected' : '' ?>>Completed</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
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
    <table id="clearanceTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Lease agreement</th>
          <th>Vehicle</th>
          <th>Driver</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Transfer date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="clearanceBody">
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

  function badgeClassFor(status) {
    if (status === 'review') return 'warn';
    return '';
  }

  function statusLabelFor(status) {
    if (status === 'review') return 'In review';
    if (status === 'complete') return 'Completed';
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
      $('#clearanceBody').html('<tr><td colspan="9" class="muted">No records found.</td></tr>');
      $('#clearance-count').text('0');
      KV.renderPagination('#pagination', meta || { total: 0 });
      return;
    }

    const html = rows.map(function (c) {
      const viewUrl = 'view.php?id=' + encodeURIComponent(c.id);
      const editUrl = 'new.php?id=' + encodeURIComponent(c.id);
      const trDate = c.transfer_date ? KV.formatDate(String(c.transfer_date).slice(0, 10)) : '—';

      return '<tr>'
        + '<td class="ref-cell">' + esc(c.code || ('CLR-' + String(c.id).padStart(6, '0'))) + '</td>'
        + '<td><strong class="record-name">' + esc(c.name || '—') + '</strong></td>'
        + '<td class="ref-cell">' + esc(c.lease_code || '—') + '</td>'
        + '<td>' + esc(c.vehicle || '—') + '</td>'
        + '<td>' + esc(c.driver || '—') + '</td>'
        + '<td class="number-cell">TZS ' + esc(Number(c.amount || 0).toLocaleString()) + '</td>'
        + '<td class="date-cell">' + esc(trDate) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(c.status) + '">' + esc(statusLabelFor(c.status)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   (c.status === 'review' ? '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>' : '')
        +   '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(c.id) + '">PDF</button>'
        +   '<a class="row-open" href="' + viewUrl + '&tab=audit" title="More">⋯</a>'
        + '</td>'
        + '</tr>';
    }).join('');

    $('#clearanceBody').html(html);
    $('#clearance-count').text(meta && meta.total != null ? meta.total : rows.length);
    KV.renderPagination('#pagination', meta, function (p) {
      currentPage = p;
      loadClearances();
    });
  }

  function loadClearances() {
    const q = $('#filterSearch').val().trim();
    const st = $('#filterStatus').val();
    const rg = $('#filterRegion').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    const activeCount = [st, rg, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region = rg;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $('#clearanceBody').html('<tr><td colspan="9" class="muted">Loading records...</td></tr>');

    $.ajax({
      url: apiBase + '/workspace/clearance',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      renderRows((res && res.data) || [], res && res.meta ? res.meta : null);
    }).fail(function (xhr) {
      $('#clearanceBody').html('<tr><td colspan="9" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load clearance records.')) + '</td></tr>');
      $('#clearance-count').text('0');
    });
  }

  $('#clearanceFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadClearances(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadClearances._t);
    loadClearances._t = setTimeout(function () { currentPage = 1; loadClearances(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadClearances(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterFrom, #filterTo').val('').trigger('change.select2');
    if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
    if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
    currentPage = 1;
    loadClearances();
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/workspace/clearance/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (resp) {
        if (!resp.ok) throw new Error('Could not download PDF');
        return resp.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'clearance-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () {
        KV.notify('Could not generate PDF.', 'warning');
      });
  });

  loadRegions();
  loadClearances();
});
</script>
</body>
</html>
