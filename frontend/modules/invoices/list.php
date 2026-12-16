<?php
$base        = '../../';
$title       = 'Invoices';
$activePage  = 'invoices';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="invoices-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="invoiceFilterForm" onsubmit="return false;">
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
            <option value="issued" <?= $initialStatus === 'issued' ? 'selected' : '' ?>>Issued</option>
            <option value="overdue" <?= $initialStatus === 'overdue' ? 'selected' : '' ?>>Overdue</option>
            <option value="paid" <?= $initialStatus === 'paid' ? 'selected' : '' ?>>Paid</option>
            <option value="cancelled" <?= $initialStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Method
          <select id="filterMethod">
            <option value="">All methods</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="M-Pesa">M-Pesa</option>
            <option value="Airtel Money">Airtel Money</option>
            <option value="Mixx by Yas">Mixx by Yas</option>
            <option value="Cash">Cash</option>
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
    <table id="invoicesTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Sales order</th>
          <th>Agent application</th>
          <th>Method</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Date</th>
          <th>Due date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="invoicesBody">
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
    if (status === 'draft' || status === 'issued') return 'warn';
    if (status === 'overdue' || status === 'cancelled') return 'fail';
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
  }

  function renderRows(rows, meta) {
    if (!rows.length) {
      $('#invoicesBody').html('<tr><td colspan="10" class="muted">No records found.</td></tr>');
      $('#invoices-count').text('0');
      KV.renderPagination('#pagination', meta || { total: 0 });
      return;
    }

    const html = rows.map(function (inv) {
      const viewUrl = 'view.php?id=' + encodeURIComponent(inv.id);
      const editUrl = 'new.php?id=' + encodeURIComponent(inv.id);
      const invDate = inv.invoice_date ? KV.formatDate(inv.invoice_date) : '—';
      const dueDate = inv.due_date ? KV.formatDate(inv.due_date) : '—';
      const canEdit = ['draft', 'issued', 'overdue'].includes(inv.status);

      return '<tr>'
        + '<td class="ref-cell">' + esc(inv.invoice_number || ('INV-' + inv.id)) + '</td>'
        + '<td><strong class="record-name">' + esc(inv.name || '—') + '</strong></td>'
        + '<td class="ref-cell">' + esc(inv.sales_order ? inv.sales_order.order_number : '—') + '</td>'
        + '<td>' + esc(inv.agency ? inv.agency.name : '—') + '</td>'
        + '<td>' + esc(inv.method || '—') + '</td>'
        + '<td class="number-cell">TZS ' + esc(Number(inv.total_amount || 0).toLocaleString()) + '</td>'
        + '<td class="date-cell">' + esc(invDate) + '</td>'
        + '<td class="date-cell">' + esc(dueDate) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(inv.status) + '">' + esc(statusLabelFor(inv.status)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   (canEdit ? '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>' : '')
        +   '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(inv.id) + '" title="Download PDF">PDF</button>'
        + '</td>'
        + '</tr>';
    }).join('');

    $('#invoicesBody').html(html);
    $('#invoices-count').text(meta && meta.total != null ? meta.total : rows.length);
    KV.renderPagination('#pagination', meta, function (p) {
      currentPage = p;
      loadInvoices();
    });
  }

  function loadInvoices() {
    const q = $('#filterSearch').val().trim();
    const st = $('#filterStatus').val();
    const rg = $('#filterRegion').val();
    const mt = $('#filterMethod').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    const activeCount = [st, rg, mt, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region = rg;
    if (mt) params.method = mt;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $('#invoicesBody').html('<tr><td colspan="10" class="muted">Loading records...</td></tr>');

    $.ajax({
      url: apiBase + '/admin/invoices',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      renderRows((res && res.data) || [], res && res.meta ? res.meta : null);
    }).fail(function (xhr) {
      $('#invoicesBody').html('<tr><td colspan="10" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load invoices.')) + '</td></tr>');
      $('#invoices-count').text('0');
    });
  }

  $('#invoiceFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadInvoices(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadInvoices._t);
    loadInvoices._t = setTimeout(function () { currentPage = 1; loadInvoices(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterMethod, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadInvoices(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterMethod, #filterFrom, #filterTo').val('').trigger('change.select2');
    if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
    if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
    currentPage = 1;
    loadInvoices();
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/admin/invoices/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (resp) {
        if (!resp.ok) throw new Error('Could not download PDF');
        return resp.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'invoice-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () {
        KV.notify('Could not generate PDF.', 'warning');
      });
  });

  loadFilters();
  loadInvoices();
});
</script>
</body>
</html>
