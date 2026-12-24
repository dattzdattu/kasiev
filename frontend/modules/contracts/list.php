<?php
$base        = '../../';
$title       = 'ENERSCI–Agent contracts';
$activePage  = 'contracts';
$crumb       = 'Leasing';
$isListing   = true;
$bannerImage = $base . 'assets/images/hero.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="contracts-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="contractFilterForm" onsubmit="return false;">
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
    <table id="contractsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Agent application</th>
          <th>Version</th>
          <th>Date</th>
          <th>Due date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="contractsBody">
        <tr><td colspan="8" class="muted">Loading records...</td></tr>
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
      $('#contractsBody').html('<tr><td colspan="8" class="muted">No records found.</td></tr>');
      $('#contracts-count').text('0');
      KV.renderPagination('#pagination', meta || { total: 0 });
      return;
    }

    const html = rows.map(function (c) {
      const viewUrl = 'view.php?id=' + encodeURIComponent(c.id);
      const editUrl = 'new.php?id=' + encodeURIComponent(c.id);
      const dateStr = c.date ? KV.formatDate(String(c.date).slice(0, 10)) : '—';
      const dueStr = c.due ? KV.formatDate(String(c.due).slice(0, 10)) : '—';
      const agentName = c.agent_application ? (c.agent_application.agency_name || c.agent_application.name || '—') : '—';

      return '<tr>'
        + '<td class="ref-cell">' + esc(c.code || ('CTR-' + String(c.id).padStart(6, '0'))) + '</td>'
        + '<td><strong class="record-name">' + esc(c.name || '—') + '</strong></td>'
        + '<td>' + esc(agentName) + '</td>'
        + '<td>' + esc(c.version || '—') + '</td>'
        + '<td class="date-cell">' + esc(dateStr) + '</td>'
        + '<td class="date-cell">' + esc(dueStr) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(c.status) + '">' + esc(statusLabelFor(c.status)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   (['draft', 'review'].includes(c.status) ? '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>' : '')
        +   '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(c.id) + '">PDF</button>'
        +   '<a class="row-open" href="' + viewUrl + '&tab=audit" title="More">⋯</a>'
        + '</td>'
        + '</tr>';
    }).join('');

    $('#contractsBody').html(html);
    $('#contracts-count').text(meta && meta.total != null ? meta.total : rows.length);
    KV.renderPagination('#pagination', meta, function (p) {
      currentPage = p;
      loadContracts();
    });
  }

  function loadContracts() {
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

    $('#contractsBody').html('<tr><td colspan="8" class="muted">Loading records...</td></tr>');

    $.ajax({
      url: apiBase + '/workspace/contracts',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      renderRows((res && res.data) || [], res && res.meta ? res.meta : null);
    }).fail(function (xhr) {
      $('#contractsBody').html('<tr><td colspan="8" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load contracts.')) + '</td></tr>');
      $('#contracts-count').text('0');
    });
  }

  $('#contractFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadContracts(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadContracts._t);
    loadContracts._t = setTimeout(function () { currentPage = 1; loadContracts(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadContracts(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterFrom, #filterTo').val('').trigger('change.select2');
    if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
    if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
    currentPage = 1;
    loadContracts();
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/workspace/contracts/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (resp) {
        if (!resp.ok) throw new Error('Could not download PDF');
        return resp.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'contract-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () {
        KV.notify('Could not generate PDF.', 'warning');
      });
  });

  loadRegions();
  loadContracts();
});
</script>
</body>
</html>
