<?php
$base          = '../../';
$title         = 'Instalment schedule';
$activePage    = 'installments';
$crumb         = 'Finance';
$isListing     = true;
$bannerImage   = $base . 'assets/images/person2.webp';
$actionsHtml   = '<a class="light-action" id="addInstallmentBtn" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';
$initialLease  = isset($_GET['lease_id']) ? (int) $_GET['lease_id'] : 0;

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="installments-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="installmentFilterForm" onsubmit="return false;">
    <div class="filter-search">
      <label>Search name, ID or reference
        <input type="search" id="filterSearch" placeholder="Search lease number or instalment">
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
            <option value="overdue" <?= $initialStatus === 'overdue' ? 'selected' : '' ?>>Overdue</option>
            <option value="paid" <?= $initialStatus === 'paid' ? 'selected' : '' ?>>Paid</option>
          </select>
        </label>
        <label id="regionFilterWrap">Region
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
    <table id="installmentsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Lease agreement</th>
          <th class="number-cell">Instalment #</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Due date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="installmentsBody">
        <tr><td colspan="8" class="muted">Loading instalment schedule...</td></tr>
      </tbody>
    </table>
  </div>

  <div class="table-pagination" id="installmentsPagination"></div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const user = KV.getUser() || {};
  const isDriver = (user.roleSlug || '') === 'driver';
  const roleSlugs = [user.roleSlug || ''];
  (Array.isArray(user.memberships) ? user.memberships : []).forEach(function (membership) {
    (Array.isArray(membership.roles) ? membership.roles : []).forEach(function (role) {
      roleSlugs.push(role.slug || '');
    });
  });
  const isAgencyUser = roleSlugs.includes('agent-admin-owner')
    || (Array.isArray(user.memberships) && user.memberships.some(function (membership) {
      return Number(membership.agency_id || membership.agency?.id || 0) > 0;
    }) && !roleSlugs.includes('superadmin') && !roleSlugs.includes('support-officer') && !roleSlugs.includes('driver'));
  const isAgencyCollectionStaff = roleSlugs.some(function (slug) {
    return ['agent-admin-owner', 'agent-manager', 'collection-agent'].includes(slug);
  });
  const initialLeaseId = <?= (int) $initialLease ?>;
  const todayIso = new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Dar_es_Salaam' }).format(new Date());
  let currentPage = 1;
  let driverRows = [];
  let driverLeaseNumber = '';

  if (isDriver) {
    $('#addInstallmentBtn')
      .text('＋ Pay due amount')
      .attr('href', '../payments/new.php');
    $('#addInstallmentBtn').text('Pay next instalment').attr('href', '../payments/new.php').addClass('driver-pay-cta');
    $('#regionFilterWrap, #installmentFilterForm').prop('hidden', true);
    $('.listing-panel > .heading h3').text('Your instalments');
    $('.listing-panel > .heading').after('<p class="muted driver-installment-intro">Review what is due and pay one instalment at a time. Payments always start with the oldest due instalment.</p><div class="driver-installment-summary" id="driverInstallmentSummary"></div><nav class="driver-installment-tabs" aria-label="Instalment list"><button type="button" class="current" data-driver-list-tab="due">Due now</button><button type="button" data-driver-list-tab="upcoming">Upcoming</button><button type="button" data-driver-list-tab="paid">Completed</button></nav>');
    $('#installmentsTable thead tr').html('<th>Instalment</th><th>Lease agreement</th><th>Amount (TZS)</th><th>Due date</th><th>Status</th><th>Actions</th>');
  } else if (isAgencyCollectionStaff) {
    $('#addInstallmentBtn').prop('hidden', true);
  }

  function normStatus(row) {
    const st = String(row.status || 'due').toLowerCase();
    if (st === 'paid') return 'paid';
    if (st === 'missed' || st === 'overdue') return 'overdue';
    if (st === 'due' && row.due_date && String(row.due_date).slice(0, 10) < todayIso) return 'overdue';
    return 'open';
  }

  function renderRows(rows) {
    if (!rows.length) {
      $('#installmentsBody').html('<tr><td colspan="' + (isDriver ? 6 : 8) + '" class="muted">No instalment records found.</td></tr>');
      return;
    }
    function renderInstallment(inst) {
      const st = normStatus(inst);
      const badgeCls = st === 'paid' ? '' : 'warn';
      const stLabel = isDriver && st === 'open' && String(inst.due_date || '').slice(0, 10) === todayIso ? 'Due today' : st.charAt(0).toUpperCase() + st.slice(1);
      const code = inst.code || ('INS-' + String(inst.id).padStart(6, '0'));
      const leaseCode = inst.lease?.lease_number || inst.lease_number || (isDriver ? driverLeaseNumber : '') || '—';
      const driverName = inst.lease?.driver?.user?.name || (isDriver ? (user.name || '') : '');
      const label = inst.name || ((driverName ? driverName + ' · ' : '') + '#' + (inst.installment_number || inst.sequence || inst.id));
      const displayAmount = isDriver && inst.amount_remaining != null ? inst.amount_remaining : inst.amount;
      const amt = displayAmount != null ? ('TZS ' + Number(displayAmount).toLocaleString()) : '—';
      const dueTxt = inst.due_date ? KV.formatDate(String(inst.due_date).slice(0, 10)) : '—';

      let actions = '';
      if (isDriver) {
        const viewHref = 'view.php?driver=1&focus=' + encodeURIComponent(inst.id);
        const payHref = '../payments/new.php?installment_id=' + encodeURIComponent(inst.id) + '&amount=' + encodeURIComponent(inst.amount_remaining != null ? inst.amount_remaining : inst.amount || '');
        actions = '<a class="driver-icon-action" href="' + viewHref + '" title="View instalment details" aria-label="View instalment details">◉</a>'
          + (st === 'paid' ? '<span class="muted driver-settled">Paid</span>' : (inst.can_pay
            ? '<a class="driver-icon-action driver-icon-pay" href="' + payHref + '" title="Pay this instalment" aria-label="Pay this instalment">↗</a>'
            : '<span class="driver-icon-action is-disabled" title="Pay the oldest due instalment first" aria-label="Pay the oldest due instalment first">↗</span>'));
      } else {
        actions = '<a class="row-open" href="view.php?id=' + esc(inst.id) + '">Open</a>'
          + (st !== 'paid' ? '<a class="row-open row-action-icon" href="new.php?id=' + esc(inst.id) + '" title="Edit" aria-label="Edit">✎</a>' : '')
          + '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(inst.id) + '" title="Download PDF">PDF</button>';
      }

      if (isDriver) {
        return '<tr><td><strong class="record-name">Instalment ' + esc(String(inst.installment_number || inst.sequence || '—')) + '</strong><small class="driver-due-code">' + esc(code) + '</small></td>'
          + '<td class="ref-cell">' + esc(leaseCode) + '</td><td class="number-cell">' + esc(amt) + '</td><td class="date-cell">' + esc(dueTxt) + '</td>'
          + '<td class="row-status"><span class="badge ' + badgeCls + '">' + esc(stLabel) + '</span></td><td class="actions">' + actions + '</td></tr>';
      }
      return '<tr>'
        + '<td class="ref-cell">' + esc(code) + '</td>'
        + '<td><strong class="record-name">' + esc(label) + '</strong></td>'
        + '<td class="ref-cell">' + esc(leaseCode) + '</td>'
        + '<td class="number-cell">' + esc(String(inst.installment_number || inst.sequence || '—')) + '</td>'
        + '<td class="number-cell">' + esc(amt) + '</td>'
        + '<td class="date-cell">' + esc(dueTxt) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeCls + '">' + esc(stLabel) + '</span></td>'
        + '<td class="actions">' + actions + '</td>'
        + '</tr>';
    }

    let html;
    if (isAgencyUser) {
      const groups = new Map();
      rows.forEach(function (inst) {
        const driver = inst.lease?.driver || {};
        const driverId = driver.id || inst.lease?.driver_id || inst.driver_id || ('lease-' + (inst.lease_id || inst.id));
        if (!groups.has(String(driverId))) {
          groups.set(String(driverId), {
            name: driver.user?.name || inst.driver_name || 'Driver',
            installments: []
          });
        }
        groups.get(String(driverId)).installments.push(inst);
      });

      html = Array.from(groups.entries()).map(function (entry, index) {
        const groupId = 'installment-driver-' + index;
        const group = entry[1];
        return '<tr class="installment-driver-group-row">'
          + '<td colspan="8"><button type="button" class="installment-driver-toggle" data-driver-group-toggle="' + groupId + '" aria-expanded="false">'
          + '<span class="installment-driver-toggle-icon" aria-hidden="true">+</span>'
          + '<strong>' + esc(group.name) + '</strong>'
          + '<span class="installment-driver-count">' + group.installments.length + ' instalment' + (group.installments.length === 1 ? '' : 's') + '</span>'
          + '</button></td></tr>'
          + group.installments.map(function (inst) {
            return renderInstallment(inst).replace('<tr>', '<tr class="installment-driver-item" data-driver-group="' + groupId + '" hidden>');
          }).join('');
      }).join('');
    } else {
      html = rows.map(renderInstallment).join('');
    }
    $('#installmentsBody').html(html);
  }

  function applyDriverView(page) {
    currentPage = page || 1;
    const q = $('#filterSearch').val().trim().toLowerCase();
    const listTab = $('.driver-installment-tabs button.current').attr('data-driver-list-tab') || 'due';

    const filtered = driverRows.filter(function (row) {
      const rowSt = normStatus(row);
      const d = row.due_date ? String(row.due_date).slice(0, 10) : '';
      const hay = [row.id, row.installment_number, row.name, row.due_date, row.amount].join(' ').toLowerCase();
      const group = rowSt === 'paid' ? 'paid' : (d && d > todayIso ? 'upcoming' : 'due');
      return group === listTab && (!q || hay.indexOf(q) !== -1);
    });

    const paged = KV.paginateArray(filtered, currentPage, 10);
    $('#installments-count').text(paged.meta.total);
    renderRows(paged.items);
    KV.renderPagination('#installmentsPagination', paged.meta, applyDriverView);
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
    const activeCount = [st, rg, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    if (isDriver) {
      if (driverRows.length) {
        applyDriverView(page || 1);
        return;
      }
      $.when(
        $.ajax({ url: apiBase + '/driver/installments', method: 'GET', dataType: 'json', headers: authHeaders }),
        $.ajax({ url: apiBase + '/driver/lease', method: 'GET', dataType: 'json', headers: authHeaders })
      ).done(function (instRes, leaseRes) {
        driverRows = instRes?.[0]?.data || [];
        driverLeaseNumber = leaseRes?.[0]?.data?.lease_number || '';
        const firstDue = driverRows.find(function (item) { return item.can_pay; });
        const dueRows = driverRows.filter(function (item) { return normStatus(item) !== 'paid' && String(item.due_date).slice(0, 10) <= todayIso; });
        const overdueRows = dueRows.filter(function (item) { return String(item.due_date).slice(0, 10) < todayIso; });
        const dueTodayRows = dueRows.filter(function (item) { return String(item.due_date).slice(0, 10) === todayIso; });
        function total(rows) { return rows.reduce(function (sum, item) { return sum + Number(item.amount_remaining != null ? item.amount_remaining : item.amount || 0); }, 0); }
        $('#driverInstallmentSummary').html([
          ['Overdue', total(overdueRows), 'overdue'], ['Due today', total(dueTodayRows), 'today'], ['Pay now', total(dueRows), 'pay-now']
        ].map(function (card) { return '<div class="driver-installment-stat ' + card[2] + '"><span>' + card[0] + '</span><strong>TZS ' + Number(card[1]).toLocaleString() + '</strong></div>'; }).join(''));
        if (firstDue) {
          const firstAmount = firstDue.amount_remaining != null ? firstDue.amount_remaining : firstDue.amount;
          $('#addInstallmentBtn').attr('href', '../payments/new.php?installment_id=' + encodeURIComponent(firstDue.id) + '&amount=' + encodeURIComponent(firstAmount || '')).prop('hidden', false);
          $('#addInstallmentBtn').text('Pay next · TZS ' + Number(firstAmount || 0).toLocaleString());
        } else {
          $('#addInstallmentBtn').prop('hidden', true);
        }
        applyDriverView(page || 1);
      }).fail(function (xhr) {
        $('#installmentsBody').html('<tr><td colspan="8" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load your instalment schedule.')) + '</td></tr>');
      });
      return;
    }

    currentPage = page || 1;
    const params = { per_page: isAgencyUser ? 100 : 10, page: currentPage };
    if (initialLeaseId) params.lease_id = initialLeaseId;
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region = rg;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $.ajax({
      url: apiBase + '/workspace/installments',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      const rows = res?.data || [];
      const meta = res?.meta || { current_page: 1, last_page: 1, per_page: isAgencyUser ? 100 : 10, total: rows.length };
      $('#installments-count').text(meta.total ?? rows.length);
      renderRows(rows);
      KV.renderPagination('#installmentsPagination', meta, loadList);
    }).fail(function (xhr) {
      $('#installmentsBody').html('<tr><td colspan="8" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load instalment schedule.')) + '</td></tr>');
    });
  }

  if (!isDriver) {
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
  }

  $('#installmentFilterForm').on('submit', function (e) { e.preventDefault(); loadList(1); });
  $(document).on('click', '.installment-driver-toggle', function () {
    const $toggle = $(this);
    const groupId = $toggle.attr('data-driver-group-toggle');
    const isExpanded = $toggle.attr('aria-expanded') === 'true';
    $toggle.attr('aria-expanded', String(!isExpanded));
    $toggle.find('.installment-driver-toggle-icon').text(isExpanded ? '+' : '\u2212');
    $('#installmentsBody tr[data-driver-group="' + groupId + '"]').prop('hidden', isExpanded);
  });
  let searchTimer;
  $('#filterSearch').on('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () { loadList(1); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterFrom, #filterTo').on('change', function () { loadList(1); });
  $(document).on('click', '[data-driver-list-tab]', function () {
    $('.driver-installment-tabs button').removeClass('current');
    $(this).addClass('current');
    applyDriverView(1);
  });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion').val('').trigger('change.select2');
    $('#filterFrom, #filterTo').val('');
    loadList(1);
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/workspace/installments/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (r) {
        if (!r.ok) throw new Error('PDF download failed');
        return r.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'installment-' + id + '.pdf';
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
