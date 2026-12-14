<?php
$base             = '../../';
$reconciliationId = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$activeTab        = $_GET['tab'] ?? 'overview';
$activePage       = 'reconciliation';
$crumb            = 'Finance';

$reconciliations = [
    1 => [
        'id'             => 1,
        'code'           => 'REC-001',
        'name'           => 'PAY-001 · M-Pesa Settlement',
        'payCode'        => 'PAY-001',
        'statement'      => 'MPESA-STMT-20261210',
        'settlementDate' => '2026-12-10',
        'channel'        => 'M-Pesa',
        'method'         => 'Mobile money',
        'reference'      => 'TEST-PAY-001',
        'date'           => '2026-12-10',
        'amount'         => 3000,
        'fee'            => 0,
        'variance'       => 0,
        'status'         => 'matched',
        'notes'          => 'Matched cleanly.',
        'audit'          => [
            ['date' => '2026-12-10 18:00', 'actor' => 'Finance Officer', 'action' => 'reconciliation.matched', 'before' => 'In review', 'after' => 'Matched', 'notes' => 'Zero variance confirmed'],
        ],
    ],
];

$recRecord = $reconciliations[$reconciliationId] ?? $reconciliations[1];
$title     = $recRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $recRecord['id'] . '">Edit</a>';

$flow = ['review', 'exception', 'matched'];
$flowLabels = ['review' => 'In review', 'exception' => 'Exception', 'matched' => 'Matched'];
$currentIdx = array_search($recRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($recRecord['code']) ?></strong> ·
      <span class="badge <?= in_array($recRecord['status'], ['review', 'exception'], true) ? 'warn' : '' ?>" id="recordStatusBadge">
        <?= htmlspecialchars($flowLabels[$recRecord['status']] ?? ucfirst($recRecord['status'])) ?>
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
        <div><dt>Payment</dt><dd><?= htmlspecialchars($recRecord['payCode']) ?></dd></div>
        <div><dt>Statement reference</dt><dd><?= htmlspecialchars($recRecord['statement']) ?></dd></div>
        <div><dt>Settlement date</dt><dd><?= htmlspecialchars($recRecord['settlementDate']) ?></dd></div>
        <div><dt>Payment channel</dt><dd><?= htmlspecialchars($recRecord['channel']) ?></dd></div>
        <div><dt>Method</dt><dd><?= htmlspecialchars($recRecord['method']) ?></dd></div>
        <div><dt>External reference</dt><dd><?= htmlspecialchars($recRecord['reference']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>Amount (TZS)</dt><dd>TZS <?= number_format((float) $recRecord['amount']) ?></dd></div>
        <div><dt>Fee (TZS)</dt><dd>TZS <?= number_format((float) $recRecord['fee']) ?></dd></div>
        <div><dt>Variance (TZS)</dt><dd>TZS <?= number_format((float) $recRecord['variance']) ?></dd></div>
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
          <button type="button" class="light-action decision-primary" data-action="matched">Confirm match</button>
          <button type="button" class="light-action" data-action="exception">Flag exception</button>
        </div>
      </div>
      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $recRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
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
          <?php foreach ($recRecord['audit'] as $ev): ?>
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
      .attr('class', 'badge ' + (nextState === 'exception' ? 'warn' : ''))
      .text(nextState === 'matched' ? 'Matched' : 'Exception');
    $('#transitionMessage').attr('class', 'notice success').text('Reconciliation status updated (static demo mode).');
  });
});
</script>
</body>
</html>

