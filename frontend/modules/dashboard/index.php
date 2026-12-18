<?php
$base        = '../../';
$title       = 'Dashboard';
$activePage  = 'dashboard';
$isDashboard = true;
$actionsHtml = '<a class="light-action" id="dashPrimaryAction" href="../agents/new.php" hidden>＋ New · Agents</a>';

$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

include '../../includes/workspace-start.php';
?>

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

<div class="ops-overview">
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
    <h2>Needs attention</h2>
    <p class="muted" style="margin:8px 0 0;">Loading...</p>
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
        + '<td class="ref-cell"><strong class="record-name">' + esc(row.lease_number || row.lease_no || ('LEASE-' + row.id)) + '</strong></td>'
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
        + '<td class="ref-cell"><strong class="record-name">' + esc(row.code || ('SUP-' + row.id)) + '</strong></td>'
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
        renderStats([
          { label: 'Active leases', value: d.active_leases != null ? d.active_leases : 0, icon: '◈', href: '../agreements/list.php' },
          { label: 'Vehicles', value: (d.vehicles && d.vehicles.total) || 0, icon: '⌖', href: '../vehicles/list.php' },
          { label: 'Drivers', value: (d.drivers && d.drivers.total) || 0, icon: '◉', href: '../drivers/list.php' },
          { label: 'Confirmed collections', value: fmtTzs(d.confirmed_collections_total), icon: '▰', href: '../payments/list.php' }
        ]);
        renderQueue([
          { label: 'Driver applications', status: 'review', count: (d.applications_awaiting_review && d.applications_awaiting_review.drivers) || 0, href: '../drivers/list.php?status=review' },
          { label: 'Awaiting verification', status: 'pending', count: (d.drivers && d.drivers.awaiting_verification) || 0, href: '../drivers/list.php?verification=pending' },
          { label: 'Open support tickets', status: 'open', count: d.open_support_requests || 0, href: '../support/list.php' },
          { label: 'Missed installments', status: 'overdue', count: (d.installments && d.installments.overdue_count) || 0, href: '../installments/list.php?status=overdue' }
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
      $('#dashRecentBody').html('<tr><td colspan="8" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load dashboard.')) + '</td></tr>');
      renderQueue([]);
    });
  }

  function loadDriverDashboard() {
    $('#dashPrimaryAction').removeAttr('hidden').attr('href', '../installments/list.php').text('Pay due amount');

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
        { label: 'Amount due', value: fmtTzs(d.amount_due), icon: '◈', href: '../installments/list.php' },
        { label: 'Due today', value: fmtTzs(d.due_today), icon: '⌖', href: '../installments/list.php' },
        { label: 'Arrears', value: fmtTzs(d.arrears), icon: '◉', href: '../arrears/list.php' },
        { label: 'Remaining balance', value: fmtTzs(d.remaining_balance), icon: '▰', href: '../agreements/list.php' }
      ]);

      renderQueue([
        { label: 'Paid instalments', status: 'progress', count: (d.paid_installments || 0) + '/' + (d.installment_count || 0), href: '../installments/list.php' },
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
