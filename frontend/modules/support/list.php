<?php
$base = '../../';
$title = 'Support tickets';
$activePage = 'support';
$crumb = 'Administration';
$isListing = true;
$bannerImage = $base . 'assets/images/person2.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="support-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="supportFilterForm" onsubmit="return false;">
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
            <option value="open" <?= $initialStatus === 'open' ? 'selected' : '' ?>>Open</option>
            <option value="assigned" <?= $initialStatus === 'assigned' ? 'selected' : '' ?>>Assigned</option>
            <option value="complete" <?= $initialStatus === 'complete' ? 'selected' : '' ?>>Completed</option>
          </select>
        </label>
        <label>Category
          <select id="filterCategory">
            <option value="">All categories</option>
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
    <table id="supportTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Agency</th>
          <th>Category</th>
          <th>Contact</th>
          <th>Priority</th>
          <th>Assigned to</th>
          <th>Due date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="supportBody">
        <tr>
          <td colspan="10" class="muted">Loading records...</td>
        </tr>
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
    const currentUser = KV.getUser() || {};
    const currentRoleSlugs = (currentUser.memberships || []).flatMap(function (membership) {
      return (membership.roles || []).map(function (role) { return role.slug; });
    });
    const isDriver = (currentUser.roleSlug || '') === 'driver';
    const canReviewAllSupport = ['superadmin', 'support-officer'].includes(currentUser.roleSlug) || currentRoleSlugs.some(function (slug) {
      return slug === 'superadmin' || slug === 'support-officer';
    });
    let currentPage = 1;

    if (isDriver) {
      $('#supportTable thead').html('<tr><th>ID</th><th>Type</th><th>Topic</th><th>Message</th><th>Location</th><th>Date</th><th>Status</th><th>Actions</th></tr>');
    }

    function badgeClassFor(status) {
      return status === 'open' || status === 'assigned' ? 'warn' : '';
    }

    function statusLabelFor(status) {
      if (status === 'complete') return 'Completed';
      return status ? status.charAt(0).toUpperCase() + status.slice(1) : '—';
    }

    // Load category filter from support categories
    function loadFilters() {
      if (isDriver) return;
      $.ajax({
        url: apiBase + '/workspace/options',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders,
        data: { only: 'support_categories' }
      }).done(function (res) {
        KV.fillSelect('#filterCategory', (res && res.data && res.data.support_categories) || [], {
          placeholder: 'All categories',
          value: function (c) { return c.id; },
          label: function (c) { return c.name; }
        });
      });
    }

    function renderRows(rows, meta) {
      if (!rows.length) {
        $('#supportBody').html('<tr><td colspan="10" class="muted">No records found.</td></tr>');
        $('#support-count').text('0');
        KV.renderPagination('#pagination', meta || { total: 0 });
        return;
      }

      const html = rows.map(function (t) {
        const isDriverRequest = t.request_source === 'driver';
        const viewUrl = 'view.php?id=' + encodeURIComponent(t.id) + (isDriverRequest ? '&source=driver' : '');
        const editUrl = 'new.php?id=' + encodeURIComponent(t.id);
        const dueStr = t.due ? KV.formatDate(String(t.due).slice(0, 10)) : '—';

        return '<tr>'
          + '<td class="ref-cell">' + esc(t.code || '—') + '</td>'
          + '<td><strong class="record-name">' + esc(t.name || '—') + '</strong></td>'
          + '<td>' + esc(t.agency || (t.agency_id ? '#' + t.agency_id : '—')) + '</td>'
          + '<td>' + esc(KV.cleanLabel(t.category) || '—') + '</td>'
          + '<td class="ref-cell">' + esc(t.contact || '—') + '</td>'
          + '<td>' + esc(t.priority || '—') + '</td>'
          + '<td>' + esc(t.assignee || '—') + '</td>'
          + '<td class="date-cell">' + esc(dueStr) + '</td>'
          + '<td class="row-status"><span class="badge ' + badgeClassFor(t.status) + '">' + esc(statusLabelFor(t.status)) + '</span></td>'
          + '<td class="actions">'
          + '<a class="row-open" href="' + viewUrl + '">Open</a>'
          + (!isDriverRequest && t.status !== 'complete' ? '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>' : '')
          + (!isDriverRequest ? '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(t.id) + '" title="Download PDF">PDF</button>' : '')
          + '<a class="row-open" href="' + viewUrl + '&tab=audit" title="More">⋯</a>'
          + '</td>'
          + '</tr>';
      }).join('');

      $('#supportBody').html(html);
      $('#support-count').text(meta && meta.total != null ? meta.total : rows.length);
      KV.renderPagination('#pagination', meta, function (p) {
        currentPage = p;
        loadTickets();
      });
    }

    function loadTickets() {
      const q = $('#filterSearch').val().trim();
      const st = $('#filterStatus').val();
      const ct = $('#filterCategory').val();
      const pr = $('#filterPriority').val();
      const from = $('#filterFrom').val();
      const to = $('#filterTo').val();

      if (from && to && from > to) {
        $('#filterError').text('From date must be before To date.');
        return;
      }
      $('#filterError').text('');

      const activeCount = [st, ct, pr, from, to].filter(Boolean).length;
      $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
      $('#filterClearTop').prop('hidden', !q && activeCount === 0);

      const params = { per_page: 10, page: currentPage };
      if (q) params.search = q;
      if (st) params.status = st;
      if (ct) params.category_id = ct;
      if (pr) params.priority = pr;
      if (from) params.date_from = from;
      if (to) params.date_to = to;

      $('#supportBody').html('<tr><td colspan="' + (isDriver ? 8 : 10) + '" class="muted">Loading records...</td></tr>');

      if (isDriver) {
        $.ajax({
          url: apiBase + '/driver/support-requests',
          method: 'GET',
          dataType: 'json',
          headers: authHeaders
        }).done(function (res) {
          const all = (res && res.data) || [];
          const rows = all.filter(function (r) {
            const text = (r.type + ' ' + r.topic + ' ' + r.message + ' ' + (r.location || '')).toLowerCase();
            return (!q || text.indexOf(q) !== -1) && (!st || r.status === st);
          });
          if (!rows.length) {
            $('#supportBody').html('<tr><td colspan="8" class="muted">No records found.</td></tr>');
            $('#support-count').text('0');
            KV.renderPagination('#pagination', { total: 0 });
            return;
          }
          const paged = KV.paginateArray(rows, currentPage, 10);
          currentPage = paged.meta.current_page;
          const html = paged.items.map(function (r) {
            const dt = r.created_at ? KV.formatDate(String(r.created_at).slice(0, 10)) : '—';
            const viewUrl = 'view.php?id=' + encodeURIComponent(r.id);
            return '<tr>'
              + '<td class="ref-cell">SRQ-' + esc(String(r.id).padStart(6, '0')) + '</td>'
              + '<td>' + esc(r.type ? r.type.charAt(0).toUpperCase() + r.type.slice(1) : '—') + '</td>'
              + '<td>' + esc(r.topic ? r.topic.charAt(0).toUpperCase() + r.topic.slice(1) : '—') + '</td>'
              + '<td>' + esc(r.message || '—') + '</td>'
              + '<td>' + esc(r.location || '—') + '</td>'
              + '<td class="date-cell">' + esc(dt) + '</td>'
              + '<td class="row-status"><span class="badge ' + badgeClassFor(r.status) + '">' + esc(statusLabelFor(r.status)) + '</span></td>'
              + '<td class="actions"><a class="row-open" href="' + viewUrl + '">Open</a></td>'
              + '</tr>';
          }).join('');
          $('#supportBody').html(html);
          $('#support-count').text(rows.length);
          KV.renderPagination('#pagination', paged.meta, function (p) {
            currentPage = p;
            loadTickets();
          });
        }).fail(function (xhr) {
          $('#supportBody').html('<tr><td colspan="8" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load support requests.')) + '</td></tr>');
          $('#support-count').text('0');
        });
        return;
      }

      const ticketRequest = $.ajax({ url: apiBase + '/workspace/support', method: 'GET', dataType: 'json', headers: authHeaders, data: canReviewAllSupport ? $.extend({}, params, { per_page: 100 }) : params });
      if (!canReviewAllSupport) {
        ticketRequest.done(function (res) { renderRows((res && res.data) || [], res && res.meta ? res.meta : null); })
          .fail(function (xhr) { $('#supportBody').html('<tr><td colspan="10" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load support tickets.')) + '</td></tr>'); $('#support-count').text('0'); });
        return;
      }
      const driverRequest = $.ajax({ url: apiBase + '/workspace/driver-support-requests', method: 'GET', dataType: 'json', headers: authHeaders, data: { per_page: 100 } });
      $.when(ticketRequest, driverRequest).done(function (ticketResponse, driverResponse) {
        const tickets = (ticketResponse[0] && ticketResponse[0].data) || [];
        const driverRequests = (driverResponse[0] && driverResponse[0].data) || [];
        const query = q.toLowerCase();
        const combined = tickets.concat(driverRequests).filter(function (record) {
          const matchesQuery = !query || [record.code, record.name, record.agency, record.category, record.contact, record.message]
            .some(function (value) { return String(value || '').toLowerCase().indexOf(query) !== -1; });
          return matchesQuery && (!st || record.status === st);
        }).sort(function (a, b) { return String(b.created_at || b.due || '').localeCompare(String(a.created_at || a.due || '')); });
        const paged = KV.paginateArray(combined, currentPage, 10);
        currentPage = paged.meta.current_page;
        renderRows(paged.items, paged.meta);
      }).fail(function (xhr) {
        $('#supportBody').html('<tr><td colspan="10" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load support tickets.')) + '</td></tr>');
        $('#support-count').text('0');
      });
    }

    $('#supportFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadTickets(); });
    $('#filterSearch').on('input', function () {
      clearTimeout(loadTickets._t);
      loadTickets._t = setTimeout(function () { currentPage = 1; loadTickets(); }, 300);
    });
    $('#filterStatus, #filterCategory, #filterPriority, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadTickets(); });
    $('#filterClear, #filterClearTop').on('click', function () {
      $('#filterSearch, #filterStatus, #filterCategory, #filterPriority, #filterFrom, #filterTo').val('').trigger('change.select2');
      if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
      if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
      currentPage = 1;
      loadTickets();
    });

    $(document).on('click', '[data-act="pdf"]', function () {
      const id = this.dataset.id;
      fetch(apiBase + '/workspace/support/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
        .then(function (resp) {
          if (!resp.ok) throw new Error('Could not download PDF');
          return resp.blob();
        })
        .then(function (blob) {
          const url = URL.createObjectURL(blob);
          const a = document.createElement('a');
          a.href = url;
          a.download = 'support-' + id + '.pdf';
          a.click();
          URL.revokeObjectURL(url);
        })
        .catch(function () {
          KV.notify('Could not generate PDF.', 'warning');
        });
    });

    loadFilters();
    loadTickets();
  });
</script>
</body>

</html>
