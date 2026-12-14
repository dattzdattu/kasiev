<?php
$base        = '../../';
$clearanceId = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$activeTab   = $_GET['tab'] ?? 'overview';
$activePage  = 'clearance';
$crumb       = 'Leasing';

$clearances = [
    1 => [
        'id'           => 1,
        'code'         => 'OWN-001',
        'name'         => 'Dattaraj · Title Transfer',
        'leaseCode'    => 'LEASE-TEST-001',
        'vehicle'      => 'T123ABC · MM City E2',
        'driver'       => 'Dattaraj',
        'date'         => '2026-12-14',
        'transferDate' => '2026-12-18',
        'amount'       => 10000,
        'authority'    => 'TRA Tanzania',
        'certificate'  => 'CERT-TZ-2026-01',
        'checklist'    => 'All instalments cleared; no open arrears or exceptions.',
        'status'       => 'review',
        'notes'        => 'Ready for final title transfer.',
        'audit'        => [
            ['date' => '2026-12-14 09:00', 'actor' => 'Finance Officer', 'action' => 'clearance.submitted', 'before' => '—', 'after' => 'In review', 'notes' => 'Pending clearance approval'],
        ],
    ],
];

$clearanceRecord = $clearances[$clearanceId] ?? $clearances[1];
$title           = $clearanceRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $clearanceRecord['id'] . '">Edit</a>';

$flow = ['review', 'approved', 'complete'];
$flowLabels = ['review' => 'In review', 'approved' => 'Approved', 'complete' => 'Completed'];
$currentIdx = array_search($clearanceRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($clearanceRecord['code']) ?></strong> ·
      <span class="badge <?= $clearanceRecord['status'] === 'review' ? 'warn' : '' ?>" id="recordStatusBadge">
        <?= htmlspecialchars($flowLabels[$clearanceRecord['status']] ?? ucfirst($clearanceRecord['status'])) ?>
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
        <div><dt>Lease agreement</dt><dd><?= htmlspecialchars($clearanceRecord['leaseCode']) ?></dd></div>
        <div><dt>Vehicle</dt><dd><?= htmlspecialchars($clearanceRecord['vehicle']) ?></dd></div>
        <div><dt>Driver</dt><dd><?= htmlspecialchars($clearanceRecord['driver']) ?></dd></div>
        <div><dt>Date</dt><dd><?= htmlspecialchars($clearanceRecord['date']) ?></dd></div>
        <div><dt>Transfer date</dt><dd><?= htmlspecialchars($clearanceRecord['transferDate']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>Amount (TZS)</dt><dd>TZS <?= number_format((float) $clearanceRecord['amount']) ?></dd></div>
        <div><dt>Issuing authority</dt><dd><?= htmlspecialchars($clearanceRecord['authority']) ?></dd></div>
        <div><dt>Certificate reference</dt><dd><?= htmlspecialchars($clearanceRecord['certificate']) ?></dd></div>
        <div class="long-fact"><dt>Checklist</dt><dd><?= htmlspecialchars($clearanceRecord['checklist']) ?></dd></div>
      </dl>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <div class="evidence-grid">
      <figure><img src="<?= $base ?>assets/images/bike-detail.webp" alt="Vehicle reference"><figcaption>Vehicle reference</figcaption></figure>
    </div>
    <h3>Attachment</h3>
    <div class="doc-list"><p class="muted">No attachments</p></div>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions">
          <?php if ($clearanceRecord['status'] === 'review'): ?>
            <button type="button" class="light-action decision-primary" data-action="approved">Approve</button>
          <?php elseif ($clearanceRecord['status'] === 'approved'): ?>
            <button type="button" class="light-action decision-primary" data-action="complete">Mark completed</button>
          <?php endif; ?>
        </div>
      </div>
      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $clearanceRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
        ?>
          <li class="<?= $cls ?>"><?= htmlspecialchars($flowLabels[$stepKey]) ?></li>
        <?php endforeach; ?>
      </ol>
      <p id="transitionMessage" role="alert"></p>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Before</th><th>After</th><th>Notes</th></tr></thead>
        <tbody>
          <?php foreach ($clearanceRecord['audit'] as $ev): ?>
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

  $('[data-action]').on('click', function () {
    const nextState = this.dataset.action;
    $('#recordStatusBadge').attr('class', 'badge').text(nextState === 'complete' ? 'Completed' : 'Approved');
    $('#transitionMessage').attr('class', 'notice success').text('Clearance status updated (static demo mode).');
  });
});
</script>
</body>
</html>

