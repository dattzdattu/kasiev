<?php
$base        = '../../';
$handoverId  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $handoverId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Vehicle handovers';
$activePage  = 'handovers';
$crumb       = 'Leasing';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

$leases = [
    ['id' => 1, 'name' => 'LEASE-TEST-001 · Dattaraj'],
    ['id' => 2, 'name' => 'LSE-2026-002 · Hassan Mwinyi'],
];

$vehicles = [
    ['id' => 1, 'name' => 'T123ABC · MM City E2'],
    ['id' => 2, 'name' => 'T3233ABC · MM Cargo E3'],
];

$drivers = [
    ['id' => 1, 'name' => 'Dattaraj (DRV-WN6AEGEKCS)'],
    ['id' => 2, 'name' => 'Hassan Mwinyi (DRV-APP-102)'],
];

$handoverRecord = $isEdit ? [
    'id'        => $handoverId,
    'name'      => 'Dattaraj · MM City E2 Handover',
    'leaseRef'  => 1,
    'vehicleRef'=> 1,
    'driverRef' => 1,
    'date'      => '2026-12-08',
    'site'      => 'Dar es Salaam Depot',
    'receiver'  => 'Dattaraj',
    'condition' => 'New',
    'odometer'  => 562,
    'battery'   => 95,
    'keys'      => 2,
    'charger'   => 'CHG-TZ-4401',
    'checklist' => 'Lights, brakes, tyres, tracker, and charger verified.',
    'notes'     => 'Handed over in good condition.',
] : [
    'id'        => 0,
    'name'      => '',
    'leaseRef'  => '',
    'vehicleRef'=> '',
    'driverRef' => '',
    'date'      => date('Y-m-d'),
    'site'      => '',
    'receiver'  => '',
    'condition' => 'New',
    'odometer'  => 0,
    'battery'   => 100,
    'keys'      => 2,
    'charger'   => '',
    'checklist' => '',
    'notes'     => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="handovers" data-id="<?= (int) $handoverRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Complete pre-delivery inspection checks and obtain handover evidence before activating the lease.</span>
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
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($handoverRecord['name']) ?>">
        </label>

        <label>Lease agreement *
          <select name="leaseRef" required>
            <option value="">—</option>
            <?php foreach ($leases as $l): ?>
              <option value="<?= (int) $l['id'] ?>" <?= (string) $handoverRecord['leaseRef'] === (string) $l['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($l['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Vehicle *
          <select name="vehicleRef" required>
            <option value="">—</option>
            <?php foreach ($vehicles as $v): ?>
              <option value="<?= (int) $v['id'] ?>" <?= (string) $handoverRecord['vehicleRef'] === (string) $v['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($v['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Driver *
          <select name="driverRef" required>
            <option value="">—</option>
            <?php foreach ($drivers as $d): ?>
              <option value="<?= (int) $d['id'] ?>" <?= (string) $handoverRecord['driverRef'] === (string) $d['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($d['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Date *
          <input type="date" name="date" required value="<?= htmlspecialchars($handoverRecord['date']) ?>">
        </label>

        <label>Site
          <input type="text" name="site" maxlength="150" value="<?= htmlspecialchars($handoverRecord['site']) ?>">
        </label>

        <label>Recipient
          <input type="text" name="receiver" maxlength="150" value="<?= htmlspecialchars($handoverRecord['receiver']) ?>">
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Vehicle condition
          <select name="condition">
            <?php foreach (['New', 'Good', 'Inspection required'] as $cond): ?>
              <option value="<?= $cond ?>" <?= $handoverRecord['condition'] === $cond ? 'selected' : '' ?>><?= $cond ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Odometer (km)
          <input type="number" name="odometer" min="0" value="<?= (int) $handoverRecord['odometer'] ?>">
        </label>

        <label>Battery (%)
          <input type="number" name="battery" min="0" max="100" value="<?= (int) $handoverRecord['battery'] ?>">
        </label>

        <label>Keys issued (0–10)
          <input type="number" name="keys" min="0" max="10" value="<?= (int) $handoverRecord['keys'] ?>">
        </label>

        <label>Charger serial
          <input type="text" name="charger" maxlength="150" value="<?= htmlspecialchars($handoverRecord['charger']) ?>">
        </label>

        <label class="span">Checklist
          <input type="text" name="checklist" maxlength="150" value="<?= htmlspecialchars($handoverRecord['checklist']) ?>">
        </label>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($handoverRecord['notes']) ?></textarea>
        </label>

        <label class="span">Attachment
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>

        <label class="span">Vehicle photos
          <input type="file" name="gallery" multiple accept="image/jpeg,image/png,image/webp">
          <small>JPEG / PNG / WebP · 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $handoverRecord['id'] : 'list.php' ?>">Cancel</a>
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
      if (!form.elements.leaseRef.value) { showError('Lease agreement is required.', form.elements.leaseRef); return false; }
      if (!form.elements.vehicleRef.value) { showError('Vehicle is required.', form.elements.vehicleRef); return false; }
      if (!form.elements.driverRef.value) { showError('Driver is required.', form.elements.driverRef); return false; }
      if (!form.elements.date.value) { showError('Date is required.', form.elements.date); return false; }
    }
    if (currentStep === 1) {
      const bat = form.elements.battery.value;
      const odo = form.elements.odometer.value;
      const keys = form.elements.keys.value;
      if (odo !== '' && Number(odo) < 0) { showError('Odometer must be nonnegative.', form.elements.odometer); return false; }
      if (bat !== '' && (Number(bat) < 0 || Number(bat) > 100)) { showError('Battery (%) must be 0–100.', form.elements.battery); return false; }
      if (keys !== '' && (Number(keys) < 0 || Number(keys) > 10)) { showError('Keys issued must be 0–10.', form.elements.keys); return false; }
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
        ['Condition', form.elements.condition.value],
        ['Battery (%)', form.elements.battery.value + '%'],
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
    console.log('Handover payload:', {
      name: form.elements.name.value.trim(),
      leaseRef: form.elements.leaseRef.value,
      vehicleRef: form.elements.vehicleRef.value,
      driverRef: form.elements.driverRef.value,
      odometer: Number(form.elements.odometer.value),
      battery: Number(form.elements.battery.value),
      date: form.elements.date.value
    });
    $msg.attr('class', 'notice success').text('Handover validated & payload ready (static demo mode).');
    $('#toast').text('Handover validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

