<?php
$base       = '../../';
$handoverId = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'handovers';
$crumb      = 'Leasing';

$handovers = [
    1 => [
        'id'        => 1,
        'code'      => 'HDO-001',
        'name'      => 'Dattaraj · MM City E2 Handover',
        'leaseCode' => 'LEASE-TEST-001',
        'vehicle'   => 'T123ABC · MM City E2',
        'driver'    => 'Dattaraj',
        'date'      => '2026-12-08',
        'site'      => 'Dar es Salaam Depot',
        'receiver'  => 'Dattaraj',
        'condition' => 'New',
        'odometer'  => 562,
        'battery'   => 95,
        'keys'      => 2,
        'charger'   => 'CHG-TZ-4401',
        'checklist' => 'Lights, brakes, tyres, tracker, and charger verified.',
        'status'    => 'complete',
        'notes'     => 'Handed over in good condition.',
        'audit'     => [
            ['date' => '2026-12-08 10:00', 'actor' => 'Fleet Supervisor', 'action' => 'handover.completed', 'before' => 'Ready', 'after' => 'Completed', 'notes' => 'Signed acknowledgement uploaded'],
        ],
    ],
];

$handoverRecord = $handovers[$handoverId] ?? $handovers[1];
$title          = $handoverRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $handoverRecord['id'] . '">Edit</a>';

$flow = ['draft', 'ready', 'complete'];
$flowLabels = ['draft' => 'Draft', 'ready' => 'Ready', 'complete' => 'Completed'];
$currentIdx = array_search($handoverRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($handoverRecord['code']) ?></strong> ·
      <span class="badge" id="recordStatusBadge"><?= htmlspecialchars($flowLabels[$handoverRecord['status']] ?? ucfirst($handoverRecord['status'])) ?></span>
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
        <div><dt>Lease agreement</dt><dd><?= htmlspecialchars($handoverRecord['leaseCode']) ?></dd></div>
        <div><dt>Vehicle</dt><dd><?= htmlspecialchars($handoverRecord['vehicle']) ?></dd></div>
        <div><dt>Driver</dt><dd><?= htmlspecialchars($handoverRecord['driver']) ?></dd></div>
        <div><dt>Date</dt><dd><?= htmlspecialchars($handoverRecord['date']) ?></dd></div>
        <div><dt>Site</dt><dd><?= htmlspecialchars($handoverRecord['site']) ?></dd></div>
        <div><dt>Recipient</dt><dd><?= htmlspecialchars($handoverRecord['receiver']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>Vehicle condition</dt><dd><?= htmlspecialchars($handoverRecord['condition']) ?></dd></div>
        <div><dt>Odometer (km)</dt><dd><?= number_format((int) $handoverRecord['odometer']) ?></dd></div>
        <div><dt>Battery (%)</dt><dd><?= (int) $handoverRecord['battery'] ?>%</dd></div>
        <div><dt>Keys issued</dt><dd><?= (int) $handoverRecord['keys'] ?></dd></div>
        <div><dt>Charger serial</dt><dd><?= htmlspecialchars($handoverRecord['charger']) ?></dd></div>
        <div class="long-fact"><dt>Checklist</dt><dd><?= htmlspecialchars($handoverRecord['checklist']) ?></dd></div>
      </dl>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <div class="evidence-grid">
      <figure><img src="<?= $base ?>assets/images/bike.webp" alt="Primary image"><figcaption>Primary image</figcaption></figure>
      <figure><img src="<?= $base ?>assets/images/bike-detail.webp" alt="Vehicle close-up"><figcaption>Vehicle close-up</figcaption></figure>
      <figure><img src="<?= $base ?>assets/images/hero.webp" alt="Fleet reference"><figcaption>Fleet reference</figcaption></figure>
    </div>
    <h3>Attachment</h3>
    <div class="doc-list"><p class="muted">No attachments</p></div>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading"><h2 tabindex="-1">Record progress</h2></div>
      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $handoverRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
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
          <?php foreach ($handoverRecord['audit'] as $ev): ?>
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

