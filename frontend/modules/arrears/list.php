<?php
$base          = '../../';
$title         = 'Arrears and recovery';
$activePage    = 'arrears';
$crumb         = 'Finance';
$isListing     = true;
$bannerImage   = $base . 'assets/images/person1.webp';
$actionsHtml   = '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';
$initialAssignment = $_GET['assignment'] ?? '';
$initialFollowUp = $_GET['follow_up'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="arrears-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="arrearsFilterForm" onsubmit="return false;">
    <div class="filter-search">
      <label>Search name, ID or reference
        <input type="search" id="filterSearch" placeholder="Search name or contact">
      </label>
      <button type="submit" class="light-action" id="filterApplySearch">Search</button>
      <button type="button" class="light-action" id="filterClearTop" hidden>Clear filters</button>
    </div>

    <details class="more-filters" <?= ($initialStatus || $initialAssignment || $initialFollowUp) ? 'open' : '' ?>>
      <summary id="filterSummary">Filters<?= $initialStatus ? ' · 1' : '' ?></summary>
      <div class="filtergrid">
        <label>Status
          <select id="filterStatus">
            <option value="">All statuses</option>
            <option value="open" <?= $initialStatus === 'open' ? 'selected' : '' ?>>Open</option>
            <option value="assigned" <?= $initialStatus === 'assigned' ? 'selected' : '' ?>>Assigned</option>
            <option value="complete" <?= $initialStatus === 'complete' ? 'selected' : '' ?>>Completed</option>
          </select>
        </label>
        <label>Assignment
          <select id="filterAssignment">
            <option value="">All assignments</option>
            <option value="unassigned" <?= $initialAssignment === 'unassigned' ? 'selected' : '' ?>>Unassigned</option>
            <option value="assigned" <?= $initialAssignment === 'assigned' ? 'selected' : '' ?>>Assigned to collector</option>
          </select>
        </label>
        <label>Collector follow-up
          <select id="filterFollowUp">
            <option value="">Any date</option>
            <option value="due" <?= $initialFollowUp === 'due' ? 'selected' : '' ?>>Due today or overdue</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Priority
          <select id="filterPriority">
            <option value="">All priorities</option>
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>
            <option value="Critical">Critical</option>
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
    <table id="arrearsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Lease agreement</th>
          <th>Contact</th>
          <th>Priority</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Due date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="arrearsBody">
        <tr><td colspan="9" class="muted">Loading arrears records...</td></tr>
      </tbody>
    </table>
  </div>

  <div class="table-pagination" id="arrearsPagination"></div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  let currentPage = 1;
  let leaseMap = {};

  function renderRows(rows) {
    if (!rows.length) {
      $('#arrearsBody').html('<tr><td colspan="9" class="muted">No arrears records found.</td></tr>');
      return;
    }
    const html = rows.map(function (a) {
      const st = String(a.status || 'open').toLowerCase();
      const badgeCls = st === 'complete' ? '' : 'warn';
      const stLabel = st === 'complete' ? 'Completed' : (st.charAt(0).toUpperCase() + st.slice(1));
      const code = a.code || ('ARR-' + String(a.id).padStart(6, '0'));
      const leaseCode = leaseMap[String(a.lease_id)] || (a.lease_id ? ('#' + a.lease_id) : '—');
      const amtTxt = a.amount != null ? ('TZS ' + Number(a.amount).toLocaleString()) : '—';
      const dueTxt = a.due_date ? KV.formatDate(String(a.due_date).slice(0, 10)) : '—';
      const actions = '<a class="row-open" href="view.php?id=' + esc(a.id) + '">Open</a>'
        + (st !== 'complete' ? '<a class="row-open row-action-icon" href="new.php?id=' + esc(a.id) + '" title="Edit" aria-label="Edit">✎</a>' : '')
        + '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(a.id) + '" title="Download PDF">PDF</button>';

      return '<tr>'
        + '<td class="ref-cell">' + esc(code) + '</td>'
        + '<td><strong class="record-name">' + esc(a.name || '—') + '</strong></td>'
        + '<td class="ref-cell">' + esc(leaseCode) + '</td>'
        + '<td>' + esc(a.contact || '—') + '</td>'
        + '<td>' + esc(a.priority || 'Medium') + '</td>'
        + '<td class="number-cell">' + esc(amtTxt) + '</td>'
        + '<td class="date-cell">' + esc(dueTxt) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeCls + '">' + esc(stLabel) + '</span></td>'
        + '<td class="actions">' + actions + '</td>'
        + '</tr>';
    }).join('');
    $('#arrearsBody').html(html);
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
    const pr = $('#filterPriority').val();
    const assignment = $('#filterAssignment').val();
    const followUp = $('#filterFollowUp').val();
    const activeCount = [st, rg, pr, assignment, followUp, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    currentPage = page || 1;
    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (assignment) params.assignment = assignment;
    if (followUp) params.follow_up = followUp;
    if (rg) params.region = rg;
    if (pr) params.priority = pr;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $.ajax({
      url: apiBase + '/workspace/arrears',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      const rows = res?.data || [];
      const meta = res?.meta || { current_page: 1, last_page: 1, per_page: 10, total: rows.length };
      $('#arrears-count').text(meta.total ?? rows.length);
      renderRows(rows);
      KV.renderPagination('#arrearsPagination', meta, loadList);
    }).fail(function (xhr) {
      $('#arrearsBody').html('<tr><td colspan="9" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load arrears records.')) + '</td></tr>');
    });
  }

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders,
    data: { only: 'regions,leases' }
  }).done(function (res) {
    KV.fillSelect('#filterRegion', res?.data?.regions || [], {
      placeholder: 'All regions',
      value: function (r) { return r.name; },
      label: function (r) { return r.name; }
    });
    (res?.data?.leases || []).forEach(function (l) {
      leaseMap[String(l.id)] = l.lease_number;
    });
  }).always(function () {
    loadList(1);
  });

  $('#arrearsFilterForm').on('submit', function (e) { e.preventDefault(); loadList(1); });
  let searchTimer;
  $('#filterSearch').on('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () { loadList(1); }, 300);
  });
  $('#filterStatus, #filterAssignment, #filterFollowUp, #filterRegion, #filterPriority, #filterFrom, #filterTo').on('change', function () { loadList(1); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterAssignment, #filterFollowUp, #filterRegion, #filterPriority').val('').trigger('change.select2');
    $('#filterFrom, #filterTo').val('');
    loadList(1);
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/workspace/arrears/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (r) {
        if (!r.ok) throw new Error('PDF download failed');
        return r.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'arrears-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () { KV.notify('Could not download PDF.', 'warning'); });
  });
});
</script>
</body>
</html>
