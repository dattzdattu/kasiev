<?php
$base         = '../../';
$salesOrderId = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$activeTab    = $_GET['tab'] ?? 'overview';
$activePage   = 'sales';
$crumb        = 'Commercial';

$orders = [
    1 => [
        'id'                 => 1,
        'code'               => 'SO-00000001',
        'name'               => 'Fleet Supply Order Q1',
        'quoteCode'          => 'QTE-534534234',
        'agentName'          => 'Example Agency (AGT-002)',
        'contract_reference' => 'CONTRACT-543434',
        'order_date'         => '2026-12-10',
        'delivery_date'      => '2026-12-18',
        'currency'           => 'TZS',
        'discount_amount'    => 0,
        'tax_rate'           => 0,
        'status'             => 'completed',
        'notes'              => 'Vehicle supply order confirmed.',
        'items'              => [
            ['name' => 'MM City E2 · T123ABC',   'model' => 'MM City E2',  'quantity' => 1, 'unit_price' => 6200000],
            ['name' => 'MM Cargo E3 · T3233ABC', 'model' => 'MM Cargo E3', 'quantity' => 1, 'unit_price' => 7500000],
        ],
        'terms'              => [
            'Vehicle delivery within 14 days of cleared payment',
            '12-month manufacturer warranty on battery and drivetrain',
        ],
        'audit'              => [
            ['date' => '2026-12-10 07:54', 'actor' => 'Agency Owner', 'action' => 'sales_order.completed', 'before' => 'Confirmed', 'after' => 'Completed', 'notes' => 'Vehicles transferred to agency'],
        ],
    ],
];

$orderRecord = $orders[$salesOrderId] ?? $orders[1];
$title       = $orderRecord['name'];

$subtotal = 0;
foreach ($orderRecord['items'] as $item) {
    $subtotal += $item['quantity'] * $item['unit_price'];
}
$discount   = (float) $orderRecord['discount_amount'];
$taxable    = max(0, $subtotal - $discount);
$taxAmount  = $taxable * ((float) $orderRecord['tax_rate'] / 100);
$grandTotal = $taxable + $taxAmount;

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="light-action" href="../invoices/new.php?sales_order_id=' . (int) $orderRecord['id'] . '">＋ Create invoice</a>'
    . '<a class="primary" href="new.php?id=' . (int) $orderRecord['id'] . '">Edit</a>';

$flow = ['draft', 'confirmed', 'completed'];
$flowLabels = ['draft' => 'Draft', 'confirmed' => 'Confirmed', 'completed' => 'Completed'];
$currentIdx = array_search($orderRecord['status'], $flow, true);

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
      <strong><?= htmlspecialchars($orderRecord['code']) ?></strong> ·
      <span class="badge" id="recordStatusBadge"><?= htmlspecialchars(ucfirst($orderRecord['status'])) ?></span>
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
        <div><dt>Order number</dt><dd><?= htmlspecialchars($orderRecord['code']) ?></dd></div>
        <div><dt>Quotation</dt><dd><?= htmlspecialchars($orderRecord['quoteCode']) ?></dd></div>
        <div><dt>Contract reference</dt><dd><?= htmlspecialchars($orderRecord['contract_reference']) ?></dd></div>
        <div><dt>Agent application</dt><dd><?= htmlspecialchars($orderRecord['agentName']) ?></dd></div>
        <div><dt>Order date</dt><dd><?= htmlspecialchars($orderRecord['order_date']) ?></dd></div>
        <div><dt>Delivery date</dt><dd><?= htmlspecialchars($orderRecord['delivery_date']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:20px;">
      <h2>Vehicle lines</h2>
      <div class="tablebox aligned-table">
        <table>
          <thead>
            <tr>
              <th>Vehicle</th>
              <th>Model</th>
              <th class="number-cell">Quantity</th>
              <th class="number-cell">Unit price (TZS)</th>
              <th class="number-cell">Amount (TZS)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orderRecord['items'] as $item): ?>
              <tr>
                <td><strong><?= htmlspecialchars($item['name']) ?></strong></td>
                <td><?= htmlspecialchars($item['model']) ?></td>
                <td class="number-cell"><?= (int) $item['quantity'] ?></td>
                <td class="number-cell">TZS <?= number_format((float) $item['unit_price']) ?></td>
                <td class="number-cell"><strong>TZS <?= number_format((float) ($item['quantity'] * $item['unit_price'])) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="quote-summary-box">
        <div class="quote-summary-row"><span>Subtotal</span><strong>TZS <?= number_format($subtotal) ?></strong></div>
        <div class="quote-summary-row"><span>Discount</span><span>TZS <?= number_format($discount) ?></span></div>
        <div class="quote-summary-row"><span>Taxable amount</span><span>TZS <?= number_format($taxable) ?></span></div>
        <div class="quote-summary-row"><span>Tax (<?= (float) $orderRecord['tax_rate'] ?>%)</span><span>TZS <?= number_format($taxAmount) ?></span></div>
        <div class="quote-summary-row total"><span>Total amount (TZS)</span><strong>TZS <?= number_format($grandTotal) ?></strong></div>
      </div>
    </section>

    <section class="record-section" style="margin-top:20px;">
      <h2>Terms and conditions</h2>
      <ul class="terms-readonly">
        <?php foreach ($orderRecord['terms'] as $termText): ?>
          <li>✓ &nbsp; <?= htmlspecialchars($termText) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <div class="evidence-grid">
      <figure>
        <img src="<?= $base ?>assets/images/bike-detail.webp" alt="Vehicle reference">
        <figcaption>Vehicle reference</figcaption>
      </figure>
    </div>
    <h3>Attachment</h3>
    <div class="doc-list"><p class="muted">No attachments</p></div>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading"><h2 tabindex="-1">Record progress</h2></div>
      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $orderRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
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
          <?php foreach ($orderRecord['audit'] as $ev): ?>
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

