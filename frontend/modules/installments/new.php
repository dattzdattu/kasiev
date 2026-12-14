<?php
$base          = '../../';
$installmentId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit        = $installmentId > 0;
$title         = ($isEdit ? 'Edit record' : 'New record') . ' · Instalment schedule';
$activePage    = 'installments';
$crumb         = 'Finance';
$isEditor      = true;
$actionsHtml   = '<a class="light-action" href="list.php">← Back</a>';

$leases = [
    ['id' => 1, 'name' => 'LEASE-TEST-001 · Dattaraj'],
];

$installmentRecord = $isEdit ? [
    'id'           => $installmentId,
    'name'         => 'Dattaraj · 4/10',
    'leaseRef'     => 1,
    'sequence'     => 4,
    'amount'       => 1000,
    'due'          => '2026-12-11',
    'expectedDate' => '2026-12-11',
    'notes'        => 'Daily scheduled instalment.',
] : [
    'id'           => 0,
    'name'         => '',
    'leaseRef'     => '',
    'sequence'     => 1,
    'amount'       => '',
    'due'          => date('Y-m-d'),
    'expectedDate' => date('Y-m-d'),
    'notes'        => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="installments" data-id="<?= (int) $installmentRecord['id'] ?>" data-step="0" novalidate>
    <div class="editor-guidance">
      <span>Scheduled dues are generated from active lease agreements and updated as payments are allocated.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Evidence and review</span>
    </div>

    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($installmentRecord['name']) ?>">
        </label>
        <label>Lease agreement *
          <select name="leaseRef" required>
            <option value="">—</option>
            <?php foreach ($leases as $l): ?>
              <option value="<?= (int) $l['id'] ?>" <?= (string) $installmentRecord['leaseRef'] === (string) $l['id'] ? 'selected' : '' ?>><?= htmlspecialchars($l['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Instalment number *
          <input type="number" name="sequence" min="1" max="3660" required value="<?= (int) $installmentRecord['sequence'] ?>">
        </label>
        <label>Amount (TZS) *
          <input type="number" name="amount" min="1" max="999999999999" required value="<?= htmlspecialchars((string) $installmentRecord['amount']) ?>">
        </label>
        <label>Due date *
          <input type="date" name="due" required value="<?= htmlspecialchars($installmentRecord['due']) ?>">
        </label>
        <label>Expected date
          <input type="date" name="expectedDate" value="<?= htmlspecialchars($installmentRecord['expectedDate']) ?>">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($installmentRecord['notes']) ?></textarea>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $installmentRecord['id'] : 'list.php' ?>">Cancel</a>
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
      if (!form.elements.leaseRef.value) { showError('Lease agreement is required.', form.elements.leaseRef); return false; }
      const seq = Number(form.elements.sequence.value);
      if (!seq || seq < 1) { showError('Instalment number must be >= 1.', form.elements.sequence); return false; }
      const amt = Number(form.elements.amount.value);
      if (!amt || amt <= 0) { showError('Amount (TZS) must be positive.', form.elements.amount); return false; }
      if (!form.elements.due.value) { showError('Due date is required.', form.elements.due); return false; }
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
    $('#wizardNext').prop('hidden', step === 1);
    $('#wizardSave').prop('hidden', step !== 1);
    if (step === 1) {
      const items = [
        ['Name', form.elements.name.value.trim()],
        ['Lease agreement', form.elements.leaseRef.selectedOptions[0]?.text || '—'],
        ['Instalment #', form.elements.sequence.value],
        ['Amount (TZS)', form.elements.amount.value],
        ['Due date', form.elements.due.value],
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
    if (!validateStep(0)) return;
    console.log('Installment payload:', {
      name: form.elements.name.value.trim(),
      leaseRef: form.elements.leaseRef.value,
      sequence: Number(form.elements.sequence.value),
      amount: Number(form.elements.amount.value),
      due: form.elements.due.value
    });
    $msg.attr('class', 'notice success').text('Instalment validated & payload ready (static demo mode).');
    $('#toast').text('Instalment validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

