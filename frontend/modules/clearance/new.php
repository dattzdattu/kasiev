<?php
$base        = '../../';
$clearanceId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $clearanceId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Clearance and ownership';
$activePage  = 'clearance';
$crumb       = 'Leasing';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

$leases   = [['id' => 1, 'name' => 'LEASE-TEST-001 · Dattaraj']];
$vehicles = [['id' => 1, 'name' => 'T123ABC · MM City E2']];
$drivers  = [['id' => 1, 'name' => 'Dattaraj (DRV-WN6AEGEKCS)']];

$clearanceRecord = $isEdit ? [
    'id'           => $clearanceId,
    'name'         => 'Dattaraj · Title Transfer',
    'leaseRef'     => 1,
    'vehicleRef'   => 1,
    'driverRef'    => 1,
    'date'         => '2026-12-14',
    'transferDate' => '2026-12-18',
    'amount'       => 10000,
    'authority'    => 'TRA Tanzania',
    'certificate'  => 'CERT-TZ-2026-01',
    'checklist'    => 'All instalments cleared; no open arrears or exceptions.',
    'notes'        => 'Ready for final title transfer.',
] : [
    'id'           => 0,
    'name'         => '',
    'leaseRef'     => '',
    'vehicleRef'   => '',
    'driverRef'    => '',
    'date'         => date('Y-m-d'),
    'transferDate' => '',
    'amount'       => '',
    'authority'    => '',
    'certificate'  => '',
    'checklist'    => '',
    'notes'        => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="clearance" data-id="<?= (int) $clearanceRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Confirm all lease instalments are cleared and attach title transfer evidence before completing clearance.</span>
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
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($clearanceRecord['name']) ?>">
        </label>
        <label>Lease agreement *
          <select name="leaseRef" required>
            <option value="">—</option>
            <?php foreach ($leases as $l): ?>
              <option value="<?= (int) $l['id'] ?>" <?= (string) $clearanceRecord['leaseRef'] === (string) $l['id'] ? 'selected' : '' ?>><?= htmlspecialchars($l['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Vehicle *
          <select name="vehicleRef" required>
            <option value="">—</option>
            <?php foreach ($vehicles as $v): ?>
              <option value="<?= (int) $v['id'] ?>" <?= (string) $clearanceRecord['vehicleRef'] === (string) $v['id'] ? 'selected' : '' ?>><?= htmlspecialchars($v['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Driver *
          <select name="driverRef" required>
            <option value="">—</option>
            <?php foreach ($drivers as $d): ?>
              <option value="<?= (int) $d['id'] ?>" <?= (string) $clearanceRecord['driverRef'] === (string) $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Date *
          <input type="date" name="date" required value="<?= htmlspecialchars($clearanceRecord['date']) ?>">
        </label>
        <label>Transfer date
          <input type="date" name="transferDate" value="<?= htmlspecialchars($clearanceRecord['transferDate']) ?>">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Amount (TZS) *
          <input type="number" name="amount" min="1" max="999999999999" required value="<?= htmlspecialchars((string) $clearanceRecord['amount']) ?>">
        </label>
        <label>Issuing authority
          <input type="text" name="authority" maxlength="150" value="<?= htmlspecialchars($clearanceRecord['authority']) ?>">
        </label>
        <label>Certificate reference
          <input type="text" name="certificate" maxlength="150" value="<?= htmlspecialchars($clearanceRecord['certificate']) ?>">
        </label>
        <label class="span">Checklist
          <input type="text" name="checklist" maxlength="150" value="<?= htmlspecialchars($clearanceRecord['checklist']) ?>">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($clearanceRecord['notes']) ?></textarea>
        </label>
        <label class="span">Attachment (Title transfer evidence)
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $clearanceRecord['id'] : 'list.php' ?>">Cancel</a>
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
      if (!form.elements.vehicleRef.value) { showError('Vehicle is required.', form.elements.vehicleRef); return false; }
      if (!form.elements.driverRef.value) { showError('Driver is required.', form.elements.driverRef); return false; }
      if (!form.elements.date.value) { showError('Date is required.', form.elements.date); return false; }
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
        ['Lease agreement', form.elements.leaseRef.selectedOptions[0]?.text || '—'],
        ['Vehicle', form.elements.vehicleRef.selectedOptions[0]?.text || '—'],
        ['Driver', form.elements.driverRef.selectedOptions[0]?.text || '—'],
        ['Amount (TZS)', form.elements.amount.value],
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
    console.log('Clearance payload:', {
      name: form.elements.name.value.trim(),
      leaseRef: form.elements.leaseRef.value,
      vehicleRef: form.elements.vehicleRef.value,
      driverRef: form.elements.driverRef.value,
      amount: Number(form.elements.amount.value),
      date: form.elements.date.value
    });
    $msg.attr('class', 'notice success').text('Clearance validated & payload ready (static demo mode).');
    $('#toast').text('Clearance validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

