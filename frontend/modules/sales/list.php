<?php
$base        = '../../';
$title       = 'Sales orders';
$activePage  = 'sales';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike-detail.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="sales-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="salesFilterForm" onsubmit="return false;">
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
            <option value="confirmed" <?= $initialStatus === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
            <option value="completed" <?= $initialStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
            <option value="cancelled" <?= $initialStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Agent
          <select id="filterAgent">
            <option value="">All agents</option>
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
    <table id="salesTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Quotation</th>
          <th>Agent application</th>
          <th class="number-cell">Vehicles</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Delivery date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="salesBody">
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
    if (status === 'draft' || status === 'pending') return 'warn';
    if (status === 'cancelled') return 'fail';
    return '';
  }

  function statusLabelFor(status) {
    return status ? status.charAt(0).toUpperCase() + status.slice(1) : '—';
  }

  function loadFilters() {
    $.ajax({
      url: apiBase + '/regions',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      KV.fillSelect('#filterRegion', (res && res.data) || [], {
        placeholder: 'All regions',
        value: function (r) { return r.name; },
        label: function (r) { return r.name; }
      });
    });

    $.ajax({
      url: apiBase + '/agencies',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: { per_page: 100 }
    }).done(function (res) {
      KV.fillSelect('#filterAgent', (res && res.data) || [], {
        placeholder: 'All agents',
        value: function (a) { return a.id; },
        label: function (a) { return a.name; }
      });
    });
  }

  function renderRows(rows, meta) {
    if (!rows.length) {
      $('#salesBody').html('<tr><td colspan="9" class="muted">No records found.</td></tr>');
      $('#sales-count').text('0');
      KV.renderPagination('#pagination', meta || { total: 0 });
      return;
    }

    const html = rows.map(function (o) {
      const viewUrl = 'view.php?id=' + encodeURIComponent(o.id);
      const editUrl = 'new.php?id=' + encodeURIComponent(o.id);
      const vehCount = (o.items || []).reduce(function (sum, it) { return sum + (Number(it.quantity) || 0); }, 0);
      const delivStr = o.delivery_date ? KV.formatDate(o.delivery_date) : '—';

      return '<tr>'
        + '<td class="ref-cell">' + esc(o.order_number || ('SO-' + o.id)) + '</td>'
        + '<td><strong class="record-name">' + esc(o.name || '—') + '</strong></td>'
        + '<td class="ref-cell">' + esc(o.quotation ? o.quotation.quote_number : '—') + '</td>'
        + '<td>' + esc(o.agency ? o.agency.name : '—') + '</td>'
        + '<td class="number-cell">' + esc(String(vehCount)) + '</td>'
        + '<td class="number-cell">TZS ' + esc(Number(o.total_amount || 0).toLocaleString()) + '</td>'
        + '<td class="date-cell">' + esc(delivStr) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(o.status) + '">' + esc(statusLabelFor(o.status)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>'
        +   '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(o.id) + '" title="Download PDF">PDF</button>'
        + '</td>'
        + '</tr>';
    }).join('');

    $('#salesBody').html(html);
    $('#sales-count').text(meta && meta.total != null ? meta.total : rows.length);
    KV.renderPagination('#pagination', meta, function (p) {
      currentPage = p;
      loadOrders();
    });
  }

  function loadOrders() {
    const q = $('#filterSearch').val().trim();
    const st = $('#filterStatus').val();
    const rg = $('#filterRegion').val();
    const ag = $('#filterAgent').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    const activeCount = [st, rg, ag, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region = rg;
    if (ag) params.agency_id = ag;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $('#salesBody').html('<tr><td colspan="9" class="muted">Loading records...</td></tr>');

    $.ajax({
      url: apiBase + '/admin/vehicle-sales-orders',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      renderRows((res && res.data) || [], res && res.meta ? res.meta : null);
    }).fail(function (xhr) {
      $('#salesBody').html('<tr><td colspan="9" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load sales orders.')) + '</td></tr>');
      $('#sales-count').text('0');
    });
  }

  $('#salesFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadOrders(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadOrders._t);
    loadOrders._t = setTimeout(function () { currentPage = 1; loadOrders(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterAgent, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadOrders(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterAgent, #filterFrom, #filterTo').val('').trigger('change.select2');
    if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
    if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
    currentPage = 1;
    loadOrders();
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/admin/vehicle-sales-orders/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (resp) {
        if (!resp.ok) throw new Error('Could not download PDF');
        return resp.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'sales-order-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () {
        KV.notify('Could not generate PDF.', 'warning');
      });
  });

  loadFilters();
  loadOrders();
});
</script>
</body>
</html>
