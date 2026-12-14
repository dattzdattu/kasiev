<?php
$base       = '../../';
$arrearsId  = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'arrears';
$crumb      = 'Finance';

$arrears = [
    1 => [
        'id'          => 1,
        'code'        => 'ARR-001',
        'name'        => 'Dattaraj · Overdue Instalments',
        'leaseCode'   => 'LEASE-TEST-001',
        'amount'      => 2000,
        'due'         => '2026-12-11',
        'contact'     => '+255700123456',
        'priority'    => 'High',
        'reminder'    => 'SMS / Call',
        'nextContact' => '2026-12-15',
        'reason'      => 'Missed 2 daily instalments.',
        'status'      => 'assigned',
        'notes'       => 'Assigned to Collection Agent for follow-up.',
        'audit'       => [
            ['date' => '2026-12-12 09:30', 'actor' => 'Agent Manager', 'action' => 'arrears.assigned', 'before' => 'Open', 'after' => 'Assigned', 'notes' => 'Assigned to Test Collection Agent'],
        ],
    ],
];

$arrearsRecord = $arrears[$arrearsId] ?? $arrears[1];
$title         = $arrearsRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $arrearsRecord['id'] . '">Edit</a>';

$flow = ['open', 'assigned', 'complete'];
$flowLabels = ['open' => 'Open', 'assigned' => 'Assigned', 'complete' => 'Completed'];
$currentIdx = array_search($arrearsRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($arrearsRecord['code']) ?></strong> ·
      <span class="badge <?= in_array($arrearsRecord['status'], ['open', 'assigned'], true) ? 'warn' : '' ?>" id="recordStatusBadge">
        <?= htmlspecialchars($flowLabels[$arrearsRecord['status']] ?? ucfirst($arrearsRecord['status'])) ?>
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
        <div><dt>Lease agreement</dt><dd><?= htmlspecialchars($arrearsRecord['leaseCode']) ?></dd></div>
        <div><dt>Amount (TZS)</dt><dd>TZS <?= number_format((float) $arrearsRecord['amount']) ?></dd></div>
        <div><dt>Due date</dt><dd><?= htmlspecialchars($arrearsRecord['due']) ?></dd></div>
        <div><dt>Contact</dt><dd><?= htmlspecialchars($arrearsRecord['contact']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>Priority</dt><dd><?= htmlspecialchars($arrearsRecord['priority']) ?></dd></div>
        <div><dt>Reminder channel</dt><dd><?= htmlspecialchars($arrearsRecord['reminder']) ?></dd></div>
        <div><dt>Next contact</dt><dd><?= htmlspecialchars($arrearsRecord['nextContact']) ?></dd></div>
        <div><dt>Reason</dt><dd><?= htmlspecialchars($arrearsRecord['reason']) ?></dd></div>
      </dl>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <h3>Attachment</h3>
    <div class="doc-list"><p class="muted">No attachments</p></div>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions">
          <?php if ($arrearsRecord['status'] === 'open'): ?>
            <button type="button" class="light-action decision-primary" data-action="assigned">Assign collector</button>
          <?php elseif ($arrearsRecord['status'] === 'assigned'): ?>
            <button type="button" class="light-action decision-primary" data-action="complete">Mark completed</button>
          <?php endif; ?>
        </div>
      </div>
      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $arrearsRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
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
          <?php foreach ($arrearsRecord['audit'] as $ev): ?>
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
    $('#recordStatusBadge')
      .attr('class', 'badge ' + (nextState === 'assigned' ? 'warn' : ''))
      .text(nextState === 'complete' ? 'Completed' : 'Assigned');
    $('#transitionMessage').attr('class', 'notice success').text('Arrears case updated (static demo mode).');
  });
});
</script>
</body>
</html>

