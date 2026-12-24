<?php
$base        = '../../';
$title       = 'Dashboard';
$activePage  = 'dashboard';
$isDashboard = true;
$actionsHtml = '<a class="light-action" id="dashPrimaryAction" href="../agents/new.php" hidden>＋ New · Agents</a>';

$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

include '../../includes/workspace-start.php';
?>

<script>
(function () {
  try {
    const user = JSON.parse(localStorage.getItem((window.KV_CONFIG || {}).userKey || 'kasiev-user') || 'null');
    const roleSlugs = [user?.roleSlug];
    (Array.isArray(user?.memberships) ? user.memberships : []).forEach(function (membership) {
      (Array.isArray(membership.roles) ? membership.roles : []).forEach(function (role) {
        roleSlugs.push(role.slug);
      });
    });
    const isAgencyDashboard = roleSlugs.includes('agent-admin-owner')
      || (Array.isArray(user?.memberships) && user.memberships.some(function (membership) {
        return Number(membership.agency_id || 0) > 0;
      }) && !roleSlugs.includes('superadmin') && !roleSlugs.includes('support-officer') && !roleSlugs.includes('driver'));
    if (isAgencyDashboard) {
      document.getElementById('workspace-main')?.classList.add('agency-dashboard');
    }
  } catch (error) {
    // Dashboard role is also resolved by the API after load.
  }
})();
</script>

<div class="ops-stats" id="dashStats">
  <a class="ops-stat" href="../agents/list.php">
    <span class="stat-icon" aria-hidden="true">◈</span>
    <span class="stat-label">Agents</span>
    <strong>—</strong>
  </a>
  <a class="ops-stat" href="../vehicles/list.php">
    <span class="stat-icon" aria-hidden="true">⌖</span>
    <span class="stat-label">Vehicles</span>
    <strong>—</strong>
  </a>
  <a class="ops-stat" href="../drivers/list.php">
    <span class="stat-icon" aria-hidden="true">◉</span>
    <span class="stat-label">Drivers</span>
    <strong>—</strong>
  </a>
  <a class="ops-stat" href="../payments/list.php">
    <span class="stat-icon" aria-hidden="true">▰</span>
    <span class="stat-label">Confirmed collections</span>
    <strong>—</strong>
  </a>
</div>

<script>
(function () {
  const main = document.getElementById('workspace-main');
  if (!main?.classList.contains('agency-dashboard')) return;
  const cards = document.querySelectorAll('#dashStats .ops-stat');
  const agencyStats = [
    ['Active leases', '../agreements/list.php'],
    ['Vehicles', '../vehicles/list.php'],
    ['Drivers', '../drivers/list.php'],
    ['Confirmed collections', '../payments/list.php']
  ];
  cards.forEach(function (card, index) {
    if (!agencyStats[index]) return;
    card.href = agencyStats[index][1];
    const label = card.querySelector('.stat-label');
    if (label) label.textContent = agencyStats[index][0];
  });
})();
</script>

