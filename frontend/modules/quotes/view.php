<?php
$base        = '../../';
$quotationId = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$activeTab   = $_GET['tab'] ?? 'overview';
$activePage  = 'quotes';
$crumb       = 'Commercial';

/* Static record lookup (aligned with reference fields + kasiev.vehicle_quotations) */
$quotations = [
    1 => [
        'id'                  => 1,
        'code'                => 'QTE-534534234',
        'name'                => 'Fleet Supply Quote Q1',
        'agentName'           => 'Example Agency (AGT-002)',
        'contract_reference'  => 'CONTRACT-543434',
        'currency'            => 'TZS',
        'contract_start_date' => '2026-12-11',
        'contract_end_date'   => '2027-12-10',
        'valid_until'         => '2026-12-20',
        'validity'            => 14,
        'discount_amount'     => 0,
        'tax_rate'            => 0,
        'status'              => 'approved',
        'notes'               => 'Vehicle supply contract',
        'photo'               => 'bike.webp',
        'items'               => [
            ['manufacturer' => 'ENERSCI Motors', 'model' => 'MM City E2',  'quantity' => 1, 'unit_price' => 6200000],
            ['manufacturer' => 'ENERSCI Motors', 'model' => 'MM Cargo E3', 'quantity' => 1, 'unit_price' => 7500000],
        ],
        'terms'               => [
            'Vehicle delivery within 14 days of cleared payment',
            '12-month manufacturer warranty on battery and drivetrain',
        ],
        'attachments'         => [
            ['name' => 'Quotation QTE-534534234.pdf', 'file' => '#'],
        ],
        'audit'               => [
            ['date' => '2026-12-10 07:54', 'actor' => 'Agency Owner', 'action' => 'vehicle_quotation.approved', 'before' => 'Sent', 'after' => 'Approved', 'notes' => 'Approved under vehicle supply contract'],
            ['date' => '2026-12-10 07:52', 'actor' => 'Enersci', 'action' => 'vehicle_quotation.sent', 'before' => 'Draft', 'after' => 'Sent', 'notes' => 'Sent to agency'],
        ],
    ],
    2 => [
        'id'                  => 2,
        'code'                => 'QTE-TEST-001',
        'name'                => 'Four Vehicle Supply Quote',
        'agentName'           => 'Example Agency (AGT-002)',
        'contract_reference'  => 'CONTRACT-TEST-001',
        'currency'            => 'TZS',
        'contract_start_date' => '2026-12-15',
        'contract_end_date'   => '2027-12-14',
        'valid_until'         => '2026-12-20',
        'validity'            => 14,
        'discount_amount'     => 0,
        'tax_rate'            => 0,
        'status'              => 'sent',
        'notes'               => 'Supply four vehicles',
        'photo'               => 'bike.webp',
        'items'               => [
            ['manufacturer' => 'Toyota', 'model' => 'Corolla', 'quantity' => 1, 'unit_price' => 6200000],
        ],
        'terms'               => [
            'Vehicle delivery within 14 days of cleared payment',
        ],
        'attachments'         => [],
        'audit'               => [
            ['date' => '2026-12-10 08:33', 'actor' => 'Enersci', 'action' => 'vehicle_quotation.sent', 'before' => 'Draft', 'after' => 'Sent', 'notes' => 'Sent to agency'],
        ],
    ],
];

$quotationRecord = $quotations[$quotationId] ?? $quotations[1];
$title           = $quotationRecord['name'];

$subtotal = 0;
foreach ($quotationRecord['items'] as $item) {
    $subtotal += $item['quantity'] * $item['unit_price'];
}
$discount   = (float) $quotationRecord['discount_amount'];
$taxable    = max(0, $subtotal - $discount);
$taxAmount  = $taxable * ((float) $quotationRecord['tax_rate'] / 100);
$grandTotal = $taxable + $taxAmount;

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($quotationRecord['status'] === 'approved' ? '<a class="light-action" href="../sales/new.php?quote_id=' . (int) $quotationRecord['id'] . '">＋ Create sales order</a>' : '')
    . '<a class="primary" href="new.php?id=' . (int) $quotationRecord['id'] . '">Edit</a>';

