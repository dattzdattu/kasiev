<?php
$base        = '../../';
$masterId    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $masterId > 0;
$masterTypes = [
    'regions'            => 'Regions',
    'districts'          => 'District',
    'vehicle_models'     => 'Vehicle model',
    'support_categories' => 'Support category',
    'roles'              => 'Role',
    'terms'              => 'Terms and condition',
];
$selectedType = isset($_GET['type']) && array_key_exists($_GET['type'], $masterTypes) ? $_GET['type'] : 'regions';
$title        = ($isEdit ? 'Edit record' : 'New record') . ' · Master data';
$activePage   = 'masters';
$crumb        = 'Administration';
$isEditor     = true;
$actionsHtml  = '<a class="light-action" href="list.php?type=' . urlencode($selectedType) . '">← Back</a>';

$regions = ['Dar es Salaam', 'Dodoma', 'Arusha', 'Mwanza', 'Morogoro', 'Tanga', 'Mbeya', 'Kilimanjaro'];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="masters" data-id="<?= (int) $masterId ?>" data-step="0" novalidate>
    <div class="editor-guidance">
      <span>Select the Master type to configure reusable lookup values across KasiEV modules.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Evidence and review</span>
    </div>

    <!-- Step 1: Dynamic Master Form -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Master type *
          <select name="master_type" id="masterTypeSelect" required>
            <?php foreach ($masterTypes as $k => $lbl): ?>
              <option value="<?= htmlspecialchars($k) ?>" <?= $selectedType === $k ? 'selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Code *
          <input type="text" name="code" maxlength="60" required value="<?= $isEdit ? 'MST-00' . $masterId : '' ?>">
        </label>

        <label>Name / Title *
          <input type="text" name="name" maxlength="180" required value="<?= $isEdit ? 'Sample Master Value' : '' ?>">
        </label>

        <label>Enabled
          <select name="enabled">
            <option value="Yes" selected>Yes</option>
            <option value="No">No</option>
          </select>
        </label>

        <!-- Dynamic fields per Master type -->
        <label class="dyn-field" data-for="regions">Country code
          <input type="text" name="country_code" maxlength="2" value="TZ">
        </label>

        <label class="dyn-field" data-for="districts">Parent Region *
          <select name="region">
            <option value="">Select region</option>
            <?php foreach ($regions as $rg): ?>
              <option value="<?= htmlspecialchars($rg) ?>"><?= htmlspecialchars($rg) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label class="dyn-field" data-for="vehicle_models">Manufacturer *
          <input type="text" name="manufacturer" maxlength="120" placeholder="ENERSCI Motors">
        </label>
        <label class="dyn-field" data-for="vehicle_models">Default price (TZS) *
          <input type="number" name="default_price" min="0" placeholder="6200000">
        </label>

        <label class="dyn-field" data-for="support_categories">Ticket type *
          <select name="ticket_type">
            <option value="Support">Support</option>
            <option value="Incident">Incident</option>
          </select>
        </label>
        <label class="dyn-field" data-for="support_categories">Default priority
          <select name="default_priority">
            <option value="Low">Low</option>
            <option value="Medium" selected>Medium</option>
            <option value="High">High</option>
            <option value="Critical">Critical</option>
          </select>
        </label>

        <label class="dyn-field" data-for="roles">Scope *
          <select name="role_scope">
            <option value="Organisation">Organisation</option>
            <option value="Agency">Agency</option>
            <option value="Driver">Driver</option>
          </select>
        </label>

        <label class="dyn-field" data-for="terms">Module *
          <select name="terms_module">
            <option value="Quotations">Quotations</option>
            <option value="Lease agreements">Lease agreements</option>
            <option value="Contracts">Contracts</option>
          </select>
        </label>

        <label class="span">Description
          <textarea name="description" rows="2" maxlength="500"></textarea>
        </label>
      </div>
    </section>

    <!-- Step 2: Evidence and review -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"></textarea>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="list.php?type=<?= urlencode($selectedType) ?>">Cancel</a>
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

  function toggleTypeFields() {
    const type = $('#masterTypeSelect').val();
    $('.dyn-field').hide();
    $('.dyn-field[data-for="' + type + '"]').show();
  }

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  function validateStep(currentStep) {
    $msg.attr('class', '').text('');
    if (currentStep === 0) {
      const type = $('#masterTypeSelect').val();
      if (!form.elements.code.value.trim()) { showError('Code is required.', form.elements.code); return false; }
      if (!form.elements.name.value.trim()) { showError('Name / Title is required.', form.elements.name); return false; }
      if (type === 'districts' && !form.elements.region.value) {
        showError('Parent Region is required for District.', form.elements.region);
        return false;
      }
      if (type === 'vehicle_models' && !form.elements.manufacturer.value.trim()) {
        showError('Manufacturer is required for Vehicle model.', form.elements.manufacturer);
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
    $('#wizardNext').prop('hidden', step === 1);
    $('#wizardSave').prop('hidden', step !== 1);
    if (step === 1) {
      const items = [
        ['Master type', $('#masterTypeSelect option:selected').text()],
        ['Code', form.elements.code.value.trim()],
        ['Name / Title', form.elements.name.value.trim()],
        ['Enabled', form.elements.enabled.value],
      ];
      $('#wizardReview').html(items.map(function (p) {
        return '<div><small>' + p[0] + '</small><b>' + p[1] + '</b></div>';
      }).join(''));
    }
  }

  $('#masterTypeSelect').on('change', toggleTypeFields);
  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { setStep(Math.max(0, step - 1)); });
  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0)) return;
    console.log('Master payload:', {
      type: $('#masterTypeSelect').val(),
      code: form.elements.code.value.trim(),
      name: form.elements.name.value.trim(),
      enabled: form.elements.enabled.value === 'Yes'
    });
    KV.notify('Master record validated & payload ready.', 'success');
  });

  toggleTypeFields();
  setStep(0);
});
</script>
</body>
</html>

