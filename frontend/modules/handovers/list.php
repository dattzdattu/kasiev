<?php
$base        = '../../';
$title       = 'Vehicle handovers';
$activePage  = 'handovers';
$crumb       = 'Leasing';
$isListing   = true;
$bannerImage = $base . 'assets/images/hero.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="handovers-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="handoverFilterForm" onsubmit="return false;">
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
            <option value="ready" <?= $initialStatus === 'ready' ? 'selected' : '' ?>>Ready</option>
            <option value="complete" <?= $initialStatus === 'complete' ? 'selected' : '' ?>>Completed</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Condition
          <select id="filterCondition">
            <option value="">All conditions</option>
            <option value="New">New</option>
            <option value="Good">Good</option>
            <option value="Inspection required">Inspection required</option>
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
    <table id="handoversTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Lease agreement</th>
          <th>Vehicle</th>
          <th>Driver</th>
          <th class="number-cell">Odometer (km)</th>
          <th class="number-cell">Battery (%)</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="handoversBody">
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
    if (status === 'draft' || status === 'ready') return 'warn';
    return '';
  }

  function statusLabelFor(status) {
    if (status === 'complete') return 'Completed';
    return status ? status.charAt(0).toUpperCase() + status.slice(1) : '—';
  }

  function loadRegions() {
    $.ajax({
      url: apiBase + '/workspace/options',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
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
      $('#handoversBody').html('<tr><td colspan="10" class="muted">No records found.</td></tr>');
      $('#handovers-count').text('0');
      KV.renderPagination('#pagination', meta || { total: 0 });
      return;
    }

    const html = rows.map(function (h) {
      const viewUrl = 'view.php?id=' + encodeURIComponent(h.id);
      const editUrl = 'new.php?id=' + encodeURIComponent(h.id);
      const dateStr = h.date ? KV.formatDate(String(h.date).slice(0, 10)) : '—';

      return '<tr>'
        + '<td class="ref-cell">' + esc(h.code || ('HDO-' + h.id)) + '</td>'
        + '<td><strong class="record-name">' + esc(h.name || '—') + '</strong></td>'
        + '<td class="ref-cell">' + esc(h.lease_code || '—') + '</td>'
        + '<td>' + esc(h.vehicle || '—') + '</td>'
        + '<td>' + esc(h.driver || '—') + '</td>'
        + '<td class="number-cell">' + esc(h.odometer != null ? Number(h.odometer).toLocaleString() : '—') + '</td>'
        + '<td class="number-cell">' + esc(h.battery != null ? (h.battery + '%') : '—') + '</td>'
        + '<td class="date-cell">' + esc(dateStr) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(h.status) + '">' + esc(statusLabelFor(h.status)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   (h.status !== 'complete' ? '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>' : '')
        +   '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(h.id) + '">PDF</button>'
        +   '<a class="row-open" href="' + viewUrl + '&tab=audit" title="More">⋯</a>'
        + '</td>'
        + '</tr>';
    }).join('');

    $('#handoversBody').html(html);
    $('#handovers-count').text(meta && meta.total != null ? meta.total : rows.length);
    KV.renderPagination('#pagination', meta, function (p) {
      currentPage = p;
      loadHandovers();
    });
  }

  function loadHandovers() {
    const q = $('#filterSearch').val().trim();
    const st = $('#filterStatus').val();
    const rg = $('#filterRegion').val();
    const cd = $('#filterCondition').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    const activeCount = [st, rg, cd, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region = rg;
    if (cd) params.condition = cd;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $('#handoversBody').html('<tr><td colspan="10" class="muted">Loading records...</td></tr>');

    $.ajax({
      url: apiBase + '/workspace/handovers',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      renderRows((res && res.data) || [], res && res.meta ? res.meta : null);
    }).fail(function (xhr) {
      $('#handoversBody').html('<tr><td colspan="10" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load handovers.')) + '</td></tr>');
      $('#handovers-count').text('0');
    });
  }

  $('#handoverFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadHandovers(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadHandovers._t);
    loadHandovers._t = setTimeout(function () { currentPage = 1; loadHandovers(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterCondition, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadHandovers(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterCondition, #filterFrom, #filterTo').val('').trigger('change.select2');
    if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
    if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
    currentPage = 1;
    loadHandovers();
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/workspace/handovers/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (resp) {
        if (!resp.ok) throw new Error('Could not download PDF');
        return resp.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'handover-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () {
        KV.notify('Could not generate PDF.', 'warning');
      });
  });

  loadRegions();
  loadHandovers();
});
</script>
</body>
</html>
