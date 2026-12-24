<?php
$base        = '../../';
$title       = 'Quotations';
$activePage  = 'quotes';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike.webp';
$actionsHtml = '<a class="light-action" id="addQuotationBtn" href="new.php" hidden>＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="quotes-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="quoteFilterForm" onsubmit="return false;">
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
            <option value="sent" <?= $initialStatus === 'sent' ? 'selected' : '' ?>>Sent</option>
            <option value="approved" <?= $initialStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= $initialStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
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
    <table id="quotesTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Agent application</th>
          <th class="number-cell">Vehicles</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Date</th>
          <th>Valid until</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="quotesBody">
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
  const roleSlug = ((KV.getUser() || {}).roleSlug || '');
  const isAgencyRole = roleSlug.startsWith('agent-') || roleSlug === 'collection-agent';
  const baseEndpoint = isAgencyRole ? '/agency/vehicle-quotations' : '/admin/vehicle-quotations';
  let currentPage = 1;

  if (isAgencyRole) {
    $('#addQuotationBtn').remove();
  } else {
    $('#addQuotationBtn').prop('hidden', false);
  }

  function badgeClassFor(status) {
    if (status === 'draft' || status === 'sent') return 'warn';
    if (status === 'rejected' || status === 'cancelled') return 'fail';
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

    if (!isAgencyRole) {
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
  }

  function renderRows(rows, meta) {
    if (!rows.length) {
      $('#quotesBody').html('<tr><td colspan="9" class="muted">No records found.</td></tr>');
      $('#quotes-count').text('0');
      KV.renderPagination('#pagination', meta || { total: 0 });
      return;
    }

    const html = rows.map(function (q) {
      const viewUrl = 'view.php?id=' + encodeURIComponent(q.id);
      const editUrl = 'new.php?id=' + encodeURIComponent(q.id);
      const vehCount = (q.items || []).reduce(function (sum, it) { return sum + (Number(it.quantity) || 0); }, 0);
      const startStr = q.contract?.start_date ? KV.formatDate(q.contract.start_date) : '—';
      const validStr = q.valid_until ? KV.formatDate(q.valid_until) : '—';

      return '<tr>'
        + '<td class="ref-cell">' + esc(q.code || ('QT-' + String(q.id).padStart(6, '0'))) + '</td>'
        + '<td><strong class="record-name">' + esc(q.name || '—') + '</strong></td>'
        + '<td>' + esc(q.agency ? q.agency.name : '—') + '</td>'
        + '<td class="number-cell">' + esc(String(vehCount)) + '</td>'
        + '<td class="number-cell">TZS ' + esc(Number(q.total_amount || 0).toLocaleString()) + '</td>'
        + '<td class="date-cell">' + esc(startStr) + '</td>'
        + '<td class="date-cell">' + esc(validStr) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(q.status) + '">' + esc(statusLabelFor(q.status)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   (!isAgencyRole && q.status === 'draft' ? '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>' : '')
        +   (!isAgencyRole ? '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(q.id) + '" title="Download PDF">PDF</button>' : '')
        + '</td>'
        + '</tr>';
    }).join('');

    $('#quotesBody').html(html);
    $('#quotes-count').text(meta && meta.total != null ? meta.total : rows.length);
    KV.renderPagination('#pagination', meta, function (p) {
      currentPage = p;
      loadQuotes();
    });
  }

  function loadQuotes() {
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

    $('#quotesBody').html('<tr><td colspan="9" class="muted">Loading records...</td></tr>');

    $.ajax({
      url: apiBase + baseEndpoint,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      renderRows((res && res.data) || [], res && res.meta ? res.meta : null);
    }).fail(function (xhr) {
      $('#quotesBody').html('<tr><td colspan="9" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load quotations.')) + '</td></tr>');
      $('#quotes-count').text('0');
    });
  }

  $('#quoteFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadQuotes(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadQuotes._t);
    loadQuotes._t = setTimeout(function () { currentPage = 1; loadQuotes(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterAgent, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadQuotes(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterAgent, #filterFrom, #filterTo').val('').trigger('change.select2');
    if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
    if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
    currentPage = 1;
    loadQuotes();
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/admin/vehicle-quotations/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (resp) {
        if (!resp.ok) throw new Error('Could not download PDF');
        return resp.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        window.open(url, '_blank', 'noopener');
        setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
      })
      .catch(function () {
        KV.notify('Could not generate PDF.', 'warning');
      });
  });

  loadFilters();
  loadQuotes();
});
</script>
</body>
</html>
