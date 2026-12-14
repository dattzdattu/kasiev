<?php
$base        = '../../';
$title       = 'Dashboard';
$activePage  = 'dashboard';
$isDashboard = true;
$actionsHtml = '<a class="light-action" href="../agents/new.php">＋ New · Agents</a>';

/* Static demo data (aligned with kasiev DB; replace with GET /api/v1/admin/dashboard on integration) */
$stats = [
    ['label' => 'Agents',                'value' => '2',         'icon' => '◈', 'href' => '../agents/list.php'],
    ['label' => 'Vehicles',              'value' => '2',         'icon' => '⌖', 'href' => '../vehicles/list.php'],
    ['label' => 'Drivers',               'value' => '1',         'icon' => '◉', 'href' => '../drivers/list.php'],
    ['label' => 'Confirmed collections', 'value' => 'TZS 5,000', 'icon' => '▰', 'href' => '../payments/list.php'],
];

$monthlyTrend = [
    ['month' => 'Jan', 'amount' => 120000],
    ['month' => 'Feb', 'amount' => 185000],
    ['month' => 'Mar', 'amount' => 240000],
    ['month' => 'Apr', 'amount' => 210000],
    ['month' => 'May', 'amount' => 310000],
    ['month' => 'Jun', 'amount' => 295000],
    ['month' => 'Jul', 'amount' => 360000],
    ['month' => 'Aug', 'amount' => 410000],
    ['month' => 'Sep', 'amount' => 390000],
    ['month' => 'Oct', 'amount' => 450000],
    ['month' => 'Nov', 'amount' => 520000],
    ['month' => 'Dec', 'amount' => 5000],
];
$maxTrend = max(1, max(array_column($monthlyTrend, 'amount')));
$totalTrend = array_sum(array_column($monthlyTrend, 'amount'));

$attentionQueue = [
    ['label' => 'Agent applications', 'status' => 'review',   'count' => 1, 'href' => '../agents/list.php?status=review'],
    ['label' => 'Driver applications','status' => 'review',   'count' => 1, 'href' => '../drivers/list.php?status=review'],
    ['label' => 'Vehicle quotations', 'status' => 'draft',    'count' => 1, 'href' => '../quotes/list.php?status=draft'],
    ['label' => 'Missed installments','status' => 'overdue',  'count' => 1, 'href' => '../installments/list.php?status=overdue'],
];

$recentAgreements = [
    [
        'id'         => 1,
        'lease_no'   => 'LEASE-TEST-001',
        'driver'     => 'Dattaraj',
        'agency'     => 'Example Agency',
        'vehicle'    => 'T123ABC · Toyota Vitz',
        'amount'     => 'TZS 10,000',
        'start_date' => '2026-12-08',
        'status'     => 'active',
    ],
];

include '../../includes/workspace-start.php';
?>

<div class="ops-stats">
  <?php foreach ($stats as $card): ?>
    <a class="ops-stat" href="<?= htmlspecialchars($card['href']) ?>">
      <span class="stat-icon" aria-hidden="true"><?= $card['icon'] ?></span>
      <span class="stat-label"><?= htmlspecialchars($card['label']) ?></span>
      <strong><?= htmlspecialchars($card['value']) ?></strong>
    </a>
  <?php endforeach; ?>
</div>

<div class="ops-overview">
  <section class="panel trend-panel">
    <div class="ops-card-head">
      <h2>Collections trend</h2>
      <span>12 months</span>
    </div>
    <strong class="trend-total">TZS <?= number_format($totalTrend) ?></strong>
    <div class="ops-trend" role="img" aria-label="Collections trend over 12 months">
      <?php foreach ($monthlyTrend as $point):
        $height = max(2, round(($point['amount'] / $maxTrend) * 100));
      ?>
        <div class="trend-point">
          <i style="--bar-height:<?= $height ?>%" title="<?= htmlspecialchars($point['month'] . ' · TZS ' . number_format($point['amount'])) ?>"></i>
          <span><?= htmlspecialchars($point['month']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel queue-panel">
    <h2>Needs attention</h2>
    <?php foreach ($attentionQueue as $item): ?>
      <button type="button" class="queue-row" onclick="location.href='<?= htmlspecialchars($item['href']) ?>'">
        <span>
          <?= htmlspecialchars($item['label']) ?>
          <small><?= htmlspecialchars($item['status']) ?></small>
        </span>
        <strong><?= (int) $item['count'] ?></strong>
      </button>
    <?php endforeach; ?>
  </section>
</div>

<section class="panel ops-recent">
  <div class="ops-card-head">
    <h2>Recent records · Lease agreements</h2>
    <a class="inline" href="../agreements/list.php">View all</a>
  </div>
  <div class="tablebox aligned-table">
    <table>
      <thead>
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
      <tbody>
        <?php foreach ($recentAgreements as $row): ?>
          <tr>
            <td class="ref-cell"><strong class="record-name"><?= htmlspecialchars($row['lease_no']) ?></strong></td>
            <td><?= htmlspecialchars($row['driver']) ?></td>
            <td><?= htmlspecialchars($row['agency']) ?></td>
            <td><?= htmlspecialchars($row['vehicle']) ?></td>
            <td class="number-cell"><?= htmlspecialchars($row['amount']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($row['start_date']) ?></td>
            <td class="row-status"><span class="badge"><?= htmlspecialchars($row['status']) ?></span></td>
            <td class="actions">
              <a class="row-open" href="../agreements/view.php?id=<?= (int) $row['id'] ?>">Open</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
</body>
</html>
