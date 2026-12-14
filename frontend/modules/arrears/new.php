<?php
$base        = '../../';
$arrearsId   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $arrearsId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Arrears and recovery';
$activePage  = 'arrears';
$crumb       = 'Finance';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

$leases = [
    ['id' => 1, 'name' => 'LEASE-TEST-001 · Dattaraj'],
];

$arrearsRecord = $isEdit ? [
    'id'          => $arrearsId,
    'name'        => 'Dattaraj · Overdue Instalments',
    'leaseRef'    => 1,
    'amount'      => 2000,
    'due'         => '2026-12-11',
    'contact'     => '+255700123456',
    'priority'    => 'High',
    'reminder'    => 'SMS / Call',
    'nextContact' => '2026-12-15',
    'reason'      => 'Missed 2 daily instalments.',
    'notes'       => 'Assigned to Collection Agent for follow-up.',
] : [
    'id'          => 0,
    'name'        => '',
    'leaseRef'    => '',
    'amount'      => '',
    'due'         => date('Y-m-d'),
    'contact'     => '',
    'priority'    => 'Medium',
    'reminder'    => 'SMS',
    'nextContact' => date('Y-m-d', strtotime('+1 day')),
    'reason'      => '',
    'notes'       => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="arrears" data-id="<?= (int) $arrearsRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Assign overdue accounts to a collection agent, log follow-ups, and record dated promises to pay.</span>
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
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($arrearsRecord['name']) ?>">
        </label>
        <label>Lease agreement *
          <select name="leaseRef" required>
            <option value="">—</option>
            <?php foreach ($leases as $l): ?>
              <option value="<?= (int) $l['id'] ?>" <?= (string) $arrearsRecord['leaseRef'] === (string) $l['id'] ? 'selected' : '' ?>><?= htmlspecialchars($l['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Amount (TZS) *
          <input type="number" name="amount" min="1" max="999999999999" required value="<?= htmlspecialchars((string) $arrearsRecord['amount']) ?>">
        </label>
        <label>Due date *
          <input type="date" name="due" required value="<?= htmlspecialchars($arrearsRecord['due']) ?>">
        </label>
        <label>Contact *
          <input type="tel" name="contact" maxlength="30" required value="<?= htmlspecialchars($arrearsRecord['contact']) ?>">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Priority
          <select name="priority">
            <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $p): ?>
              <option value="<?= $p ?>" <?= $arrearsRecord['priority'] === $p ? 'selected' : '' ?>><?= $p ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Reminder channel
          <input type="text" name="reminder" maxlength="150" value="<?= htmlspecialchars($arrearsRecord['reminder']) ?>">
        </label>
        <label>Next contact
          <input type="date" name="nextContact" value="<?= htmlspecialchars($arrearsRecord['nextContact']) ?>">
        </label>
        <label>Reason
          <input type="text" name="reason" maxlength="150" value="<?= htmlspecialchars($arrearsRecord['reason']) ?>">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($arrearsRecord['notes']) ?></textarea>
        </label>
        <label class="span">Attachment
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $arrearsRecord['id'] : 'list.php' ?>">Cancel</a>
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
      const amt = Number(form.elements.amount.value);
      if (!amt || amt <= 0) { showError('Amount (TZS) must be positive.', form.elements.amount); return false; }
      if (!form.elements.due.value) { showError('Due date is required.', form.elements.due); return false; }
      if (form.elements.contact.value.replace(/\D/g, '').length < 7) {
        showError('Valid contact phone is required (min 7 digits).', form.elements.contact);
        return false;
      }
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
        ['Lease agreement', form.elements.leaseRef.selectedOptions[0]?.text || '—'],
        ['Amount (TZS)', form.elements.amount.value],
        ['Priority', form.elements.priority.value],
        ['Next contact', form.elements.nextContact.value || '—'],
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
    console.log('Arrears payload:', {
      name: form.elements.name.value.trim(),
      leaseRef: form.elements.leaseRef.value,
      amount: Number(form.elements.amount.value),
      due: form.elements.due.value,
      priority: form.elements.priority.value,
      nextContact: form.elements.nextContact.value
    });
    $msg.attr('class', 'notice success').text('Arrears case validated & payload ready (static demo mode).');
    $('#toast').text('Arrears case validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

