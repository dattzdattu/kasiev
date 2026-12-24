<?php
$base          = '../../';
$title         = 'Reconciliation';
$activePage    = 'reconciliation';
$crumb         = 'Finance';
$isListing     = true;
$bannerImage   = $base . 'assets/images/person3.webp';
$actionsHtml   = '<a class="light-action" href="new.php">＋ Start reconciliation</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="reconciliation-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="recFilterForm" onsubmit="return false;">
    <div class="filter-search">
      <label>Search name, ID or reference
        <input type="search" id="filterSearch" placeholder="Search code, name, statement or reference">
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
            <option value="exception" <?= $initialStatus === 'exception' ? 'selected' : '' ?>>Exception</option>
            <option value="matched" <?= $initialStatus === 'matched' ? 'selected' : '' ?>>Matched</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Payment channel
          <select id="filterChannel">
            <option value="">All channels</option>
            <option value="M-Pesa">M-Pesa</option>
            <option value="Airtel Money">Airtel Money</option>
            <option value="Mixx by Yas">Mixx by Yas</option>
            <option value="Bank Transfer">Bank Transfer</option>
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
    <table id="recTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Payment</th>
          <th>Statement reference</th>
          <th>Payment channel</th>
          <th class="number-cell">Amount (TZS)</th>
          <th class="number-cell">Variance (TZS)</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="recBody">
        <tr><td colspan="10" class="muted">Loading reconciliation records...</td></tr>
      </tbody>
    </table>
  </div>

  <div class="table-pagination" id="recPagination"></div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  let currentPage = 1;

  function renderRows(rows) {
    if (!rows.length) {
      $('#recBody').html('<tr><td colspan="10" class="muted">No reconciliation records found.</td></tr>');
      return;
    }
    const html = rows.map(function (r) {
      const st = String(r.status || 'review').toLowerCase();
      const badgeCls = st === 'review' ? 'warn' : (st === 'exception' ? 'fail' : '');
      const stLabel = st === 'review' ? 'In review' : (st.charAt(0).toUpperCase() + st.slice(1));
      const amtTxt = r.amount != null ? ('TZS ' + Number(r.amount).toLocaleString()) : '—';
      const varNum = Number(r.variance || 0);
      const varTxt = 'TZS ' + varNum.toLocaleString();
      const dateTxt = r.date ? KV.formatDate(String(r.date).slice(0, 10)) : '—';
      const actions = '<a class="row-open" href="view.php?id=' + esc(r.id) + '">Open</a>'
        + (st !== 'matched' ? '<a class="row-open row-action-icon" href="new.php?id=' + esc(r.id) + '" title="Edit" aria-label="Edit">✎</a>' : '')
        + '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(r.id) + '" title="Download PDF">PDF</button>'
        + '<a class="row-open" href="view.php?id=' + esc(r.id) + '&tab=audit" title="More">⋯</a>';

      return '<tr>'
        + '<td class="ref-cell">' + esc(r.code || ('REC-' + String(r.id).padStart(6, '0'))) + '</td>'
        + '<td><strong class="record-name">' + esc(r.name || '—') + '</strong></td>'
        + '<td class="ref-cell">' + esc(r.pay_code || (r.payment_id ? ('PAY-' + String(r.payment_id).padStart(6, '0')) : '—')) + '</td>'
        + '<td class="ref-cell">' + esc(r.statement_reference || r.statement || '—') + '</td>'
        + '<td>' + esc(r.channel || r.payment_channel || '—') + '</td>'
        + '<td class="number-cell">' + esc(amtTxt) + '</td>'
        + '<td class="number-cell">' + esc(varTxt) + '</td>'
        + '<td class="date-cell">' + esc(dateTxt) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeCls + '">' + esc(stLabel) + '</span></td>'
        + '<td class="actions">' + actions + '</td>'
        + '</tr>';
    }).join('');
    $('#recBody').html(html);
  }

  function loadList(page) {
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();
    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    const q = $('#filterSearch').val().trim();
    const st = $('#filterStatus').val();
    const rg = $('#filterRegion').val();
    const ch = $('#filterChannel').val();
    const activeCount = [st, rg, ch, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    currentPage = page || 1;
    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region = rg;
    if (ch) params.channel = ch;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $.ajax({
      url: apiBase + '/workspace/reconciliation',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      const rows = res?.data || [];
      const meta = res?.meta || { current_page: 1, last_page: 1, per_page: 10, total: rows.length };
      $('#reconciliation-count').text(meta.total ?? rows.length);
      renderRows(rows);
      KV.renderPagination('#recPagination', meta, loadList);
    }).fail(function (xhr) {
      $('#recBody').html('<tr><td colspan="10" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load reconciliation records.')) + '</td></tr>');
    });
  }

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders,
    data: { only: 'regions' }
  }).done(function (res) {
    KV.fillSelect('#filterRegion', res?.data?.regions || [], {
      placeholder: 'All regions',
      value: function (r) { return r.name; },
      label: function (r) { return r.name; }
    });
  });

  $('#recFilterForm').on('submit', function (e) { e.preventDefault(); loadList(1); });
  let searchTimer;
  $('#filterSearch').on('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () { loadList(1); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterChannel, #filterFrom, #filterTo').on('change', function () { loadList(1); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterChannel').val('').trigger('change.select2');
    $('#filterFrom, #filterTo').val('');
    loadList(1);
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/workspace/reconciliation/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (r) {
        if (!r.ok) throw new Error('PDF download failed');
        return r.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'reconciliation-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () { KV.notify('Could not download PDF.', 'warning'); });
  });

  loadList(1);
});
</script>
</body>
</html>
