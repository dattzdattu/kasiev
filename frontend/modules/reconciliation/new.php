<?php
$base             = '../../';
$reconciliationId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit           = $reconciliationId > 0;
$title            = ($isEdit ? 'Edit record' : 'New record') . ' · Reconciliation';
$activePage       = 'reconciliation';
$crumb            = 'Finance';
$isEditor         = true;
$actionsHtml      = '<a class="light-action" href="list.php">← Back</a>';

$payments = [
    ['id' => 1, 'name' => 'PAY-001 · TZS 3,000 (TEST-PAY-001)'],
    ['id' => 2, 'name' => 'PAY-002 · TZS 2,000 (TEST-PAY-002)'],
];

$reconciliationRecord = $isEdit ? [
    'id'             => $reconciliationId,
    'name'           => 'PAY-001 · M-Pesa Settlement',
    'paymentRef'     => 1,
    'statement'      => 'MPESA-STMT-20261210',
    'settlementDate' => '2026-12-10',
    'method'         => 'Mobile money',
    'channel'        => 'M-Pesa',
    'reference'      => 'TEST-PAY-001',
    'date'           => '2026-12-10',
    'amount'         => 3000,
    'fee'            => 0,
    'variance'       => 0,
    'notes'          => 'Matched cleanly.',
] : [
    'id'             => 0,
    'name'           => '',
    'paymentRef'     => '',
    'statement'      => '',
    'settlementDate' => date('Y-m-d'),
    'method'         => 'Mobile money',
    'channel'        => 'M-Pesa',
    'reference'      => '',
    'date'           => date('Y-m-d'),
    'amount'         => '',
    'fee'            => 0,
    'variance'       => 0,
    'notes'          => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="reconciliation" data-id="<?= (int) $reconciliationRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Match the payment reference and amount to the settlement statement. Matched status requires zero variance.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Terms and additional details</span>
      <span><b>3</b>Evidence and review</span>
    </div>

    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($reconciliationRecord['name']) ?>">
        </label>
        <label>Payment *
          <select name="paymentRef" required>
            <option value="">—</option>
            <?php foreach ($payments as $p): ?>
              <option value="<?= (int) $p['id'] ?>" <?= (string) $reconciliationRecord['paymentRef'] === (string) $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Statement reference *
          <input type="text" name="statement" maxlength="100" required value="<?= htmlspecialchars($reconciliationRecord['statement']) ?>">
        </label>
        <label>Settlement date
          <input type="date" name="settlementDate" value="<?= htmlspecialchars($reconciliationRecord['settlementDate']) ?>">
        </label>
        <label>Payment channel *
          <select name="channel" required>
            <?php foreach (['M-Pesa', 'Airtel Money', 'Mixx by Yas', 'Bank Transfer'] as $ch): ?>
              <option value="<?= $ch ?>" <?= $reconciliationRecord['channel'] === $ch ? 'selected' : '' ?>><?= $ch ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Method
          <input type="text" name="method" maxlength="150" value="<?= htmlspecialchars($reconciliationRecord['method']) ?>">
        </label>
        <label>External reference *
          <input type="text" name="reference" maxlength="150" required value="<?= htmlspecialchars($reconciliationRecord['reference']) ?>">
        </label>
        <label>Date
          <input type="date" name="date" value="<?= htmlspecialchars($reconciliationRecord['date']) ?>">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Amount (TZS) *
          <input type="number" name="amount" min="1" max="999999999999" required value="<?= htmlspecialchars((string) $reconciliationRecord['amount']) ?>">
        </label>
        <label>Fee (TZS)
          <input type="number" name="fee" min="0" max="999999999" value="<?= htmlspecialchars((string) $reconciliationRecord['fee']) ?>">
        </label>
        <label>Variance (TZS)
          <input type="number" name="variance" min="-999999999" max="999999999" value="<?= htmlspecialchars((string) $reconciliationRecord['variance']) ?>">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($reconciliationRecord['notes']) ?></textarea>
        </label>
        <label class="span">Attachment (Settlement statement)
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $reconciliationRecord['id'] : 'list.php' ?>">Cancel</a>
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

  function validateStep(currentStep) {
    $msg.attr('class', '').text('');
    if (currentStep === 0) {
      if (!form.elements.name.value.trim()) { showError('Name is required.', form.elements.name); return false; }
      if (!form.elements.paymentRef.value) { showError('Payment is required.', form.elements.paymentRef); return false; }
      if (!form.elements.statement.value.trim()) { showError('Statement reference is required.', form.elements.statement); return false; }
      if (!form.elements.reference.value.trim()) { showError('External reference is required.', form.elements.reference); return false; }
    }
    if (currentStep === 1) {
      const amt = Number(form.elements.amount.value);
      if (!amt || amt <= 0) { showError('Amount (TZS) must be positive.', form.elements.amount); return false; }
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
        ['Statement reference', form.elements.statement.value.trim()],
        ['Amount (TZS)', form.elements.amount.value],
        ['Variance (TZS)', form.elements.variance.value || '0'],
      ];
      $('#wizardReview').html(items.map(function (p) {
        return '<div><small>' + p[0] + '</small><b>' + p[1] + '</b></div>';
      }).join(''));
    }
  }

  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { setStep(Math.max(0, step - 1)); });
  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0) || !validateStep(1)) return;
    console.log('Reconciliation payload:', {
      name: form.elements.name.value.trim(),
      paymentRef: form.elements.paymentRef.value,
      statement: form.elements.statement.value.trim(),
      amount: Number(form.elements.amount.value),
      variance: Number(form.elements.variance.value || 0)
    });
    $msg.attr('class', 'notice success').text('Reconciliation validated & payload ready (static demo mode).');
    $('#toast').text('Reconciliation validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

