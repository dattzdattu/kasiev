<?php
$base        = '../../';
$agreementId = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$activeTab   = $_GET['tab'] ?? 'overview';
$activePage  = 'agreements';
$crumb       = 'Leasing';

$agreements = [
    1 => [
        'id'                => 1,
        'code'              => 'LEASE-TEST-001',
        'name'              => 'Dattaraj · MM City E2 Lease',
        'agentName'         => 'Example Agency (AGT-002)',
        'driverName'        => 'Dattaraj (DRV-WN6AEGEKCS)',
        'vehicleName'       => 'T123ABC · MM City E2 (VIN-TEST-001)',
        'plan'              => 'Custom',
        'installment_count' => 10,
        'frequency'         => 'Daily',
        'date'              => '2026-12-08',
        'due'               => '2026-12-17',
        'start_date'        => '2026-12-08',
        'delivered_at'      => '2026-12-08',
        'total_amount'      => 10000,
        'deposit'           => 0,
        'daily_installment' => 1000,
        'graceDays'         => 3,
        'method'            => 'M-Pesa',
        'rationale'         => '10-day pilot daily collection schedule.',
        'disclosureVersion' => 'v1.2',
        'disclosureDate'    => '2026-12-08',
        'feeDisclosure'     => 'No hidden setup fees; late fee waived during 3-day grace window.',
        'ownershipTerms'    => 'Title transfers upon full settlement of all scheduled instalments.',
        'earlySettlement'   => 'Early settlement permitted at any time without penalty.',
        'defaultTerms'      => 'Missed payments beyond grace period trigger arrears follow-up.',
        'status'            => 'active',
        'notes'             => 'Active lease agreement.',
        'photo'             => 'person1.webp',
        'schedule'          => [
            ['seq' => 1, 'due' => '2026-12-08', 'amount' => 1000, 'status' => 'paid', 'paid_at' => '2026-12-10 04:10'],
            ['seq' => 2, 'due' => '2026-12-09', 'amount' => 1000, 'status' => 'paid', 'paid_at' => '2026-12-10 09:16'],
            ['seq' => 3, 'due' => '2026-12-10', 'amount' => 1000, 'status' => 'paid', 'paid_at' => '2026-12-10 09:16'],
            ['seq' => 4, 'due' => '2026-12-11', 'amount' => 1000, 'status' => 'due',  'paid_at' => '—'],
            ['seq' => 5, 'due' => '2026-12-12', 'amount' => 1000, 'status' => 'due',  'paid_at' => '—'],
        ],
        'audit'             => [
            ['date' => '2026-12-10 04:03', 'actor' => 'Agency Owner', 'action' => 'driver.lease_assigned', 'before' => 'Approved', 'after' => 'Active', 'notes' => 'Assigned to Dattaraj'],
        ],
    ],
];

$agreementRecord = $agreements[$agreementId] ?? $agreements[1];
$title           = $agreementRecord['name'];

$paidTotal = 0;
foreach ($agreementRecord['schedule'] as $inst) {
    if ($inst['status'] === 'paid') $paidTotal += $inst['amount'];
}
$balance = max(0, $agreementRecord['total_amount'] - $paidTotal);

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $agreementRecord['id'] . '">Edit</a>';