<div class="ops-overview">
  <section class="panel agent-queue-strip" id="agentAdminQueueStrip">
    <div class="ops-card-head"><h2>Needs attention</h2><span>Agency work queue</span></div>
    <div class="agent-activity-list" id="agentAdminQueueItems"><p class="muted">Loading work queue...</p></div>
  </section>

  <section class="panel trend-panel">
    <div class="ops-card-head">
      <h2 id="trendTitle">Collections trend</h2>
      <span>12 months</span>
    </div>
    <strong class="trend-total" id="trendTotal">TZS 0</strong>
    <div class="ops-trend" id="dashTrend" role="img" aria-label="Collections trend over 12 months">
      <?php foreach ($months as $m): ?>
        <div class="trend-point">
          <i style="--bar-height:2%" title="<?= htmlspecialchars($m) ?> · TZS 0"></i>
          <span><?= htmlspecialchars($m) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel queue-panel" id="dashQueue">
    <div id="dashQueueContent">
      <h2>Needs attention</h2>
      <p class="muted" style="margin:8px 0 0;">Loading...</p>
    </div>
    <div id="agentRecentActivity">
      <h2>Recent activity</h2>
      <div class="agent-activity-list" id="agentRecentActivityList">
        <p class="muted">Loading activity...</p>
      </div>
    </div>
  </section>

  <section class="panel agent-summary-panel" id="overdueDriversPanel">
    <div class="ops-card-head"><h2>Most overdue drivers</h2></div>
    <div class="agent-mini-table-wrap"><table class="agent-mini-table"><thead><tr><th>Driver</th><th class="number-cell">Late count</th><th class="number-cell">Owed</th></tr></thead><tbody id="overdueDriversBody"><tr><td colspan="3" class="muted">Loading...</td></tr></tbody></table></div>
    <small class="agent-panel-note">Count includes current overdue and installments paid late; amount is still unpaid.</small>
  </section>

  <section class="panel agent-summary-panel" id="onTimeDriversPanel">
    <div class="ops-card-head"><h2>On-time payers</h2><a class="inline" href="../drivers/list.php">View all</a></div>
    <div class="agent-mini-table-wrap"><table class="agent-mini-table"><thead><tr><th>Driver</th><th class="number-cell">On-time record</th></tr></thead><tbody id="onTimeDriversBody"><tr><td colspan="2" class="muted">Loading...</td></tr></tbody></table></div>
    <small class="agent-panel-note">Shows drivers with at least 3 paid installments, all paid by the due date.</small>
  </section>

  <section class="panel agent-summary-panel" id="awaitingReviewPanel">
    <div class="ops-card-head"><h2>Needs agent confirmation</h2><a class="inline" href="../payments/list.php?status=awaiting_review">View all</a></div>
    <div class="agent-panel-metrics"><strong id="awaitingReviewCount">0</strong><span>payments</span><strong id="awaitingReviewAmount">TZS 0</strong></div>
    <div class="agent-mini-table-wrap"><table class="agent-mini-table"><thead><tr><th>Driver</th><th>Due</th><th class="number-cell">Amount</th><th>Status</th><th>Action</th></tr></thead><tbody id="awaitingReviewBody"><tr><td colspan="5" class="muted">Loading...</td></tr></tbody></table></div>
  </section>

  <section class="panel agent-summary-panel" id="dueSoonPanel">
    <div class="ops-card-head"><h2>Due today + next 7 days</h2><a class="inline" href="../installments/list.php?status=open">View all</a></div>
    <div class="agent-mini-table-wrap"><table class="agent-mini-table"><thead><tr><th>Driver</th><th>Due date</th><th class="number-cell">Amount</th></tr></thead><tbody id="dueSoonBody"><tr><td colspan="3" class="muted">Loading...</td></tr></tbody></table></div>
  </section>

  <section class="panel agent-summary-panel" id="confirmedTodayPanel">
    <div class="ops-card-head"><h2>Confirmed by agent today</h2><a class="inline" href="../payments/list.php?status=paid">View all</a></div>
    <div class="agent-panel-metrics"><strong id="confirmedTodayCount">0</strong><span>payments</span><strong id="confirmedTodayAmount">TZS 0</strong></div>
    <div class="agent-mini-table-wrap"><table class="agent-mini-table"><thead><tr><th>Driver</th><th class="number-cell">Amount</th><th>Date</th><th>Status</th><th>Action</th></tr></thead><tbody id="confirmedTodayBody"><tr><td colspan="5" class="muted">Loading...</td></tr></tbody></table></div>
  </section>

  <section class="panel agent-summary-panel" id="pendingPaymentsPanel">
    <div class="ops-card-head"><h2>Overdue + due today</h2><a class="inline" href="../installments/list.php">View all</a></div>
    <div class="agent-panel-metrics"><strong id="pendingPaymentCount">0</strong><span id="pendingPaymentLabel">installments</span><strong id="pendingPaymentAmount">TZS 0</strong></div>
    <div class="agent-mini-table-wrap"><table class="agent-mini-table"><thead><tr><th>Driver</th><th class="number-cell">Amount</th><th>Due date</th><th>Status</th><th>Action</th></tr></thead><tbody id="pendingPaymentsBody"><tr><td colspan="5" class="muted">Loading...</td></tr></tbody></table></div>
  </section>
</div>

