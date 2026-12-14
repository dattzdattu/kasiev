<?php
$base        = '../../';
$vehicleId   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $vehicleId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Vehicle inventory';
$activePage  = 'vehicles';
$crumb       = 'Commercial';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

$regions = [
    ['id' => 1, 'name' => 'Dar es Salaam'],
    ['id' => 2, 'name' => 'Dodoma'],
    ['id' => 3, 'name' => 'Arusha'],
    ['id' => 4, 'name' => 'Mwanza'],
    ['id' => 5, 'name' => 'Morogoro'],
    ['id' => 6, 'name' => 'Tanga'],
    ['id' => 7, 'name' => 'Mbeya'],
    ['id' => 8, 'name' => 'Kilimanjaro'],
];

/* Static record for edit mode (aligned with reference fields + kasiev.vehicles) */
$vehicleRecord = $isEdit ? [
    'id'                 => $vehicleId,
    'name'               => 'MM City E2',
    'model'              => 'MM City E2',
    'manufacturer'       => 'ENERSCI Motors',
    'year'               => '2026',
    'vin'                => 'VIN-TEST-001',
    'plate'              => 'T123ABC',
    'registrationState'  => 'Registered',
    'registrationDocRef' => 'REG-2026-001',
    'vehicleUse'         => 'Commercial passenger hire',
    'motor'              => '4.5',
    'serial'             => 'BAT-TZ-9001',
    'color'              => 'White',
    'payload'            => '350',
    'battery'            => '95',
    'odometer'           => '562',
    'condition'          => 'New',
    'region'             => 'Dar es Salaam',
    'supplier'           => 'ENERSCI Assembly TZ',
    'warranty'           => '2028-12-10',
    'amount'             => '6200000',
    'notes'              => 'Ready for fleet allocation.',
] : [
    'id'                 => 0,
    'name'               => '',
    'model'              => '',
    'manufacturer'       => '',
    'year'               => '2026',
    'vin'                => '',
    'plate'              => '',
    'registrationState'  => '',
    'registrationDocRef' => '',
    'vehicleUse'         => '',
    'motor'              => '',
    'serial'             => '',
    'color'              => '',
    'payload'            => '',
    'battery'            => '',
    'odometer'           => '0',
    'condition'          => '',
    'region'             => '',
    'supplier'           => '',
    'warranty'           => '',
    'amount'             => '',
    'notes'              => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="vehicles" data-id="<?= (int) $vehicleRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Identify the vehicle by chassis number and record its registration stage. A plate is required once registered.</span>
      <a target="_blank" rel="noopener noreferrer" href="https://oagmis.oag.go.tz/portal/acts/revised/272/download">Road Traffic Act</a>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Terms and additional details</span>
      <span><b>3</b>Evidence and review</span>
    </div>

    <!-- Step 1: Core details (matches reference recordSections.vehicles[0] + name) -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($vehicleRecord['name']) ?>">
        </label>

        <label>Vehicle model *
          <select name="model" required>
            <option value="">—</option>
            <?php foreach (['MM City E2', 'MM Cargo E3', 'Toyota Vitz', 'Toyota Corolla'] as $m): ?>
              <option value="<?= $m ?>" <?= $vehicleRecord['model'] === $m ? 'selected' : '' ?>><?= $m ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Manufacturer
          <input type="text" name="manufacturer" maxlength="120" value="<?= htmlspecialchars($vehicleRecord['manufacturer']) ?>">
        </label>

        <label>Model year
          <input type="number" name="year" min="2000" max="2035" value="<?= htmlspecialchars($vehicleRecord['year']) ?>">
        </label>

        <label>Chassis / VIN *
          <input type="text" name="vin" maxlength="80" required value="<?= htmlspecialchars($vehicleRecord['vin']) ?>">
        </label>

        <label>Registration plate
          <input type="text" name="plate" maxlength="40" value="<?= htmlspecialchars($vehicleRecord['plate']) ?>">
        </label>

        <label>Registration stage
          <select name="registrationState">
            <option value="">—</option>
            <?php foreach (['Unregistered stock', 'Registration pending', 'Registered'] as $stage): ?>
              <option value="<?= $stage ?>" <?= $vehicleRecord['registrationState'] === $stage ? 'selected' : '' ?>><?= $stage ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Registration certificate reference
          <input type="text" name="registrationDocRef" maxlength="100" value="<?= htmlspecialchars($vehicleRecord['registrationDocRef']) ?>">
        </label>

        <label>Intended vehicle use
          <select name="vehicleUse">
            <option value="">—</option>
            <?php foreach (['Commercial passenger hire', 'Commercial goods', 'Private use'] as $use): ?>
              <option value="<?= $use ?>" <?= $vehicleRecord['vehicleUse'] === $use ? 'selected' : '' ?>><?= $use ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Motor (kW)
          <input type="number" name="motor" min="0" max="1000" step="0.1" value="<?= htmlspecialchars($vehicleRecord['motor']) ?>">
        </label>

        <label>Battery serial
          <input type="text" name="serial" maxlength="150" value="<?= htmlspecialchars($vehicleRecord['serial']) ?>">
        </label>

        <label>Colour
          <input type="text" name="color" maxlength="50" value="<?= htmlspecialchars($vehicleRecord['color']) ?>">
        </label>

        <label>Payload (kg)
          <input type="number" name="payload" min="0" max="50000" value="<?= htmlspecialchars($vehicleRecord['payload']) ?>">
        </label>

        <label>Battery (%)
          <input type="number" name="battery" min="0" max="100" value="<?= htmlspecialchars($vehicleRecord['battery']) ?>">
        </label>

        <label>Odometer (km)
          <input type="number" name="odometer" min="0" value="<?= htmlspecialchars($vehicleRecord['odometer']) ?>">
        </label>

        <label>Vehicle condition
          <select name="condition">
            <option value="">—</option>
            <?php foreach (['New', 'Good', 'Inspection required'] as $cond): ?>
              <option value="<?= $cond ?>" <?= $vehicleRecord['condition'] === $cond ? 'selected' : '' ?>><?= $cond ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details (matches reference recordSections.vehicles[1]) -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Region *
          <select name="region" required>
            <option value="">—</option>
            <?php foreach ($regions as $r): ?>
              <option value="<?= htmlspecialchars($r['name']) ?>" <?= $vehicleRecord['region'] === $r['name'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($r['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Supplier
          <input type="text" name="supplier" maxlength="150" value="<?= htmlspecialchars($vehicleRecord['supplier']) ?>">
        </label>

        <label>Warranty expiry
          <input type="date" name="warranty" value="<?= htmlspecialchars($vehicleRecord['warranty']) ?>">
        </label>

        <label>Amount (TZS) *
          <input type="number" name="amount" min="0" max="999999999999" required value="<?= htmlspecialchars($vehicleRecord['amount']) ?>">
        </label>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($vehicleRecord['notes']) ?></textarea>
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
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $vehicleRecord['id'] : 'list.php' ?>">Cancel</a>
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
  const isEdit = <?= $isEdit ? 'true' : 'false' ?>;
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
      const name = form.elements.name.value.trim();
      const model = form.elements.model.value;
      const vin = form.elements.vin.value.trim();
      const plate = form.elements.plate.value.trim();
      const regState = form.elements.registrationState.value;
      const regDoc = form.elements.registrationDocRef.value.trim();
      const battery = form.elements.battery.value;
      const odometer = form.elements.odometer.value;
      const year = form.elements.year.value;

      if (!name || name.length > 150) {
        showError('Name is required (max 150 characters).', form.elements.name);
        return false;
      }
      if (!model) {
        showError('Vehicle model is required.', form.elements.model);
        return false;
      }
      if (!vin) {
        showError('Chassis / VIN is required.', form.elements.vin);
        return false;
      }
      if ((regState === 'Registered' || !regState) && !plate) {
        showError('Registration plate is required for registered vehicles.', form.elements.plate);
        return false;
      }
      if (regState === 'Registered' && !regDoc) {
        showError('Registration certificate reference is required when Registered.', form.elements.registrationDocRef);
        return false;
      }
      if (year !== '' && (Number(year) < 2000 || Number(year) > 2035)) {
        showError('Model year must be between 2000 and 2035.', form.elements.year);
        return false;
      }
      if (battery !== '' && (Number(battery) < 0 || Number(battery) > 100)) {
        showError('Battery (%) must be between 0 and 100.', form.elements.battery);
        return false;
      }
      if (odometer !== '' && Number(odometer) < 0) {
        showError('Odometer (km) must be nonnegative.', form.elements.odometer);
        return false;
      }
    }

    if (currentStep === 1) {
      const region = form.elements.region.value;
      const amount = form.elements.amount.value;

      if (!region) {
        showError('Region is required.', form.elements.region);
        return false;
      }
      if (amount === '' || Number(amount) < 0) {
        showError('Amount (TZS) is required and must be nonnegative.', form.elements.amount);
        return false;
      }
    }

    if (currentStep === 2) {
      const file = form.elements.attachment.files[0];
      if (file) {
        const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
          showError('Attachment must be JPG, PNG, WebP, or PDF up to 2 MB.', form.elements.attachment);
          return false;
        }
      }
    }

    return true;
  }

  function renderReview() {
    const items = [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Vehicle model', form.elements.model.value || '—'],
      ['Chassis / VIN', form.elements.vin.value.trim() || '—'],
      ['Registration plate', form.elements.plate.value.trim().toUpperCase() || '—'],
      ['Registration stage', form.elements.registrationState.value || '—'],
      ['Region', form.elements.region.value || '—'],
      ['Amount (TZS)', form.elements.amount.value || '—'],
    ];
    $('#wizardReview').html(items.map(function (pair) {
      return '<div><small>' + $('<div>').text(pair[0]).html() + '</small><b>' + $('<div>').text(pair[1]).html() + '</b></div>';
    }).join(''));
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

    if (step === 2) renderReview();
  }

  $('#wizardNext').on('click', function () {
    if (validateStep(step)) setStep(step + 1);
  });

  $('#wizardPrev').on('click', function () {
    clearError();
    setStep(Math.max(0, step - 1));
  });

  $(form).on('input change', clearError);

  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0) || !validateStep(1) || !validateStep(2)) return;

    /* Payload aligned to kasiev_be (POST /api/v1/admin/vehicles or PATCH /api/v1/admin/vehicles/{id}) */
    const payload = {
      registration_number: form.elements.plate.value.trim().toUpperCase(),
      manufacturer: form.elements.manufacturer.value.trim() || null,
      model: form.elements.model.value,
      vin: form.elements.vin.value.trim() || null,
      color: form.elements.color.value.trim() || null
    };

    const endpoint = isEdit ? '/api/v1/admin/vehicles/' + form.dataset.id : '/api/v1/admin/vehicles';
    console.log((isEdit ? 'PATCH ' : 'POST ') + endpoint + ' payload:', payload);

    $msg.attr('class', 'notice success').text('Validated & payload ready (static demo mode).');
    $('#toast').text('Vehicle record validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