$flow = ['draft', 'sent', 'approved'];
$flowLabels = ['draft' => 'Draft', 'sent' => 'Sent', 'approved' => 'Approved'];
$currentIdx = array_search($quotationRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>
<style>
  .quote-summary-box { max-width:340px; margin-left:auto; margin-top:14px; background:#f7f9fc; border:1px solid #dce5ee; border-radius:10px; padding:14px 16px; display:grid; gap:8px; }
  .quote-summary-row { display:flex; justify-content:space-between; gap:12px; font-size:.92rem; color:#41566d; }
  .quote-summary-row.total { border-top:1px solid #dce5ee; padding-top:8px; margin-top:4px; font-size:1.05rem; font-weight:700; color:#172942; }
  .terms-readonly { list-style:none; padding:0; margin:0; display:grid; gap:8px; }
  .terms-readonly li { padding:10px 12px; border:1px solid #e5ecf3; border-radius:8px; background:#f7f9fc; font-size:.92rem; }
</style>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($quotationRecord['code']) ?></strong> ·
      <span class="badge <?= $quotationRecord['status'] === 'draft' ? 'warn' : '' ?>" id="recordStatusBadge">
        <?= htmlspecialchars(ucfirst($quotationRecord['status'])) ?>
      </span>
    </div>
  </div>

  <div class="tabs" role="tablist" aria-label="Record sections">
    <button type="button" role="tab" data-tab="overview" class="<?= $activeTab === 'overview' ? 'current' : '' ?>">Overview</button>
    <button type="button" role="tab" data-tab="documents" class="<?= $activeTab === 'documents' ? 'current' : '' ?>">Documents and photos</button>
    <button type="button" role="tab" data-tab="workflow" class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Approval workflow</button>
    <button type="button" role="tab" data-tab="audit" class="<?= $activeTab === 'audit' ? 'current' : '' ?>">Audit history</button>
  </div>

  <!-- Tab 1: Overview -->
  <div class="tab-body" data-tab-panel="overview" <?= $activeTab !== 'overview' ? 'hidden' : '' ?>>
    <section class="record-section">
      <h2>Core details</h2>
      <dl class="record-facts">
        <div><dt>Quote number</dt><dd><?= htmlspecialchars($quotationRecord['code']) ?></dd></div>
        <div><dt>Contract reference</dt><dd><?= htmlspecialchars($quotationRecord['contract_reference']) ?></dd></div>
        <div><dt>Agent application</dt><dd><?= htmlspecialchars($quotationRecord['agentName']) ?></dd></div>
        <div><dt>Date / Start date</dt><dd><?= htmlspecialchars($quotationRecord['contract_start_date']) ?></dd></div>
        <div><dt>Due / End date</dt><dd><?= htmlspecialchars($quotationRecord['contract_end_date']) ?></dd></div>
        <div><dt>Valid until</dt><dd><?= htmlspecialchars($quotationRecord['valid_until']) ?></dd></div>
        <div><dt>Validity (days)</dt><dd><?= (int) $quotationRecord['validity'] ?></dd></div>
        <div><dt>Currency</dt><dd><?= htmlspecialchars($quotationRecord['currency']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:20px;">
      <h2>Vehicle lines</h2>
      <div class="tablebox aligned-table">
        <table>
          <thead>
            <tr>
              <th>Vehicle</th>
              <th class="number-cell">Quantity</th>
              <th class="number-cell">Unit price (TZS)</th>
              <th class="number-cell">Amount (TZS)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($quotationRecord['items'] as $item):
              $lineTotal = $item['quantity'] * $item['unit_price'];
            ?>
              <tr>
                <td>
                  <strong><?= htmlspecialchars($item['model']) ?></strong>
                  <?php if (!empty($item['manufacturer'])): ?>
                    <div class="muted" style="font-size:.82rem;"><?= htmlspecialchars($item['manufacturer']) ?></div>
                  <?php endif; ?>
                </td>
                <td class="number-cell"><?= (int) $item['quantity'] ?></td>
                <td class="number-cell">TZS <?= number_format((float) $item['unit_price']) ?></td>
                <td class="number-cell"><strong>TZS <?= number_format((float) $lineTotal) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="quote-summary-box">
        <div class="quote-summary-row"><span>Subtotal</span><strong>TZS <?= number_format($subtotal) ?></strong></div>
        <div class="quote-summary-row"><span>Discount</span><span>TZS <?= number_format($discount) ?></span></div>
        <div class="quote-summary-row"><span>Taxable amount</span><span>TZS <?= number_format($taxable) ?></span></div>
        <div class="quote-summary-row"><span>Tax (<?= (float) $quotationRecord['tax_rate'] ?>%)</span><span>TZS <?= number_format($taxAmount) ?></span></div>
        <div class="quote-summary-row total"><span>Total amount (TZS)</span><strong>TZS <?= number_format($grandTotal) ?></strong></div>
      </div>
    </section>

    <section class="record-section" style="margin-top:20px;">
      <h2>Terms and conditions</h2>
      <ul class="terms-readonly">
        <?php foreach ($quotationRecord['terms'] as $termText): ?>
          <li>✓ &nbsp; <?= htmlspecialchars($termText) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>

    <?php if (!empty($quotationRecord['notes'])): ?>
      <section class="record-section" style="margin-top:20px;">
        <h2>Notes / Reason</h2>
        <p class="record-notes"><?= htmlspecialchars($quotationRecord['notes']) ?></p>
      </section>
    <?php endif; ?>
  </div>

  <!-- Tab 2: Documents and photos -->
  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <div class="evidence-grid">
      <figure>
        <a href="<?= $base ?>assets/images/<?= htmlspecialchars($quotationRecord['photo']) ?>" download="<?= htmlspecialchars($quotationRecord['photo']) ?>">
          <img src="<?= $base ?>assets/images/<?= htmlspecialchars($quotationRecord['photo']) ?>" alt="Quotation reference">
        </a>
        <figcaption>Vehicle reference</figcaption>
      </figure>
    </div>
    <h3>Attachment</h3>
    <div class="doc-list">
      <?php if (!empty($quotationRecord['attachments'])): ?>
        <?php foreach ($quotationRecord['attachments'] as $doc): ?>
          <a href="<?= htmlspecialchars($doc['file']) ?>" onclick="return false;">⌑ &nbsp; <?= htmlspecialchars($doc['name']) ?> <span>⇩</span></a>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="muted">No attachments</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Tab 3: Approval workflow -->
  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions">
          <?php if ($quotationRecord['status'] === 'draft'): ?>
            <button type="button" class="light-action decision-primary" data-action="send">Mark as sent</button>
            <button type="button" class="light-action" data-action="cancel">Cancel</button>
          <?php elseif ($quotationRecord['status'] === 'sent'): ?>
            <button type="button" class="light-action decision-primary" data-action="approve">Approve</button>
            <button type="button" class="light-action" data-action="reject">Reject</button>
          <?php endif; ?>
        </div>
      </div>

      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = '';
          if ($quotationRecord['status'] === $stepKey) {
            $cls = 'current';
          } elseif ($currentIdx !== false && $idx < $currentIdx) {
            $cls = 'passed';
          }
        ?>
          <li class="<?= $cls ?>" <?= $cls === 'current' ? 'aria-current="step"' : '' ?>>
            <?= htmlspecialchars($flowLabels[$stepKey]) ?>
          </li>
        <?php endforeach; ?>
      </ol>

      <div id="decision-inline">
        <div class="fields" style="margin-top:12px;">
          <label class="span">Decision note
            <textarea id="decisionNote" rows="2" maxlength="700" placeholder="Enter decision note..."></textarea>
          </label>
        </div>
        <p id="transitionMessage" role="alert"></p>
      </div>
    </section>
  </div>

  <!-- Tab 4: Audit history -->
  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Actor</th>
            <th>Action</th>
            <th>Before</th>
            <th>After</th>
            <th>Notes</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($quotationRecord['audit'] as $ev): ?>
            <tr>
              <td class="audit-cell"><?= htmlspecialchars($ev['date']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['actor']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['action']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['before'] ?: '—') ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['after'] ?: '—') ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['notes'] ?: '—') ?></td>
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
  const quotationId = <?= (int) $quotationRecord['id'] ?>;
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
    const note = $('#decisionNote').val().trim();

    if (action === 'reject' && note.length < 3) {
      $msg.attr('class', 'notice danger').text('Decision note is required when rejecting.');
      $('#decisionNote').focus();
      return;
    }

    const endpoint = (action === 'send' || action === 'cancel')
      ? '/api/v1/admin/vehicle-quotations/' + quotationId + '/' + action
      : '/api/v1/agency/vehicle-quotations/' + quotationId + '/' + action;

    console.log('Quotation transition ->', endpoint, { decision_note: note || null });
    const nextLabel = action === 'send' ? 'Sent' : (action === 'approve' ? 'Approved' : (action === 'reject' ? 'Rejected' : 'Cancelled'));
    $('#recordStatusBadge').attr('class', 'badge ' + (action === 'reject' || action === 'cancel' ? 'fail' : '')).text(nextLabel);
    $msg.attr('class', 'notice success').text('Status updated to "' + nextLabel + '" (static demo mode).');
    $('#toast').text('Quotation "' + action + '" prepared.');
  });
});
</script>
</body>
</html>

