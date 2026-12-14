<?php
$base       = '../../';
$paymentId  = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'payments';
$crumb      = 'Finance';

$payments = [
    1 => [
        'id'          => 1,
        'code'        => 'PAY-001',
        'name'        => 'Dattaraj · Lease Collection',
        'leaseCode'   => 'LEASE-TEST-001',
        'saleCode'    => '—',
        'amount'      => 3000,
        'channel'     => 'M-Pesa',
        'method'      => 'Mobile money',
        'date'        => '2026-12-10',
        'currency'    => 'TZS',
        'reference'   => 'TEST-PAY-001',
        'payer'       => 'Dattaraj',
        'settledDate' => '2026-12-10',
        'status'      => 'paid',
        'notes'       => 'Driver mobile payment.',
        'audit'       => [
            ['date' => '2026-12-10 04:10', 'actor' => 'Agency Owner', 'action' => 'driver.payment_approved', 'before' => 'Received', 'after' => 'Paid', 'notes' => 'Allocated to 3 instalments'],
        ],
    ],
    3 => [
        'id'          => 3,
        'code'        => 'PAY-003',
        'name'        => 'Hassan Mwinyi · Pending Receipt',
        'leaseCode'   => 'LSE-2026-002',
        'saleCode'    => '—',
        'amount'      => 240000,
        'channel'     => 'Airtel Money',
        'method'      => 'Mobile money',
        'date'        => '2026-12-14',
        'currency'    => 'TZS',
        'reference'   => 'AIR-2026-991',
        'payer'       => 'Hassan Mwinyi',
        'settledDate' => '—',
        'status'      => 'received',
        'notes'       => 'Pending reviewer confirmation.',
        'audit'       => [
            ['date' => '2026-12-14 08:20', 'actor' => 'Hassan Mwinyi', 'action' => 'driver.payment_submitted', 'before' => '—', 'after' => 'Received', 'notes' => 'Awaiting review'],
        ],
    ],
];

$paymentRecord = $payments[$paymentId] ?? $payments[1];
$title         = $paymentRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $paymentRecord['id'] . '">Edit</a>';

$flow = ['received', 'paid'];
$flowLabels = ['received' => 'Received', 'paid' => 'Paid'];
$currentIdx = array_search($paymentRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($paymentRecord['code']) ?></strong> ·
      <span class="badge <?= $paymentRecord['status'] === 'received' ? 'warn' : '' ?>" id="recordStatusBadge">
        <?= htmlspecialchars(ucfirst($paymentRecord['status'])) ?>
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
        <div><dt>Lease agreement</dt><dd><?= htmlspecialchars($paymentRecord['leaseCode']) ?></dd></div>
        <div><dt>Sales invoice</dt><dd><?= htmlspecialchars($paymentRecord['saleCode']) ?></dd></div>
        <div><dt>Amount (TZS)</dt><dd>TZS <?= number_format((float) $paymentRecord['amount']) ?></dd></div>
        <div><dt>Payment channel</dt><dd><?= htmlspecialchars($paymentRecord['channel']) ?></dd></div>
        <div><dt>Method</dt><dd><?= htmlspecialchars($paymentRecord['method']) ?></dd></div>
        <div><dt>Date</dt><dd><?= htmlspecialchars($paymentRecord['date']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>Currency</dt><dd><?= htmlspecialchars($paymentRecord['currency']) ?></dd></div>
        <div><dt>External reference</dt><dd><?= htmlspecialchars($paymentRecord['reference']) ?></dd></div>
        <div><dt>Payer</dt><dd><?= htmlspecialchars($paymentRecord['payer']) ?></dd></div>
        <div><dt>Paid date</dt><dd><?= htmlspecialchars($paymentRecord['settledDate']) ?></dd></div>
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
          <?php if ($paymentRecord['status'] === 'received'): ?>
            <button type="button" class="light-action decision-primary" data-action="approve">Confirm payment</button>
            <button type="button" class="light-action" data-action="reject">Reject</button>
          <?php endif; ?>
        </div>
      </div>

      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $paymentRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
        ?>
          <li class="<?= $cls ?>"><?= htmlspecialchars($flowLabels[$stepKey]) ?></li>
        <?php endforeach; ?>
      </ol>

      <div id="decision-inline">
        <div class="fields" style="margin-top:12px;">
          <label class="span">Review note (required when rejecting)
            <textarea id="reviewNote" rows="2" maxlength="700" placeholder="Enter confirmation or rejection note..."></textarea>
          </label>
        </div>
        <p id="transitionMessage" role="alert"></p>
      </div>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Before</th><th>After</th><th>Notes</th></tr></thead>
        <tbody>
          <?php foreach ($paymentRecord['audit'] as $ev): ?>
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
  const paymentId = <?= (int) $paymentRecord['id'] ?>;
  const $msg = $('#transitionMessage');

  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  $('[data-action]').on('click', function () {
    const action = this.dataset.action;
    const note = $('#reviewNote').val().trim();
    if (action === 'reject' && note.length < 3) {
      $msg.attr('class', 'notice danger').text('Review note is required when rejecting.');
      $('#reviewNote').focus();
      return;
    }
    console.log('POST /api/v1/agency/payments/' + paymentId + '/' + action, note ? { review_note: note } : {});
    const label = action === 'approve' ? 'Paid' : 'Rejected';
    $('#recordStatusBadge').attr('class', 'badge ' + (action === 'reject' ? 'fail' : '')).text(label);
    $msg.attr('class', 'notice success').text('Payment status updated to "' + label + '" (static demo mode).');
  });
});
</script>
</body>
</html>

