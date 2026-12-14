<?php
$base          = '../../';
$installmentId = isset($_GET['id']) ? (int) $_GET['id'] : 4;
$activeTab     = $_GET['tab'] ?? 'overview';
$activePage    = 'installments';
$crumb         = 'Finance';

$installments = [
    1 => [
        'id'           => 1,
        'code'         => 'DUE-001',
        'name'         => 'Dattaraj · 1/10',
        'leaseCode'    => 'LEASE-TEST-001',
        'sequence'     => 1,
        'amount'       => 1000,
        'due'          => '2026-12-08',
        'expectedDate' => '2026-12-08',
        'paid_at'      => '2026-12-10 04:10',
        'status'       => 'paid',
        'notes'        => 'Allocated from TEST-PAY-001.',
        'audit'        => [
            ['date' => '2026-12-10 04:10', 'actor' => 'Agency Owner', 'action' => 'installment.paid', 'before' => 'Open', 'after' => 'Paid', 'notes' => 'Payment TEST-PAY-001 approved'],
        ],
    ],
    4 => [
        'id'           => 4,
        'code'         => 'DUE-004',
        'name'         => 'Dattaraj · 4/10',
        'leaseCode'    => 'LEASE-TEST-001',
        'sequence'     => 4,
        'amount'       => 1000,
        'due'          => '2026-12-11',
        'expectedDate' => '2026-12-11',
        'paid_at'      => '—',
        'status'       => 'overdue',
        'notes'        => 'Past due date.',
        'audit'        => [
            ['date' => '2026-12-12 00:05', 'actor' => 'System', 'action' => 'installment.overdue', 'before' => 'Open', 'after' => 'Overdue', 'notes' => 'Due date passed'],
        ],
    ],
];

$installmentRecord = $installments[$installmentId] ?? $installments[4];
$title             = $installmentRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $installmentRecord['id'] . '">Edit</a>';

$flow = ['open', 'overdue', 'paid'];
$flowLabels = ['open' => 'Open', 'overdue' => 'Overdue', 'paid' => 'Paid'];
$currentIdx = array_search($installmentRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($installmentRecord['code']) ?></strong> ·
      <span class="badge <?= in_array($installmentRecord['status'], ['open', 'overdue'], true) ? 'warn' : '' ?>" id="recordStatusBadge">
        <?= htmlspecialchars(ucfirst($installmentRecord['status'])) ?>
      </span>
    </div>
  </div>

  <div class="tabs" role="tablist" aria-label="Record sections">
    <button type="button" role="tab" data-tab="overview" class="<?= $activeTab === 'overview' ? 'current' : '' ?>">Overview</button>
    <button type="button" role="tab" data-tab="documents" class="<?= $activeTab === 'documents' ? 'current' : '' ?>">Documents and photos</button>
    <button type="button" role="tab" data-tab="workflow" class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Approval workflow</button>
    <button type="button" role="tab" data-tab="audit" class="<?= $activeTab === 'audit' ? 'current' : '' ?>">Audit history</button>
  </div>

  <div class="tab-body" data-tab-panel="overview" <?= $activeTab !== 'overview' ? 'hidden' : '' ?>>
    <section class="record-section">
      <h2>Core details</h2>
      <dl class="record-facts">
        <div><dt>Name</dt><dd><?= htmlspecialchars($installmentRecord['name']) ?></dd></div>
        <div><dt>Lease agreement</dt><dd><?= htmlspecialchars($installmentRecord['leaseCode']) ?></dd></div>
        <div><dt>Instalment number</dt><dd><?= (int) $installmentRecord['sequence'] ?></dd></div>
        <div><dt>Amount (TZS)</dt><dd>TZS <?= number_format((float) $installmentRecord['amount']) ?></dd></div>
        <div><dt>Due date</dt><dd><?= htmlspecialchars($installmentRecord['due']) ?></dd></div>
        <div><dt>Expected date</dt><dd><?= htmlspecialchars($installmentRecord['expectedDate']) ?></dd></div>
        <div><dt>Paid at</dt><dd><?= htmlspecialchars($installmentRecord['paid_at']) ?></dd></div>
      </dl>
    </section>

    <?php if (!empty($installmentRecord['notes'])): ?>
      <section class="record-section" style="margin-top:18px;">
        <h2>Notes / Reason</h2>
        <p class="record-notes"><?= htmlspecialchars($installmentRecord['notes']) ?></p>
      </section>
    <?php endif; ?>
  </div>

  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <h3>Attachment</h3>
    <div class="doc-list"><p class="muted">No attachments</p></div>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading"><h2 tabindex="-1">Record progress</h2></div>
      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $installmentRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
        ?>
          <li class="<?= $cls ?>"><?= htmlspecialchars($flowLabels[$stepKey]) ?></li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Before</th><th>After</th><th>Notes</th></tr></thead>
        <tbody>
          <?php foreach ($installmentRecord['audit'] as $ev): ?>
            <tr>
              <td class="audit-cell"><?= htmlspecialchars($ev['date']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['actor']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['action']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['before']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['after']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['notes']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });
});
</script>
</body>
</html>