<section class="panel ops-recent">
  <div class="ops-card-head">
    <h2 id="recentTitle">Recent records · Lease agreements</h2>
    <a class="inline" id="recentViewAll" href="../agreements/list.php">View all</a>
  </div>
  <div class="tablebox aligned-table">
    <table>
      <thead id="dashRecentHead">
        <tr>
          <th>Lease #</th>
          <th>Driver</th>
          <th>Agency</th>
          <th>Vehicle</th>
          <th class="number-cell">Amount</th>
          <th>Start date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="dashRecentBody">
        <tr>
          <td colspan="8" class="muted">Loading records...</td>
        </tr>
      </tbody>
    </table>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + KV.getToken() };
  const esc = KV.escapeHtml;

  function fmtTzs(val) {
    const n = Number(val || 0);
    return 'TZS ' + n.toLocaleString('en-US', { maximumFractionDigits: 0 });
  }

  function renderStats(cards) {
    const html = cards.map(function (c) {
      return '<a class="ops-stat" href="' + esc(c.href) + '">'
        + '<span class="stat-icon" aria-hidden="true">' + c.icon + '</span>'
        + '<span class="stat-label">' + esc(c.label) + '</span>'
        + '<strong>' + esc(String(c.value)) + '</strong>'
        + '</a>';
    }).join('');
    $('#dashStats').html(html);
  }

  function renderTrend(points, title, isCount) {
    if (title) $('#trendTitle').text(title);
    const list = Array.isArray(points) && points.length ? points : [];
    const total = list.reduce(function (sum, p) { return sum + Number(p.amount || 0); }, 0);
    const maxVal = Math.max(1, list.reduce(function (m, p) { return Math.max(m, Number(p.amount || 0)); }, 0));
    $('#trendTotal').text(isCount ? (total.toLocaleString('en-US') + ' tickets') : fmtTzs(total));
    if (!list.length) return;
    const html = list.map(function (p) {
      const amt = Number(p.amount || 0);
      const height = Math.max(2, Math.round((amt / maxVal) * 100));
      const tip = (p.month || '') + ' · ' + (isCount ? (amt + ' tickets') : fmtTzs(amt));
      return '<div class="trend-point">'
        + '<i style="--bar-height:' + height + '%" title="' + esc(tip) + '"></i>'
        + '<span>' + esc(p.month || '') + '</span>'
        + '</div>';
    }).join('');
    $('#dashTrend').html(html);
  }

  function renderQueue(items) {
    let html = '<h2>Needs attention</h2>';
    if (!items.length) {
      html += '<p class="muted" style="margin:8px 0 0;">All caught up.</p>';
    } else {
      html += items.map(function (item) {
        return '<button type="button" class="queue-row" onclick="location.href=\'' + esc(item.href) + '\'">'
          + '<span>' + esc(item.label) + ' <small>' + esc(item.status) + '</small></span>'
          + '<strong>' + esc(String(item.count)) + '</strong>'
          + '</button>';
      }).join('');
    }
    $('#dashQueue').html(html);
  }

  function renderRecentLeases(rows) {
    if (!rows || !rows.length) {
      $('#dashRecentBody').html('<tr><td colspan="8" class="muted">No lease agreements found.</td></tr>');
      return;
    }
    const html = rows.map(function (row) {
      const status = String(row.status || 'active');
      const badgeCls = status === 'terminated' || status === 'rejected' ? 'fail' : (status === 'pending' || status === 'draft' ? 'warn' : '');
      return '<tr>'
        + '<td class="ref-cell"><strong class="record-name">' + esc(row.code || ('LE-' + String(row.id).padStart(6, '0'))) + '</strong></td>'
        + '<td>' + esc(row.driver || '—') + '</td>'
        + '<td>' + esc(row.agency || '—') + '</td>'
        + '<td>' + esc(row.vehicle || '—') + '</td>'
        + '<td class="number-cell">' + esc(fmtTzs(row.amount)) + '</td>'
        + '<td class="date-cell">' + esc(row.start_date ? KV.formatDate(row.start_date) : '—') + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeCls + '">' + esc(status) + '</span></td>'
        + '<td class="actions"><a class="row-open" href="../agreements/view.php?id=' + encodeURIComponent(row.id) + '">Open</a></td>'
        + '</tr>';
    }).join('');
    $('#dashRecentBody').html(html);
  }

  function renderRecentTickets(rows) {
    $('#recentTitle').text('Recent records · Support tickets');
    $('#recentViewAll').attr('href', '../support/list.php');
    $('#dashRecentHead').html(
      '<tr>'
      + '<th>Code</th>'
      + '<th>Subject</th>'
      + '<th>Agency</th>'
      + '<th>Priority</th>'
      + '<th>Assignee</th>'
      + '<th>Due date</th>'
      + '<th>Status</th>'
      + '<th>Actions</th>'
      + '</tr>'
    );
    if (!rows || !rows.length) {
      $('#dashRecentBody').html('<tr><td colspan="8" class="muted">No support tickets found.</td></tr>');
      return;
    }
    const html = rows.map(function (row) {
      const status = String(row.status || 'open');
      const badgeCls = status === 'open' || status === 'in_progress' ? 'warn' : '';
      return '<tr>'
        + '<td class="ref-cell"><strong class="record-name">' + esc(row.code || ('SUP-' + String(row.id).padStart(6, '0'))) + '</strong></td>'
        + '<td>' + esc(row.name || '—') + '</td>'
        + '<td>' + esc(row.agency || '—') + '</td>'
        + '<td>' + esc(KV.cleanLabel(row.priority) || 'Normal') + '</td>'
        + '<td>' + esc(row.assignee || 'Unassigned') + '</td>'
        + '<td class="date-cell">' + esc(row.due_date ? KV.formatDate(row.due_date) : '—') + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeCls + '">' + esc(KV.cleanLabel(status)) + '</span></td>'
        + '<td class="actions"><a class="row-open" href="../support/view.php?id=' + encodeURIComponent(row.id) + '">Open</a></td>'
        + '</tr>';
    }).join('');
    $('#dashRecentBody').html(html);
  }

  function renderAgentDashboard(data, workspace) {
    $('.ops-dashboard').addClass('agency-dashboard');
    const panels = data || {};
    const queue = (workspace && workspace.agent_admin_queue) || {};
    const applications = (workspace && workspace.applications_awaiting_review) || {};
    const drivers = (workspace && workspace.drivers) || {};
    const queueItems = [
      { label: 'Payments awaiting review', detail: 'Driver submissions need confirmation', icon: '✓', count: queue.payments_awaiting_review || 0, href: '../payments/list.php?status=awaiting_review' },
      { label: 'Overdue installments', detail: 'Installments past their due date', icon: '!', count: queue.overdue_installments || 0, href: '../installments/list.php?status=overdue' },
      { label: 'Unassigned arrears', detail: 'Cases need a collector', icon: '↗', count: queue.unassigned_arrears || 0, href: '../arrears/list.php?status=open&assignment=unassigned' },
      { label: 'Collector follow-ups due', detail: 'Follow-ups due today or earlier', icon: '↗', count: queue.collector_follow_ups_due || 0, href: '../arrears/list.php?status=assigned&follow_up=due' },
      { label: 'Open support items', detail: 'Tickets still need attention', icon: '◌', count: queue.open_support_items || 0, href: '../support/list.php?status=open' },
      { label: 'Driver applications', detail: 'Applications awaiting review', icon: '+', count: applications.drivers || 0, href: '../drivers/list.php?status=review' },
      { label: 'Awaiting verification', detail: 'Driver records need verification', icon: '✓', count: drivers.awaiting_verification || 0, href: '../drivers/list.php?verification=pending' }
    ].filter(function (item) { return Number(item.count) > 0; });
    $('#agentAdminQueueItems').html(queueItems.length ? queueItems.map(function (item) {
      return '<a class="agent-activity-item agent-queue-activity-item" href="' + item.href + '">'
        + '<span class="agent-activity-mark" aria-hidden="true">' + esc(item.icon) + '</span>'
        + '<span class="agent-activity-copy"><strong>' + esc(item.label) + '</strong><small>' + esc(item.detail) + '</small></span>'
        + '<span class="agent-queue-count">' + esc(String(item.count)) + '</span></a>';
    }).join('') : '<p class="muted">No outstanding agency tasks.</p>');

    const overdueDrivers = panels.overdue_drivers || [];
    $('#overdueDriversBody').html(overdueDrivers.length ? overdueDrivers.map(function (row) {
      return '<tr><td><a class="agent-table-link" href="../drivers/view.php?id=' + encodeURIComponent(row.driver_id) + '">' + esc(row.driver_name) + '</a></td>'
        + '<td class="number-cell">' + esc(String(row.overdue_count)) + '</td>'
        + '<td class="number-cell">' + esc(fmtTzs(row.overdue_amount)) + '</td></tr>';
    }).join('') : '<tr><td colspan="3" class="muted">No overdue installments.</td></tr>');

    const onTimeDrivers = panels.on_time_drivers || [];
    $('#onTimeDriversBody').html(onTimeDrivers.length ? onTimeDrivers.map(function (row) {
      return '<tr><td><a class="agent-table-link" href="../drivers/view.php?id=' + encodeURIComponent(row.driver_id) + '">' + esc(row.driver_name) + '</a></td>'
        + '<td class="number-cell">' + esc(String(row.on_time_count)) + '/' + esc(String(row.paid_count)) + ' · ' + esc(String(row.on_time_percentage)) + '%</td></tr>';
    }).join('') : '<tr><td colspan="2" class="muted">No drivers have 3 completed installments yet.</td></tr>');

    function paymentRows(rows, target, showReview) {
      const list = rows || [];
      const emptyMessage = showReview ? 'No payments awaiting review.' : (target === '#pendingPaymentsBody' ? 'No pending payments.' : 'No payments confirmed today.');
      $(target).html(list.length ? list.map(function (row) {
        const date = row.date ? KV.formatDate(String(row.date).slice(0, 10)) : '—';
        const dueDate = row.due_date ? KV.formatDate(row.due_date) : '—';
        const dueStatus = row.due_status === 'overdue'
          ? '<span class="agent-due-badge is-overdue">Overdue</span>'
          : '<span class="agent-due-badge">Due today</span>';
        const action = showReview
          ? '<button type="button" class="agent-review-link" data-confirm-payment="' + encodeURIComponent(row.id) + '">Approve</button><a class="agent-review-details" href="../payments/view.php?id=' + encodeURIComponent(row.id) + '">Details</a>'
          : '<a class="agent-table-link" href="../payments/view.php?id=' + encodeURIComponent(row.id) + '">Open</a>';
        const statusLabel = showReview ? 'Awaiting review' : (target === '#confirmedTodayBody' ? 'Paid' : 'Pending');
        const statusClass = showReview || target === '#pendingPaymentsBody' ? 'is-pending' : 'is-paid';
        return '<tr><td><a class="agent-table-link" href="../payments/view.php?id=' + encodeURIComponent(row.id) + '">' + esc(row.driver_name || 'Driver') + '</a></td>'
          + (showReview ? '<td class="date-cell">' + esc(dueDate) + ' ' + dueStatus + '</td>' : '')
          + '<td class="number-cell">' + esc(fmtTzs(row.amount)) + '</td>'
          + (showReview ? '' : '<td class="date-cell">' + esc(date) + '</td>')
          + '<td><span class="agent-due-badge ' + statusClass + '">' + esc(statusLabel) + '</span></td>'
          + '<td class="agent-payment-action">' + action + '</td>'
          + '</tr>';
      }).join('') : '<tr><td colspan="5" class="muted">' + esc(emptyMessage) + '</td></tr>');
    }

    const awaitingReview = panels.awaiting_review || {};
    $('#awaitingReviewCount').text(Number(awaitingReview.count || 0).toLocaleString());
    $('#awaitingReviewAmount').text(fmtTzs(awaitingReview.amount));
    paymentRows(awaitingReview.items, '#awaitingReviewBody', true);

    const dueSoon = panels.due_soon || [];
    $('#dueSoonBody').html(dueSoon.length ? dueSoon.map(function (row) {
      return '<tr><td><a class="agent-table-link" href="../installments/view.php?id=' + encodeURIComponent(row.id) + '">' + esc(row.driver_name) + '</a></td>'
        + '<td class="date-cell">' + esc(KV.formatDate(row.due_date)) + '</td>'
        + '<td class="number-cell">' + esc(fmtTzs(row.amount)) + '</td></tr>';
    }).join('') : '<tr><td colspan="3" class="muted">No installments due in the next 7 days.</td></tr>');

    const confirmedToday = panels.confirmed_today || {};
    $('#confirmedTodayCount').text(Number(confirmedToday.count || 0).toLocaleString());
    $('#confirmedTodayAmount').text(fmtTzs(confirmedToday.amount));
    paymentRows(confirmedToday.items, '#confirmedTodayBody', false);

    const pendingPayments = panels.pending_payments || {};
    $('#pendingPaymentCount').text(Number(pendingPayments.count || 0).toLocaleString());
    $('#pendingPaymentAmount').text(fmtTzs(pendingPayments.amount));
    const dueInstallments = pendingPayments.items || [];
    $('#pendingPaymentsBody').html(dueInstallments.length ? dueInstallments.map(function (row) {
      const isOverdue = row.due_status === 'overdue';
      const statusLabel = isOverdue ? 'Overdue' : 'Due today';
      const statusClass = isOverdue ? 'is-overdue' : '';
      return '<tr><td><a class="agent-table-link" href="../drivers/view.php?id=' + encodeURIComponent(row.driver_id) + '">' + esc(row.driver_name || 'Driver') + '</a></td>'
        + '<td class="number-cell">' + esc(fmtTzs(row.amount)) + '</td>'
        + '<td class="date-cell">' + esc(row.due_date ? KV.formatDate(row.due_date) : '—') + '</td>'
        + '<td><span class="agent-due-badge ' + statusClass + '">' + statusLabel + '</span></td>'
        + '<td class="agent-payment-action"><a class="agent-table-link" href="../installments/view.php?id=' + encodeURIComponent(row.id) + '">Open</a></td></tr>';
    }).join('') : '<tr><td colspan="5" class="muted">No overdue or due-today installments.</td></tr>');

    const activity = panels.recent_activity || [];
    $('#agentRecentActivityList').html(activity.length ? activity.map(function (item) {
      const target = item.type === 'payment' ? '../payments/view.php?id=' : (item.type === 'arrears' ? '../arrears/view.php?id=' : '../support/view.php?id=');
      const date = item.occurred_at ? KV.formatDate(String(item.occurred_at).slice(0, 10)) : '—';
      return '<a class="agent-activity-item" href="' + target + encodeURIComponent(item.id) + '">'
        + '<span class="agent-activity-mark" aria-hidden="true">' + (item.type === 'payment' ? '✓' : (item.type === 'arrears' ? '↗' : '◌')) + '</span>'
        + '<span class="agent-activity-copy"><strong>' + esc(item.label) + '</strong><small>' + esc(item.detail) + '</small></span>'
        + '<time>' + esc(date) + '</time></a>';
    }).join('') : '<p class="muted">No recent payment, assignment, or ticket updates.</p>');
  }

  $(document).on('click', '[data-confirm-payment]', function () {
    const $button = $(this);
    const paymentId = Number($button.attr('data-confirm-payment'));
    if (!paymentId || $button.prop('disabled')) return;
    $button.prop('disabled', true).text('Approving...');
    $.ajax({
      url: apiBase + '/workspace/payments/' + paymentId + '/status',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ action: 'approve' })
    }).done(function (res) {
      KV.notify(res?.message || 'Payment confirmed.', 'success');
      loadWorkspaceDashboard();
    }).fail(function (xhr) {
      KV.notify(KV.errorMessage(xhr, 'Could not confirm this payment.'), 'warning');
      $button.prop('disabled', false).text('Approve');
    });
  });

  function loadWorkspaceDashboard() {
    $.ajax({
      url: apiBase + '/workspace/dashboard',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const d = (res && res.data) || {};
      const isAgency = d.scope === 'agency';
      const isSupport = d.scope === 'support';

      if (isSupport) {
        const s = d.support_stats || {};
        $('#dashPrimaryAction').removeAttr('hidden').attr('href', '../support/new.php').text('＋ New · Support ticket');
        renderStats([
          { label: 'Open tickets', value: s.open_tickets != null ? s.open_tickets : 0, icon: '◈', href: '../support/list.php?status=open' },
          { label: 'Assigned to me', value: s.assigned_to_me != null ? s.assigned_to_me : 0, icon: '⌖', href: '../support/list.php' },
          { label: 'High / Urgent', value: s.high_priority != null ? s.high_priority : 0, icon: '◉', href: '../support/list.php?priority=high' },
          { label: 'Closed tickets', value: s.closed_total != null ? s.closed_total : 0, icon: '▰', href: '../support/list.php?status=closed' }
        ]);
        renderQueue([
          { label: 'Unassigned tickets', status: 'open', count: s.unassigned_tickets || 0, href: '../support/list.php?status=open' },
          { label: 'Driver support requests', status: 'open', count: s.open_driver_requests || 0, href: '../support/list.php' },
          { label: 'High / Urgent tickets', status: 'priority', count: s.high_priority || 0, href: '../support/list.php?priority=high' }
        ]);
        renderTrend(d.monthly_trend || [], 'Support tickets trend', true);
        renderRecentTickets(d.recent_tickets || []);
        return;
      }

      if (!isAgency && (typeof KV.isSuperadmin === 'function' ? KV.isSuperadmin() : true)) {
        $('#dashPrimaryAction').removeAttr('hidden').attr('href', '../agents/new.php').text('＋ New · Agents');
      } else if (isAgency) {
        $('#dashPrimaryAction').removeAttr('hidden').attr('href', '../drivers/new.php').text('＋ New · Drivers');
      }

      if (isAgency) {
        renderAgentDashboard(d.agent_dashboard || {}, d);
        renderStats([
          { label: 'Active leases', value: d.active_leases != null ? d.active_leases : 0, icon: '◈', href: '../agreements/list.php' },
          { label: 'Vehicles', value: (d.vehicles && d.vehicles.total) || 0, icon: '⌖', href: '../vehicles/list.php' },
          { label: 'Drivers', value: (d.drivers && d.drivers.total) || 0, icon: '◉', href: '../drivers/list.php' },
          { label: 'Confirmed collections', value: fmtTzs(d.confirmed_collections_total), icon: '▰', href: '../payments/list.php' }
        ]);
      } else {
        renderStats([
          { label: 'Agents', value: (d.agencies && d.agencies.total) || 0, icon: '◈', href: '../agents/list.php' },
          { label: 'Vehicles', value: (d.vehicles && d.vehicles.total) || 0, icon: '⌖', href: '../vehicles/list.php' },
          { label: 'Drivers', value: (d.drivers && d.drivers.total) || 0, icon: '◉', href: '../drivers/list.php' },
          { label: 'Confirmed collections', value: fmtTzs(d.confirmed_collections_total), icon: '▰', href: '../payments/list.php' }
        ]);
        renderQueue([
          { label: 'Agent applications', status: 'review', count: (d.applications_awaiting_review && d.applications_awaiting_review.agencies) || 0, href: '../agents/list.php?status=review' },
          { label: 'Driver applications', status: 'review', count: (d.applications_awaiting_review && d.applications_awaiting_review.drivers) || 0, href: '../drivers/list.php?status=review' },
          { label: 'Vehicle quotations', status: 'draft', count: d.quotations_draft || 0, href: '../quotes/list.php?status=draft' },
          { label: 'Missed installments', status: 'overdue', count: (d.installments && d.installments.overdue_count) || 0, href: '../installments/list.php?status=overdue' }
        ]);
      }

      renderTrend(d.monthly_trend || [], 'Collections trend', false);
      renderRecentLeases(d.recent_leases || []);
    }).fail(function (xhr) {
      const errorMessage = KV.errorMessage(xhr, 'Failed to load dashboard.');
      const errorText = esc(errorMessage);
      $('#dashRecentBody').html('<tr><td colspan="8" class="muted">' + errorText + '</td></tr>');
      $('#awaitingReviewBody, #confirmedTodayBody, #pendingPaymentsBody').html('<tr><td colspan="5" class="muted">' + errorText + '</td></tr>');
      $('#overdueDriversBody').html('<tr><td colspan="3" class="muted">' + errorText + '</td></tr>');
      $('#onTimeDriversBody').html('<tr><td colspan="2" class="muted">' + errorText + '</td></tr>');
      $('#dueSoonBody').html('<tr><td colspan="3" class="muted">' + errorText + '</td></tr>');
      $('#agentAdminQueueItems').html('<span class="agent-queue-empty">' + errorText + '</span>');
      $('#agentRecentActivityList').html('<p class="muted">' + errorText + '</p>');
      KV.notify(errorMessage, 'warning');
      renderQueue([]);
    });
  }

  function loadDriverDashboard() {
    $('#dashPrimaryAction').removeAttr('hidden').attr('href', '../installments/list.php').text('View payment plan').addClass('driver-dashboard-pay');

    $.ajax({
      url: apiBase + '/driver/dashboard',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const d = (res && res.data) || {};
      const lease = d.lease;
      const driver = d.driver || {};

      renderStats([
        { label: 'Total to pay now', value: fmtTzs(d.amount_due), icon: '◈', href: '../installments/list.php' },
        { label: 'Due today', value: fmtTzs(d.due_today), icon: '⌖', href: '../installments/list.php' },
        { label: 'Overdue', value: fmtTzs(d.arrears), icon: '◉', href: '../installments/list.php?status=overdue' },
        { label: 'Remaining balance', value: fmtTzs(d.remaining_balance), icon: '▰', href: '../agreements/list.php' }
      ]);

      $.ajax({ url: apiBase + '/driver/installments', method: 'GET', dataType: 'json', headers: authHeaders }).done(function (installmentResponse) {
        const firstDue = (installmentResponse?.data || []).find(function (item) { return item.can_pay; });
        if (firstDue) {
          $('#dashPrimaryAction').attr('href', '../payments/new.php?installment_id=' + encodeURIComponent(firstDue.id) + '&amount=' + encodeURIComponent(d.amount_due || firstDue.amount_remaining || firstDue.amount || '')).text('Pay due amount · ' + fmtTzs(d.amount_due || firstDue.amount_remaining || firstDue.amount));
        } else {
          $('#dashPrimaryAction').attr('href', '../installments/view.php?driver=1').text('View payment plan');
        }
      });

      renderQueue([
        { label: 'Completed instalments', status: 'progress', count: (d.paid_installments || 0) + '/' + (d.installment_count || 0), href: '../installments/view.php?driver=1' },
        { label: 'Next due date', status: 'schedule', count: d.next_due_date ? KV.formatDate(d.next_due_date) : '—', href: '../installments/list.php' }
      ]);

      if (lease) {
        const vehicle = lease.vehicle
          ? ((lease.vehicle.registration_number || '') + (lease.vehicle.model ? ' · ' + lease.vehicle.model : ''))
          : '—';
        renderRecentLeases([{
          id: lease.id,
          lease_number: lease.lease_number,
          driver: driver.name || '—',
          agency: (driver.agency && driver.agency.name) || '—',
          vehicle: vehicle,
          amount: lease.total_amount,
          start_date: lease.start_date || lease.agreement_date,
          status: lease.status || 'active'
        }]);
      } else {
        renderRecentLeases([]);
      }
    }).fail(function (xhr) {
      $('#dashRecentBody').html('<tr><td colspan="8" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load driver dashboard.')) + '</td></tr>');
      renderQueue([]);
    });

    $.ajax({
      url: apiBase + '/driver/payments',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const payments = (res && res.data) || [];
      const now = new Date();
      const buckets = [];
      for (let i = 11; i >= 0; i--) {
        const dt = new Date(now.getFullYear(), now.getMonth() - i, 1);
        buckets.push({
          key: dt.getFullYear() + '-' + String(dt.getMonth() + 1).padStart(2, '0'),
          month: dt.toLocaleString('en-US', { month: 'short' }),
          amount: 0
        });
      }
      payments.forEach(function (p) {
        if (p.status !== 'paid' && p.status !== 'received') return;
        const dStr = String(p.payment_date || p.reviewed_at || p.created_at || '').slice(0, 7);
        const b = buckets.find(function (x) { return x.key === dStr; });
        if (b) b.amount += Number(p.amount || 0);
      });
      renderTrend(buckets, 'Payments trend');
    });
  }

  if (typeof KV.isDriver === 'function' && KV.isDriver()) {
    loadDriverDashboard();
  } else {
    loadWorkspaceDashboard();
  }
});
</script>
</body>
</html>
