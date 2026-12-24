<?php
$base          = '../../';
$installmentId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab     = $_GET['tab'] ?? 'overview';
$activePage    = 'installments';
$crumb         = 'Finance';
$title         = 'Instalment details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="light-action" id="recordPaymentBtn" href="../payments/new.php" hidden>＋ Record payment</a>'
    . ($installmentId > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $installmentId . '">Edit</a>' : '');

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong id="recordCode">—</strong> ·
      <span class="badge" id="recordStatusBadge">Loading...</span>
    </div>
  </div>

  <div class="tabs" role="tablist" aria-label="Record sections">
    <button type="button" role="tab" data-tab="overview" class="<?= $activeTab === 'overview' ? 'current' : '' ?>">Overview</button>
    <button type="button" role="tab" data-tab="workflow" class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Approval workflow</button>
  </div>

  <div class="tab-body" data-tab-panel="overview" <?= $activeTab !== 'overview' ? 'hidden' : '' ?>>
    <section class="record-section">
      <h2>Core details</h2>
      <dl class="record-facts" id="coreFacts"></dl>
    </section>

    <section class="record-section" id="notesSection" style="margin-top:18px;" hidden>
      <h2>Notes / Reason</h2>
      <p class="record-notes" id="notesText"></p>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading"><h2 tabindex="-1">Record progress</h2></div>
      <ol class="record-progress" id="recordProgress"></ol>
      <p class="notice">Instalment status is updated automatically when a linked payment is approved in Payments and receipts.</p>
    </section>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const installmentId = <?= (int) $installmentId ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const user = KV.getUser() || {};
  const todayIso = new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Dar_es_Salaam' }).format(new Date());

  if ((user.roleSlug || '') === 'driver') {
    $('#editBtn, #recordPaymentBtn').prop('hidden', true);
    $('.ops-content .main > .panel').html('<div class="driver-detail-top"><a class="inline" href="list.php">← All instalments</a><span id="driverLeaseLabel"></span></div><h2 id="driverInstTitle">Instalment details</h2><p class="muted">Your payments are applied to the oldest due instalment first. Each checkout pays one full daily instalment.</p><div class="driver-installment-summary" id="driverViewSummary"></div><nav class="driver-installment-tabs" aria-label="Instalment status"><button type="button" class="current" data-driver-tab="due">Overdue + due today</button><button type="button" data-driver-tab="paid">Completed</button><button type="button" data-driver-tab="upcoming">Upcoming</button></nav><div id="driverInstallmentDetailList"></div>');
    $.when(
      $.ajax({ url: apiBase + '/driver/installments', method: 'GET', dataType: 'json', headers: authHeaders }),
      $.ajax({ url: apiBase + '/driver/dashboard', method: 'GET', dataType: 'json', headers: authHeaders })
    ).done(function (instRes, dashRes) {
      const rows = instRes?.[0]?.data || [];
      const dash = dashRes?.[0]?.data || {};
      const focusId = new URLSearchParams(location.search).get('focus');
      const groups = { due: [], paid: [], upcoming: [] };
      rows.forEach(function (row) {
        const dueDate = String(row.due_date || '').slice(0, 10);
        const status = String(row.status || '').toLowerCase();
        if (status === 'paid') groups.paid.push(row);
        else if (dueDate > todayIso) groups.upcoming.push(row);
        else groups.due.push(row);
      });
      function money(value) { return 'TZS ' + Number(value || 0).toLocaleString(); }
      function total(items) { return items.reduce(function (sum, row) { return sum + Number(row.amount || 0); }, 0); }
      $('#driverViewSummary').html([
        ['Overdue', dash.arrears, 'overdue'], ['Due today', dash.due_today, 'today'], ['Total to pay now', dash.amount_due, 'pay-now'], ['Remaining balance', dash.remaining_balance, 'balance']
      ].map(function (card) { return '<div class="driver-installment-stat ' + card[2] + '"><span>' + card[0] + '</span><strong>' + money(card[1]) + '</strong></div>'; }).join(''));
      $('#driverLeaseLabel').text(dash.lease?.lease_number ? 'Lease ' + dash.lease.lease_number : '');
      const rowHtml = function (row) {
        const due = String(row.due_date || '').slice(0, 10);
        const overdue = row.status !== 'paid' && due < todayIso;
        const isPaid = row.status === 'paid';
        const badge = isPaid ? 'Completed' : (overdue ? 'Overdue' : (due === todayIso ? 'Due today' : 'Upcoming'));
        const canPay = !!row.can_pay && !isPaid;
        const outstanding = row.amount_remaining != null ? row.amount_remaining : row.amount;
        return '<article class="driver-installment-detail' + (String(row.id) === focusId ? ' is-focused' : '') + '"><div><span class="badge ' + (overdue ? 'warn' : '') + '">' + badge + '</span><h3>Instalment ' + esc(String(row.installment_number || '')) + '</h3><p class="muted">Due ' + esc(KV.formatDate(due)) + (Number(row.paid_amount || 0) > 0 && !isPaid ? ' · Part paid ' + esc(money(row.paid_amount)) : '') + (isPaid && row.paid_at ? ' · Paid ' + esc(KV.formatDate(String(row.paid_at).slice(0, 10))) : '') + '</p></div><strong>' + esc(money(outstanding)) + '</strong>' + (canPay ? '<a class="driver-pay-button" href="../payments/new.php?installment_id=' + encodeURIComponent(row.id) + '&amount=' + encodeURIComponent(outstanding) + '">Pay instalment</a>' : (!isPaid && due <= todayIso ? '<span class="muted driver-pay-note">Pay the oldest due first</span>' : '')) + '</article>';
      };
      function render(tab) {
        const items = groups[tab] || [];
        $('#driverInstallmentDetailList').html(items.length ? items.map(rowHtml).join('') : '<div class="driver-empty-state">No instalments in this section.</div>');
        if (tab === 'due' && total(groups.due) > 0) {
          $('#driverInstallmentDetailList').prepend('<div class="driver-catchup-note"><strong>' + esc(money(total(groups.due))) + ' due now</strong><span>Pay each instalment in order. After each confirmed payment, return here to see what remains.</span></div>');
        }
      }
      $('[data-driver-tab]').on('click', function () {
        $('[data-driver-tab]').removeClass('current');
        $(this).addClass('current');
        render(this.dataset.driverTab);
      });
      const requestedTab = new URLSearchParams(location.search).get('tab');
      const startTab = ['due', 'paid', 'upcoming'].includes(requestedTab) ? requestedTab : 'due';
      $('[data-driver-tab="' + startTab + '"]').addClass('current').siblings().removeClass('current');
      render(startTab);
    }).fail(function (xhr) {
      $('#driverInstallmentDetailList').html('<p class="notice danger">' + esc(KV.errorMessage(xhr, 'Could not load your instalments.')) + '</p>');
    });
    return;
  }

  function fact(label, val, isLong) {
    return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function normStatus(row) {
    const st = String(row.status || 'due').toLowerCase();
    if (st === 'paid') return 'paid';
    if (st === 'due' && row.due_date && String(row.due_date).slice(0, 10) < todayIso) return 'overdue';
    return 'open';
  }

  function renderRecord(d) {
    const st = normStatus(d);
    const badgeCls = st === 'paid' ? '' : 'warn';
    const stLabel = st.charAt(0).toUpperCase() + st.slice(1);
    const code = d.code || ('INS-' + String(d.id).padStart(6, '0'));
    const leaseId = d.lease_id || d.lease?.id || '';

    $('.ops-heading h1').text(d.name || code);
    document.title = (d.name || code) + ' · KasiEV';
    $('#recordCode').text(code);
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(stLabel);
    $('#editBtn').prop('hidden', st === 'paid');
    if (st !== 'paid' && leaseId) {
      $('#recordPaymentBtn').attr('href', '../payments/new.php?lease_id=' + encodeURIComponent(leaseId) + '&amount=' + encodeURIComponent(d.amount || '')).prop('hidden', false);
    }

    const driverName = d.lease?.driver?.user?.name || '';
    const vehicleReg = d.lease?.vehicle?.registration_number || '';

    $('#coreFacts').html([
      fact('Name', d.name),
      fact('Lease agreement', d.lease?.lease_number || (leaseId ? ('#' + leaseId) : '')),
      fact('Driver', driverName),
      fact('Vehicle', vehicleReg),
      fact('Instalment number', d.installment_number != null ? String(d.installment_number) : ''),
      fact('Amount (TZS)', d.amount != null ? ('TZS ' + Number(d.amount).toLocaleString()) : ''),
      fact('Due date', d.due_date ? KV.formatDate(String(d.due_date).slice(0, 10)) : ''),
      fact('Expected date', d.expected_date ? KV.formatDate(String(d.expected_date).slice(0, 10)) : ''),
      fact('Paid at', d.paid_at ? KV.formatDate(String(d.paid_at).slice(0, 10)) : '')
    ].join(''));

    if (d.notes) {
      $('#notesSection').removeAttr('hidden');
      $('#notesText').text(d.notes);
    } else {
      $('#notesSection').attr('hidden', true);
    }

    const flow = ['open', 'overdue', 'paid'];
    const labels = { open: 'Open', overdue: 'Overdue', paid: 'Paid' };
    const idx = flow.indexOf(st);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = st === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
    }).join(''));
  }

  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  if (!installmentId) return;
  $.ajax({
    url: apiBase + '/workspace/installments/' + installmentId,
    method: 'GET',
    dataType: 'json',
    headers: authHeaders
  }).done(function (res) {
    if (res && res.data) renderRecord(res.data);
  }).fail(function (xhr) {
    $('#recordStatusBadge').text('Error');
    KV.notify(KV.errorMessage(xhr, 'Failed to load instalment record.'), 'warning');
  });
});
</script>
</body>
</html>
