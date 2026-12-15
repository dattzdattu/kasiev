<?php
$base       = '../../';
$auditId    = isset($_GET['id']) ? (int) $_GET['id'] : 21;
$activePage = 'audit';
$crumb      = 'Administration';

$auditEvents = [
    21 => [
        'id'        => 21,
        'code'      => 'AUD-021',
        'name'      => 'driver.payment_collected',
        'role'      => 'Collection Agent',
        'reference' => 'PAY-002',
        'date'      => '2026-12-10 09:16:25',
        'action'    => 'driver.payment_collected',
        'actor'     => 'Test Collection Agent',
        'entity'    => 'Payment',
        'before'    => 'Received',
        'after'     => 'Paid',
        'notes'     => 'Collected TZS 2,000 via M-Pesa',
    ],
];

$auditRecord = $auditEvents[$auditId] ?? $auditEvents[21];
$title       = $auditRecord['name'];
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($auditRecord['code']) ?></strong> ·
      <span class="badge">Completed</span>
    </div>
  </div>

  <section class="record-section">
    <h2>Core details</h2>
    <dl class="record-facts">
      <div><dt>Name</dt><dd><?= htmlspecialchars($auditRecord['name']) ?></dd></div>
      <div><dt>Role</dt><dd><?= htmlspecialchars($auditRecord['role']) ?></dd></div>
      <div><dt>External reference</dt><dd><?= htmlspecialchars($auditRecord['reference']) ?></dd></div>
      <div><dt>Date</dt><dd><?= htmlspecialchars($auditRecord['date']) ?></dd></div>
      <div><dt>Action</dt><dd><?= htmlspecialchars($auditRecord['action']) ?></dd></div>
      <div><dt>Actor</dt><dd><?= htmlspecialchars($auditRecord['actor']) ?></dd></div>
      <div><dt>Record type</dt><dd><?= htmlspecialchars($auditRecord['entity']) ?></dd></div>
      <div><dt>Before</dt><dd><?= htmlspecialchars($auditRecord['before']) ?></dd></div>
      <div><dt>After</dt><dd><?= htmlspecialchars($auditRecord['after']) ?></dd></div>
    </dl>
  </section>

  <?php if (!empty($auditRecord['notes'])): ?>
    <section class="record-section" style="margin-top:18px;">
      <h2>Notes / Reason</h2>
      <p class="record-notes"><?= htmlspecialchars($auditRecord['notes']) ?></p>
    </section>
  <?php endif; ?>
</section>

<?php include '../../includes/workspace-end.php'; ?>
</body>
</html>