$flow = ['draft', 'approved', 'active', 'complete'];
$flowLabels = ['draft' => 'Draft', 'approved' => 'Approved', 'active' => 'Active', 'complete' => 'Completed'];
$currentIdx = array_search($agreementRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($agreementRecord['code']) ?></strong> ·
      <span class="badge <?= $agreementRecord['status'] === 'draft' ? 'warn' : '' ?>" id="recordStatusBadge">
        <?= htmlspecialchars($flowLabels[$agreementRecord['status']] ?? ucfirst($agreementRecord['status'])) ?>
      </span>
    </div>
  </div>

  <div class="tabs" role="tablist" aria-label="Record sections">
    <button type="button" role="tab" data-tab="overview" class="<?= $activeTab === 'overview' ? 'current' : '' ?>">Overview</button>
    <button type="button" role="tab" data-tab="documents" class="<?= $activeTab === 'documents' ? 'current' : '' ?>">Documents and photos</button>
    <button type="button" role="tab" data-tab="workflow" class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Approval workflow</button>
    <button type="button" role="tab" data-tab="audit" class="<?= $activeTab === 'audit' ? 'current' : '' ?>">Audit history</button>
    <button type="button" role="tab" data-tab="schedule" class="<?= $activeTab === 'schedule' ? 'current' : '' ?>">Payment schedule</button>
  </div>

  <!-- Tab 1: Overview -->
  <div class="tab-body" data-tab-panel="overview" <?= $activeTab !== 'overview' ? 'hidden' : '' ?>>
    <section class="record-section">
      <h2>Core details</h2>
      <dl class="record-facts">
        <div><dt>Lease number</dt><dd><?= htmlspecialchars($agreementRecord['code']) ?></dd></div>
        <div><dt>Agent application</dt><dd><?= htmlspecialchars($agreementRecord['agentName']) ?></dd></div>
        <div><dt>Driver</dt><dd><?= htmlspecialchars($agreementRecord['driverName']) ?></dd></div>
        <div><dt>Vehicle</dt><dd><?= htmlspecialchars($agreementRecord['vehicleName']) ?></dd></div>
        <div><dt>Payment plan</dt><dd><?= htmlspecialchars($agreementRecord['plan']) ?></dd></div>
        <div><dt>Installments</dt><dd><?= (int) $agreementRecord['installment_count'] ?> (<?= htmlspecialchars($agreementRecord['frequency']) ?>)</dd></div>
        <div><dt>Start date</dt><dd><?= htmlspecialchars($agreementRecord['start_date']) ?></dd></div>
        <div><dt>Due date</dt><dd><?= htmlspecialchars($agreementRecord['due']) ?></dd></div>
        <div><dt>Signature / Delivery date</dt><dd><?= htmlspecialchars($agreementRecord['delivered_at']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>Amount (TZS)</dt><dd>TZS <?= number_format((float) $agreementRecord['total_amount']) ?></dd></div>
        <div><dt>Deposit (TZS)</dt><dd>TZS <?= number_format((float) $agreementRecord['deposit']) ?></dd></div>
        <div><dt>Instalment (TZS)</dt><dd>TZS <?= number_format((float) $agreementRecord['daily_installment']) ?></dd></div>
        <div><dt>Grace days</dt><dd><?= (int) $agreementRecord['graceDays'] ?></dd></div>
        <div><dt>Method</dt><dd><?= htmlspecialchars($agreementRecord['method']) ?></dd></div>
        <div><dt>Disclosure version</dt><dd><?= htmlspecialchars($agreementRecord['disclosureVersion']) ?> (<?= htmlspecialchars($agreementRecord['disclosureDate']) ?>)</dd></div>
        <div class="long-fact"><dt>Fee disclosure</dt><dd><?= htmlspecialchars($agreementRecord['feeDisclosure']) ?></dd></div>
        <div class="long-fact"><dt>Ownership transfer terms</dt><dd><?= htmlspecialchars($agreementRecord['ownershipTerms']) ?></dd></div>
        <div class="long-fact"><dt>Early settlement terms</dt><dd><?= htmlspecialchars($agreementRecord['earlySettlement']) ?></dd></div>
        <div class="long-fact"><dt>Default &amp; termination terms</dt><dd><?= htmlspecialchars($agreementRecord['defaultTerms']) ?></dd></div>
      </dl>
    </section>
  </div>

  <!-- Tab 2: Documents and photos -->
  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <div class="evidence-grid">
      <figure>
        <img src="<?= $base ?>assets/images/<?= htmlspecialchars($agreementRecord['photo']) ?>" alt="Agreement reference">
        <figcaption>Agreement reference</figcaption>
      </figure>
    </div>
    <h3>Attachment</h3>
    <div class="doc-list"><p class="muted">No attachments</p></div>
  </div>

  <!-- Tab 3: Approval workflow -->
  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions">
          <?php if ($agreementRecord['status'] === 'active'): ?>
            <button type="button" class="light-action decision-primary" data-action="complete">Mark completed</button>
          <?php elseif ($agreementRecord['status'] === 'approved'): ?>
            <button type="button" class="light-action decision-primary" data-action="active">Activate</button>
          <?php endif; ?>
        </div>
      </div>

      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $agreementRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
        ?>
          <li class="<?= $cls ?>"><?= htmlspecialchars($flowLabels[$stepKey]) ?></li>
        <?php endforeach; ?>
      </ol>
      <p id="transitionMessage" role="alert"></p>
    </section>
  </div>

  <!-- Tab 4: Audit history -->
  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Before</th><th>After</th><th>Notes</th></tr></thead>
        <tbody>
          <?php foreach ($agreementRecord['audit'] as $ev): ?>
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

  <!-- Tab 5: Payment schedule -->
  <div class="tab-body" data-tab-panel="schedule" <?= $activeTab !== 'schedule' ? 'hidden' : '' ?>>
    <div class="heading" style="margin-bottom:12px;">
      <h3>Instalment schedule</h3>
      <strong>TZS <?= number_format($balance) ?> balance</strong>
    </div>
    <div class="tablebox aligned-table">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Due date</th>
            <th class="number-cell">Amount (TZS)</th>
            <th>Paid at</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($agreementRecord['schedule'] as $inst): ?>
            <tr>
              <td><?= (int) $inst['seq'] ?></td>
              <td class="date-cell"><?= htmlspecialchars($inst['due']) ?></td>
              <td class="number-cell">TZS <?= number_format((float) $inst['amount']) ?></td>
              <td class="date-cell"><?= htmlspecialchars($inst['paid_at']) ?></td>
              <td><span class="badge <?= $inst['status'] === 'due' ? 'warn' : '' ?>"><?= htmlspecialchars(ucfirst($inst['status'])) ?></span></td>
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
  const agreementId = <?= (int) $agreementRecord['id'] ?>;
  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  $('[data-action]').on('click', function () {
    const action = this.dataset.action;
    console.log('Lease transition -> /api/v1/agency/leases/' + agreementId + '/' + action);
    $('#recordStatusBadge').text(action === 'complete' ? 'Completed' : 'Active');
    $('#transitionMessage').attr('class', 'notice success').text('Lease status updated (static demo mode).');
  });
});
</script>
</body>
</html>

