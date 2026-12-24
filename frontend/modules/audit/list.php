<?php
$base = '../../';
$title = 'Audit trail';
$activePage = 'audit';
$crumb = 'Administration';
$isListing = true;
$bannerImage = $base . 'assets/images/person3.webp';
$actionsHtml = '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="audit-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="auditFilterForm" onsubmit="return false;">
    <div class="filter-search">
      <label>Search name, ID or reference
        <input type="search" id="filterSearch" placeholder="Search name, ID or reference">
      </label>
      <button type="submit" class="light-action" id="filterApplySearch">Search</button>
      <button type="button" class="light-action" id="filterClearTop" hidden>Clear filters</button>
    </div>

    <details class="more-filters">
      <summary id="filterSummary">Filters</summary>
      <div class="filtergrid">
        <label>Category
          <select id="filterEntity">
            <option value="">All types</option>
          </select>
        </label>
        <label>From date
          <input type="date" id="filterFrom">
        </label>
        <label>To date
          <input type="date" id="filterTo">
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
    <table id="auditTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Date</th>
          <th>Actor</th>
          <th>Role</th>
          <th>Action</th>
          <th>Record type</th>
          <th>External reference</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="auditBody">
        <tr>
          <td colspan="9" class="muted">Loading records...</td>
        </tr>
      </tbody>
    </table>
  </div>
  <div class="table-pagination" id="pagination"></div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
  $(function () {
    const apiBase = KV.apiBase;
    const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + KV.getToken() };
    const esc = KV.escapeHtml;
    let typesLoaded = false;
    let currentPage = 1;

    function badgeClassFor(status) {
      return status === 'rejected' ? 'fail' : '';
    }

    function statusLabelFor(status) {
      return status ? status.charAt(0).toUpperCase() + status.slice(1) : 'Completed';
    }

    // Fill category dropdown from record types found in the audit data
    function loadTypes(rows) {
      if (typesLoaded) return;
      typesLoaded = true;
      const types = [];
      rows.forEach(function (r) {
        if (r.entity && types.indexOf(r.entity) === -1) types.push(r.entity);
      });
      types.sort();
      KV.fillSelect('#filterEntity', types, {
        placeholder: 'All types',
        value: function (t) { return t; },
        label: function (t) { return t; }
      });
    }

    function renderRows(rows, meta) {
      if (!rows.length) {
        $('#auditBody').html('<tr><td colspan="9" class="muted">No records found.</td></tr>');
        $('#audit-count').text('0');
        KV.renderPagination('#pagination', meta || { current_page: 1, last_page: 1, total: 0 });
        return;
      }

      const html = rows.map(function (ev) {
        const dateStr = KV.formatDateTime(ev.date) || '—';
        const viewUrl = 'view.php?id=' + encodeURIComponent(ev.id);

        return '<tr>'
          + '<td class="ref-cell">' + esc(ev.code || '—') + '</td>'
          + '<td class="date-cell">' + esc(dateStr) + '</td>'
          + '<td>' + esc(ev.actor || '—') + '</td>'
          + '<td>' + esc(KV.cleanLabel(ev.role) || '—') + '</td>'
          + '<td><strong class="record-name">' + esc(KV.humanizeEvent(ev.action) || '—') + '</strong></td>'
          + '<td>' + esc(KV.humanizeEvent(ev.entity) || '—') + '</td>'
          + '<td class="ref-cell">' + esc(ev.reference || '—') + '</td>'
          + '<td class="row-status"><span class="badge ' + badgeClassFor(ev.status) + '">' + esc(statusLabelFor(ev.status)) + '</span></td>'
          + '<td class="actions"><a class="row-open" href="' + viewUrl + '">Open</a></td>'
          + '</tr>';
      }).join('');

      $('#auditBody').html(html);
      const total = meta && meta.total != null ? meta.total : rows.length;
      $('#audit-count').text(total);
      KV.renderPagination('#pagination', meta || null, function (p) {
        currentPage = p;
        loadAudit();
      });
    }

    function loadAudit() {
      const q = $('#filterSearch').val().trim();
      const en = $('#filterEntity').val();
      const from = $('#filterFrom').val();
      const to = $('#filterTo').val();

      if (from && to && from > to) {
        $('#filterError').text('From date must be before To date.');
        return;
      }
      $('#filterError').text('');

      const activeCount = [en, from, to].filter(Boolean).length;
      $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
      $('#filterClearTop').prop('hidden', !q && activeCount === 0);

      const params = { page: currentPage, per_page: 10 };
      if (q) params.search = q;
      if (en) params.category = en;
      if (from) params.from = from;
      if (to) params.to = to;

      $('#auditBody').html('<tr><td colspan="9" class="muted">Loading records...</td></tr>');

      $.ajax({
        url: apiBase + '/admin/audit-events',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders,
        data: params
      }).done(function (res) {
        const rows = (res && res.data) || [];
        loadTypes(rows);
        renderRows(rows, res && res.meta ? res.meta : null);
      }).fail(function (xhr) {
        $('#auditBody').html('<tr><td colspan="9" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load audit trail.')) + '</td></tr>');
        $('#audit-count').text('0');
        KV.renderPagination('#pagination', null);
      });
    }

    $('#auditFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadAudit(); });
    $('#filterSearch').on('input', function () {
      clearTimeout(loadAudit._t);
      loadAudit._t = setTimeout(function () { currentPage = 1; loadAudit(); }, 300);
    });
    $('#filterEntity, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadAudit(); });
    $('#filterClear, #filterClearTop').on('click', function () {
      $('#filterSearch, #filterEntity, #filterFrom, #filterTo').val('').trigger('change.select2');
      if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
      if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
      currentPage = 1;
      loadAudit();
    });

    loadAudit();
  });
</script>
</body>

</html>
