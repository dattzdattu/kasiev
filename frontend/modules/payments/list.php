<?php
$base          = '../../';
$isPaymentHistoryPage = isset($_GET['history']) && $_GET['history'] === '1';
$title         = $isPaymentHistoryPage ? 'Payment History' : 'Payments and receipts';
$activePage    = $isPaymentHistoryPage ? 'payment-history' : 'payments';
$crumb         = 'Finance';
$isListing     = true;
$bannerImage   = $base . 'assets/images/person2.webp';
$actionsHtml   = '<a class="light-action" id="addPaymentBtn" href="new.php">＋ Record payment</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="payments-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="paymentFilterForm" onsubmit="return false;">
    <div class="filter-search">
      <label>Search name, ID or reference
        <input type="search" id="filterSearch" placeholder="Search external reference">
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
            <option value="awaiting_review" <?= $initialStatus === 'awaiting_review' ? 'selected' : '' ?>>Awaiting review</option>
            <option value="pending" <?= $initialStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="received" <?= $initialStatus === 'received' ? 'selected' : '' ?>>Received</option>
            <option value="paid" <?= $initialStatus === 'paid' ? 'selected' : '' ?>>Paid</option>
            <option value="rejected" <?= $initialStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
          </select>
        </label>
        <label id="regionFilterWrap">Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Payment channel
          <select id="filterChannel">
            <option value="">All channels</option>
            <option value="mpesa">M-Pesa</option>
            <option value="airtel_money">Airtel Money</option>
            <option value="mixx_by_yas">Mixx by Yas</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="cash">Cash</option>
            <option value="pesapal">Pesapal</option>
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
    <table id="paymentsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Lease / Invoice</th>
          <th>Payment channel</th>
          <th>External reference</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="paymentsBody">
        <tr><td colspan="9" class="muted">Loading payments...</td></tr>
      </tbody>
    </table>
  </div>

  <div class="table-pagination" id="paymentsPagination"></div>
  <div id="driverPaymentHistory" hidden></div>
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
  const showPaymentHistory = <?= $isPaymentHistoryPage ? 'true' : 'false' ?> || new URLSearchParams(location.search).get('history') === '1';
  const channelLabels = {
    mpesa: 'M-Pesa',
    airtel_money: 'Airtel Money',
    mixx_by_yas: 'Mixx by Yas',
    bank_transfer: 'Bank Transfer',
    cash: 'Cash',
    pesapal: 'Pesapal'
  };
  let currentPage = 1;

  if (showPaymentHistory) {
    const requiredPermission = isDriver ? 'view_own_payment_history' : 'view_agency_payment_history';
    const historyLink = Array.from(document.querySelectorAll('#ops-sidebar .side-link')).find(function (link) {
      return link.dataset.permCode === requiredPermission && link.href.indexOf('/modules/payments/history.php') !== -1;
    });
    if (historyLink) {
      historyLink.classList.add('active');
      const menuGroup = historyLink.closest('details');
      if (menuGroup) menuGroup.open = true;
    }
  }

  if (new URLSearchParams(location.search).get('pesapal') === 'returned') {
    KV.notify('Pesapal returned you to KasiEV. Payment status will appear in your records after confirmation.', 'info');
    history.replaceState(null, '', location.pathname);
  } else if (new URLSearchParams(location.search).get('pesapal') === 'cancelled') {
    KV.notify('Pesapal checkout was cancelled. You can try again when ready.', 'info');
    history.replaceState(null, '', location.pathname);
  }

  if (showPaymentHistory) {
    $('#regionFilterWrap').prop('hidden', true);
    $('#paymentsTable, #paymentsPagination').prop('hidden', true);
    $('#paymentsTable').closest('.tablebox').prop('hidden', true);
    $('#driverPaymentHistory').prop('hidden', false);
    $('.listing-panel .heading h3').contents().first()[0].textContent = 'Payment History ';
  }

  function paymentHistory(rows) {
    const groups = {};
    rows.forEach(function (pay) {
      const rawDate = pay.received_date || pay.settled_date || pay.payment_date || pay.reviewed_at || pay.driver_submitted_at || pay.submitted_at;
      const day = rawDate ? String(rawDate).slice(0, 10) : '';
      const date = day ? new Date(day + 'T00:00:00') : null;
      const key = date && !isNaN(date) ? date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') : 'undated';
      const month = date && !isNaN(date) ? date.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }) : 'Date not provided';
      if (!groups[key]) groups[key] = { label: month, rows: [] };
      const allocations = Array.isArray(pay.installment_allocation) && pay.installment_allocation.length
        ? pay.installment_allocation
        : [null];
      allocations.forEach(function (allocation) {
        groups[key].rows.push({ pay: pay, day: day, allocation: allocation });
      });
    });
    const keys = Object.keys(groups).sort().reverse();
    if (!keys.length) return '<div class="muted">No payment history found.</div>';
    return '<style>.payment-month{border:1px solid var(--line);border-radius:10px;margin:12px 0;background:#fff;overflow:hidden}.payment-month summary{display:flex;justify-content:space-between;gap:12px;align-items:center;cursor:pointer;padding:15px 18px;list-style:none}.payment-month summary::-webkit-details-marker{display:none}.payment-month summary:after{content:"＋";color:var(--brand,#28577c);font-weight:700}.payment-month[open] summary:after{content:"−"}.payment-month summary span{color:var(--muted);font-size:13px}.payment-month .tablebox{border:0;border-radius:0;margin:0}</style>' + keys.map(function (key, index) {
      const group = groups[key];
      const total = group.rows.reduce(function (sum, item) {
        return sum + Number(item.allocation ? item.allocation.amount_applied : item.pay.amount || 0);
      }, 0);
      const items = group.rows.map(function (item) {
        const pay = item.pay;
        const allocation = item.allocation;
        const status = String(pay.status || 'pending').toLowerCase();
        const statusLabels = { paid: 'Confirmed', confirmed: 'Confirmed', received: 'Received', pending: 'Pending', rejected: 'Rejected', failed: 'Failed' };
        const label = statusLabels[status] || (status ? status.charAt(0).toUpperCase() + status.slice(1) : 'Pending');
        const badge = status === 'paid' || status === 'confirmed' ? '' : (status === 'rejected' || status === 'failed' ? 'fail' : 'warn');
        const methodKey = pay.payment_method || pay.channel || pay.method || '';
        const method = channelLabels[methodKey] || methodKey || '—';
        const receipt = pay.attachment?.available
          ? '<button type="button" class="row-open" data-receipt="' + esc(pay.id) + '">View / download</button>'
          : '<span class="muted">—</span>';
        const dateText = item.day ? KV.formatDate(item.day) : '—';
        const driverName = pay.driver?.name || pay.driver?.user?.name || pay.payer || pay.name || (isDriver ? (user.name || 'You') : '-');
        const installmentText = allocation
          ? 'Instalment #' + allocation.installment_number + (allocation.due_date ? ' · Due ' + KV.formatDate(String(allocation.due_date).slice(0, 10)) : '')
          : '-';
        const amount = allocation ? allocation.amount_applied : pay.amount;
        return '<tr><td><strong>' + esc(driverName) + '</strong></td><td>' + esc(installmentText) + '</td><td class="date-cell">' + esc(dateText) + '</td><td class="number-cell">TZS ' + esc(Number(amount || 0).toLocaleString()) + '</td><td>' + esc(method) + '</td><td class="ref-cell">' + esc(pay.reference || '-') + '</td><td class="row-status"><span class="badge ' + badge + '">' + esc(label) + '</span></td><td class="actions">' + receipt + '</td></tr>';
      }).join('');
      return '<details class="payment-month" ' + (index === 0 ? 'open' : '') + '><summary><strong>' + esc(group.label) + '</strong><span>' + group.rows.length + ' instalment payment' + (group.rows.length === 1 ? '' : 's') + ' · TZS ' + esc(total.toLocaleString()) + '</span></summary><div class="tablebox aligned-table"><table><thead><tr><th>Driver</th><th>Instalment</th><th>Payment date</th><th class="number-cell">Amount</th><th>Payment method</th><th>Reference</th><th>Status</th><th>Receipt</th></tr></thead><tbody>' + items + '</tbody></table></div></details>';
    }).join('');
  }

  function renderRows(rows) {
    if (!rows.length) {
      $('#paymentsBody').html('<tr><td colspan="9" class="muted">No payment records found.</td></tr>');
      return;
    }
    const html = rows.map(function (pay) {
      const st = String(pay.status || 'received').toLowerCase();
      const badgeCls = (st === 'received' || st === 'pending') ? 'warn' : (st === 'rejected' ? 'fail' : '');
      const stLabel = st.charAt(0).toUpperCase() + st.slice(1);
      const code = pay.code || ('PAY-' + String(pay.id).padStart(6, '0'));
      const linkedRef = pay.lease_number || pay.lease?.lease_number || pay.invoice_number || pay.invoice?.invoice_number || '—';
      const channelKey = pay.payment_method || pay.channel || '';
      const channelTxt = channelLabels[channelKey] || pay.channel || channelKey || '—';
      const nameTxt = pay.name || (pay.driver?.name ? (pay.driver.name + ' · Payment') : code);
      const dateRaw = pay.payment_date || (pay.submitted_at ? String(pay.submitted_at).slice(0, 10) : '');
      const dateTxt = dateRaw ? KV.formatDate(String(dateRaw).slice(0, 10)) : '—';
      const amtTxt = pay.amount != null ? ('TZS ' + Number(pay.amount).toLocaleString()) : '—';

      let actions = '<a class="row-open" href="view.php?id=' + esc(pay.id) + '">Open</a>';
      if (!isDriver) {
        if (st === 'pending' || st === 'received') {
          actions += '<a class="row-open row-action-icon" href="new.php?id=' + esc(pay.id) + '" title="Edit" aria-label="Edit">✎</a>';
        }
        actions += '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(pay.id) + '" title="Download PDF">PDF</button>';
      }

      return '<tr>'
        + '<td class="ref-cell">' + esc(code) + '</td>'
        + '<td><strong class="record-name">' + esc(nameTxt) + '</strong></td>'
        + '<td class="ref-cell">' + esc(linkedRef) + '</td>'
        + '<td>' + esc(channelTxt) + '</td>'
        + '<td class="ref-cell">' + esc(pay.reference || '—') + '</td>'
        + '<td class="number-cell">' + esc(amtTxt) + '</td>'
        + '<td class="date-cell">' + esc(dateTxt) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeCls + '">' + esc(stLabel) + '</span></td>'
        + '<td class="actions">' + actions + '</td>'
        + '</tr>';
    }).join('');
    $('#paymentsBody').html(html);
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

    if (showPaymentHistory) {
      const historyUrl = apiBase + (isDriver ? '/driver/payments' : '/workspace/payments');
      $('#driverPaymentHistory').html('<p class="muted">Loading payment history…</p>');
      $.ajax({
        url: historyUrl,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders,
        data: { page: 1, per_page: 100 }
      }).done(function (res) {
        let rows = res?.data || [];
        const lastPage = Number(res?.meta?.last_page || 1);
        const requests = [];
        for (let p = 2; p <= lastPage; p++) {
          requests.push($.ajax({ url: historyUrl, method: 'GET', dataType: 'json', headers: authHeaders, data: { page: p, per_page: 100 } }));
        }
        $.when.apply($, requests).done(function () {
          if (requests.length) {
            const responses = requests.length === 1 ? [arguments[0]] : Array.from(arguments).map(function (x) { return x[0]; });
            responses.forEach(function (pageRes) { rows = rows.concat(pageRes?.data || []); });
          }
        if (q) {
          const ql = q.toLowerCase();
          rows = rows.filter(function (r) {
            return [r.id, r.reference, r.lease_number, r.driver?.name, r.driver?.user?.name, r.payer, r.payment_method, r.amount].join(' ').toLowerCase().indexOf(ql) !== -1;
          });
        }
        if (st) {
          const historyStatus = st === 'awaiting_review' ? 'received' : st;
          rows = rows.filter(function (r) { return String(r.status || '').toLowerCase() === historyStatus; });
        }
        if (ch) rows = rows.filter(function (r) { return String(r.payment_method || '').toLowerCase() === ch; });
        if (from) rows = rows.filter(function (r) { return String(r.received_date || r.settled_date || r.payment_date || r.reviewed_at || r.submitted_at || '').slice(0, 10) >= from; });
        if (to) rows = rows.filter(function (r) { return String(r.received_date || r.settled_date || r.payment_date || r.reviewed_at || r.submitted_at || '').slice(0, 10) <= to; });

        rows.sort(function (a, b) { return String(b.received_date || b.settled_date || b.payment_date || b.reviewed_at || b.submitted_at || '').localeCompare(String(a.received_date || a.settled_date || a.payment_date || a.reviewed_at || a.submitted_at || '')); });
        const historyRowCount = rows.reduce(function (count, payment) {
          return count + (Array.isArray(payment.installment_allocation) && payment.installment_allocation.length ? payment.installment_allocation.length : 1);
        }, 0);
        $('#payments-count').text(historyRowCount);
        $('#driverPaymentHistory').html(paymentHistory(rows));
        }).fail(function (xhr) {
          $('#driverPaymentHistory').html('<p class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load payment history.')) + '</p>');
        });
      }).fail(function (xhr) {
        $('#paymentsBody').html('<tr><td colspan="9" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load your payments.')) + '</td></tr>');
      });
      return;
    }

    if (isDriver) {
      $.ajax({
        url: apiBase + '/driver/payments',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders,
        data: { page: currentPage, per_page: 30 }
      }).done(function (res) {
        let rows = res?.data || [];
        if (q) {
          const ql = q.toLowerCase();
          rows = rows.filter(function (r) { return [r.id, r.reference, r.lease_number, r.payment_method, r.amount].join(' ').toLowerCase().indexOf(ql) !== -1; });
        }
        if (st) rows = rows.filter(function (r) { return String(r.status || '').toLowerCase() === st; });
        if (ch) rows = rows.filter(function (r) { return String(r.payment_method || '').toLowerCase() === ch; });
        if (from) rows = rows.filter(function (r) { return String(r.received_date || r.submitted_at || '').slice(0, 10) >= from; });
        if (to) rows = rows.filter(function (r) { return String(r.received_date || r.submitted_at || '').slice(0, 10) <= to; });
        const paged = KV.paginateArray(rows, 1, 10);
        const filtered = Boolean(q || st || ch || from || to);
        const meta = filtered ? paged.meta : (res?.meta || { current_page: currentPage, last_page: 1, per_page: 30, total: rows.length });
        $('#payments-count').text(meta.total ?? rows.length);
        renderRows(filtered ? paged.items : rows);
        KV.renderPagination('#paymentsPagination', meta, loadList);
      }).fail(function (xhr) {
        $('#paymentsBody').html('<tr><td colspan="9" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load your payments.')) + '</td></tr>');
      });
      return;
    }

    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region = rg;
    if (ch) params.channel = ch;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $.ajax({
      url: apiBase + '/workspace/payments',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      const rows = res?.data || [];
      const meta = res?.meta || { current_page: 1, last_page: 1, per_page: 10, total: rows.length };
      $('#payments-count').text(meta.total ?? rows.length);
      renderRows(rows);
      KV.renderPagination('#paymentsPagination', meta, loadList);
    }).fail(function (xhr) {
      $('#paymentsBody').html('<tr><td colspan="9" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load payments.')) + '</td></tr>');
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

  $('#paymentFilterForm').on('submit', function (e) { e.preventDefault(); loadList(1); });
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
    fetch(apiBase + '/workspace/payments/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (r) {
        if (!r.ok) throw new Error('PDF download failed');
        return r.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'payment-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () { KV.notify('Could not download PDF.', 'warning'); });
  });

  $(document).on('click', '[data-receipt]', function () {
    const id = this.dataset.receipt;
    fetch(apiBase + '/workspace/payments/' + id + '/attachment', { headers: { Authorization: 'Bearer ' + token, Accept: '*/*' } })
      .then(function (r) { if (!r.ok) throw new Error('Receipt unavailable'); return r.blob(); })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        window.open(url, '_blank', 'noopener');
        const a = document.createElement('a'); a.href = url; a.download = 'payment-receipt-' + id; a.click();
        setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
      })
      .catch(function () { KV.notify('Could not open the payment receipt.', 'warning'); });
  });

  loadList(1);
});
</script>
</body>
</html>
