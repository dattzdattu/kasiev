<?php
$base        = '../../';
$paymentId   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $paymentId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Payments and receipts';
$activePage  = 'payments';
$crumb       = 'Finance';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

$leases = [
    ['id' => 1, 'name' => 'LEASE-TEST-001 · Dattaraj'],
];

$invoices = [
    ['id' => 1, 'name' => 'INV-00000001 · Example Agency'],
];

$channels = [
    'mpesa'         => 'M-Pesa',
    'airtel_money'  => 'Airtel Money',
    'mixx_by_yas'   => 'Mixx by Yas',
    'bank_transfer' => 'Bank Transfer',
    'cash'          => 'Cash',
];

$paymentRecord = $isEdit ? [
    'id'          => $paymentId,
    'name'        => 'Dattaraj · Lease Collection',
    'leaseRef'    => 1,
    'saleRef'     => '',
    'amount'      => 3000,
    'channel'     => 'mpesa',
    'method'      => 'Mobile money',
    'date'        => '2026-12-10',
    'currency'    => 'TZS',
    'reference'   => 'TEST-PAY-001',
    'payer'       => 'Dattaraj',
    'settledDate' => '2026-12-10',
    'notes'       => 'Driver mobile payment.',
] : [
    'id'          => 0,
    'name'        => '',
    'leaseRef'    => '',
    'saleRef'     => '',
    'amount'      => '',
    'channel'     => 'mpesa',
    'method'      => 'Mobile money',
    'date'        => date('Y-m-d'),
    'currency'    => 'TZS',
    'reference'   => '',
    'payer'       => '',
    'settledDate' => '',
    'notes'       => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="payments" data-id="<?= (int) $paymentRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Check the payment amount and reference against the linked lease or invoice before confirming.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Terms and additional details</span>
      <span><b>3</b>Evidence and review</span>
    </div>

    <!-- Step 1: Core details -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($paymentRecord['name']) ?>">
        </label>

        <label>Lease agreement
          <select name="leaseRef">
            <option value="">—</option>
            <?php foreach ($leases as $l): ?>
              <option value="<?= (int) $l['id'] ?>" <?= (string) $paymentRecord['leaseRef'] === (string) $l['id'] ? 'selected' : '' ?>><?= htmlspecialchars($l['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Sales invoice
          <select name="saleRef">
            <option value="">—</option>
            <?php foreach ($invoices as $inv): ?>
              <option value="<?= (int) $inv['id'] ?>" <?= (string) $paymentRecord['saleRef'] === (string) $inv['id'] ? 'selected' : '' ?>><?= htmlspecialchars($inv['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Amount (TZS) *
          <input type="number" name="amount" min="1" max="9999999999" required value="<?= htmlspecialchars((string) $paymentRecord['amount']) ?>">
        </label>

        <label>Payment channel *
          <select name="payment_method" required>
            <?php foreach ($channels as $code => $label): ?>
              <option value="<?= $code ?>" <?= $paymentRecord['channel'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Method
          <input type="text" name="method" maxlength="150" value="<?= htmlspecialchars($paymentRecord['method']) ?>">
        </label>

        <label>Date *
          <input type="date" name="date" required value="<?= htmlspecialchars($paymentRecord['date']) ?>">
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Currency
          <select name="currency">
            <option value="TZS" selected>TZS</option>
          </select>
        </label>

        <label>External reference *
          <input type="text" name="reference" maxlength="120" required value="<?= htmlspecialchars($paymentRecord['reference']) ?>">
        </label>

        <label>Payer
          <input type="text" name="payer" maxlength="150" value="<?= htmlspecialchars($paymentRecord['payer']) ?>">
        </label>

        <label>Paid date
          <input type="date" name="settledDate" value="<?= htmlspecialchars($paymentRecord['settledDate']) ?>">
        </label>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($paymentRecord['notes']) ?></textarea>
        </label>

        <label class="span">Attachment
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $paymentRecord['id'] : 'list.php' ?>">Cancel</a>
      <div class="row">
        <button type="button" id="wizardPrev" hidden>Back</button>
        <button type="button" class="primary" id="wizardNext">Continue</button>
        <button type="submit" class="primary wizard-save" id="wizardSave" hidden>Save record</button>
      </div>
    </div>

    <p id="formMessage" role="alert"></p>
  </form>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const form = document.getElementById('editor');
  const $msg = $('#formMessage');
  let step = 0;

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  function clearError() {
    $msg.attr('class', '').text('');
  }

  function validateStep(currentStep) {
    clearError();
    if (currentStep === 0) {
      if (!form.elements.name.value.trim()) { showError('Name is required.', form.elements.name); return false; }
      const hasLease = Boolean(form.elements.leaseRef.value);
      const hasSale = Boolean(form.elements.saleRef.value);
      if (hasLease === hasSale) {
        showError('Select exactly one Lease agreement or Sales invoice.', form.elements.leaseRef);
        return false;
      }
      const amt = Number(form.elements.amount.value);
      if (!amt || amt <= 0) { showError('Amount (TZS) must be positive.', form.elements.amount); return false; }
      if (!form.elements.payment_method.value) { showError('Payment channel is required.', form.elements.payment_method); return false; }
      if (!form.elements.date.value) { showError('Date is required.', form.elements.date); return false; }
    }
    if (currentStep === 1) {
      if (!form.elements.reference.value.trim()) { showError('External reference is required.', form.elements.reference); return false; }
    }
    return true;
  }

  function setStep(nextStep) {
    step = nextStep;
    form.dataset.step = String(step);
    $('.wizard-page').attr('hidden', true).eq(step).removeAttr('hidden');
    $('.wizard-header span').removeClass('selected').removeAttr('aria-current')
      .eq(step).addClass('selected').attr('aria-current', 'step');
    $('#wizardPrev').prop('hidden', step === 0);
    $('#wizardNext').prop('hidden', step === 2);
    $('#wizardSave').prop('hidden', step !== 2);
    if (step === 2) {
      const items = [
        ['Name', form.elements.name.value.trim()],
        ['Amount (TZS)', form.elements.amount.value],
        ['Channel', form.elements.payment_method.selectedOptions[0]?.text || '—'],
        ['External reference', form.elements.reference.value.trim()],
        ['Date', form.elements.date.value],
      ];
      $('#wizardReview').html(items.map(function (p) {
        return '<div><small>' + p[0] + '</small><b>' + p[1] + '</b></div>';
      }).join(''));
    }
  }

  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { clearError(); setStep(Math.max(0, step - 1)); });
  $(form).on('input change', clearError);
  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0) || !validateStep(1)) return;

    /* Payload aligned to SubmitDriverPaymentRequest / agency payment endpoints */
    const payload = {
      amount: Number(form.elements.amount.value),
      payment_method: form.elements.payment_method.value,
      reference: form.elements.reference.value.trim()
    };
    console.log('Payment payload:', payload);
    $msg.attr('class', 'notice success').text('Payment validated & payload ready (static demo mode).');
    $('#toast').text('Payment validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

