<?php
$base        = '../../';
$masterId    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $masterId > 0;
$masterTypes = [
    'regions'               => 'Regions',
    'districts'             => 'Districts',
    'support-categories'    => 'Support categories',
    'vehicle-manufacturers' => 'Vehicle manufacturers',
    'vehicle-models'        => 'Vehicle models',
    'vehicle-categories'    => 'Vehicle categories',
];
$rawType      = str_replace('_', '-', $_GET['type'] ?? 'regions');
$selectedType = array_key_exists($rawType, $masterTypes) ? $rawType : 'regions';
$title        = ($isEdit ? 'Edit record' : 'New record') . ' · Master data';
$activePage   = 'masters';
$crumb        = 'Administration';
$isEditor     = true;
$actionsHtml = '';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="masters" data-id="<?= (int) $masterId ?>" data-type="<?= htmlspecialchars($selectedType) ?>" data-step="0" novalidate>
    <div class="editor-guidance">
      <span id="masterGuidance">Select the Master type to configure reusable lookup values across KasiEV modules.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Review and save</span>
    </div>

    <!-- Step 1: Dynamic Master Form -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Master type *
          <select name="master_type" id="masterTypeSelect" required <?= $isEdit ? 'disabled' : '' ?>>
            <?php foreach ($masterTypes as $k => $lbl): ?>
              <option value="<?= htmlspecialchars($k) ?>" <?= $selectedType === $k ? 'selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label class="dyn-field" data-for="vehicle-models">Vehicle manufacturer *
          <select name="manufacturer_id" id="manufacturerSelect">
            <option value="">Loading manufacturers...</option>
          </select>
        </label>

        <label><span id="nameFieldLabel">Name *</span>
          <input type="text" name="name" id="masterNameInput" maxlength="150" required placeholder="Enter name">
        </label>

        <label>Status
          <select name="active" id="masterActiveSelect">
            <option value="1" selected>Active</option>
            <option value="0">Inactive</option>
          </select>
        </label>
      </div>
    </section>

    <!-- Step 2: Review and save -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Review and save</h2>
      <div class="fields">
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">

      <div class="row">
        <button type="button" id="wizardPrev" data-back-url="<?= $isEdit ? 'view.php?type=' . urlencode($selectedType) . '&id=' . (int) $masterId : 'list.php?type=' . urlencode($selectedType) ?>">Cancel</button>
        <button type="button" class="primary" id="wizardNext">Continue</button>
        <button type="submit" class="primary wizard-save" id="wizardSave" hidden>
          <?= $isEdit ? 'Save record' : 'Create record' ?>
        </button>
      </div>
    </div>

    <p id="formMessage" role="alert"></p>
  </form>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const form = document.getElementById('editor');
  const editId = Number(form.dataset.id || 0);
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#formMessage');
  let step = 0;
  let manufacturersLoaded = false;

  const typeMeta = {
    'regions': {
      label: 'Region name *',
      placeholder: 'e.g. Dar es Salaam',
      guidance: 'Configure operating regions used across agencies, vehicles, and drivers.'
    },
    'districts': {
      label: 'District name *',
      placeholder: 'e.g. Ilala',
      guidance: 'Configure districts used for location lookups across KasiEV.'
    },
    'support-categories': {
      label: 'Category name *',
      placeholder: 'e.g. Payments',
      guidance: 'Configure support ticket categories available in the support workspace.'
    },
    'vehicle-manufacturers': {
      label: 'Manufacturer name *',
      placeholder: 'e.g. ENERSCI Motors',
      guidance: 'Configure vehicle manufacturers. Active manufacturers can be linked to vehicle models.'
    },
    'vehicle-models': {
      label: 'Model name *',
      placeholder: 'e.g. MM City E2',
      guidance: 'Select an active vehicle manufacturer and enter the vehicle model name.'
    },
    'vehicle-categories': {
      label: 'Category name *',
      placeholder: 'e.g. 3-Wheeler Cargo',
      guidance: 'Configure vehicle categories (e.g. 2-Wheeler, 3-Wheeler, Cargo). Active categories appear in vehicle forms and filters.'
    }
  };

  function currentType() {
    return $('#masterTypeSelect').val() || form.dataset.type || 'regions';
  }

  function markInvalid(field) {
    if (!field) return;
    const $f = $(field);
    $f.addClass('is-invalid');
    const $s2 = $f.next('.select2-container');
    if ($s2.length) $s2.addClass('is-invalid');
  }

  function clearFieldInvalid(field) {
    if (!field) return;
    const $f = $(field);
    $f.removeClass('is-invalid');
    const $s2 = $f.next('.select2-container');
    if ($s2.length) $s2.removeClass('is-invalid');
  }

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) {
      if ($(field).hasClass('select2-hidden-accessible')) {
        $(field).next('.select2-container').find('.select2-selection').trigger('focus');
      } else {
        field.focus();
      }
    }
  }

  function clearError() {
    $msg.attr('class', '').text('');
    $(form).find('.is-invalid').removeClass('is-invalid');
  }

  function loadManufacturers(selectedId) {
    return $.ajax({
      url: apiBase + '/admin/masters/vehicle-manufacturers',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const list = ((res && res.data) || []).filter(function (m) {
        return m.active || (selectedId && Number(m.id) === Number(selectedId));
      });
      const opts = ['<option value="">Select manufacturer</option>'].concat(list.map(function (m) {
        const suffix = m.active ? '' : ' (Inactive)';
        return '<option value="' + esc(m.id) + '">' + esc(m.name + suffix) + '</option>';
      }));
      $('#manufacturerSelect').html(opts.join(''));
      if (selectedId) {
        $('#manufacturerSelect').val(String(selectedId));
      }
      $('#manufacturerSelect').trigger('change.select2');
      manufacturersLoaded = true;
    }).fail(function (xhr) {
      $('#manufacturerSelect').html('<option value="">Could not load manufacturers</option>').trigger('change.select2');
      showError(KV.errorMessage(xhr, 'Failed to load vehicle manufacturers.'));
    });
  }

  function toggleTypeFields() {
    const type = currentType();
    const meta = typeMeta[type] || typeMeta['regions'];

    $('#nameFieldLabel').html(esc(meta.label.replace(/\s*\*$/, '')) + ' <span class="req-star" aria-hidden="true">*</span>');
    $('#masterNameInput').attr('placeholder', meta.placeholder);
    $('#masterGuidance').text(meta.guidance);
    if (!isEdit) {
      $('#cancelBtn').attr('href', 'list.php?type=' + encodeURIComponent(type));
    }

    $('.dyn-field').hide();
    $('.dyn-field[data-for="' + type + '"]').show();

    const needsManufacturer = type === 'vehicle-models';
    $('#manufacturerSelect').prop('required', needsManufacturer);
    if (needsManufacturer && !manufacturersLoaded) {
      loadManufacturers();
    }
    clearError();
  }

  function populateEditRecord() {
    const type = currentType();
    $.ajax({
      url: apiBase + '/admin/masters/' + encodeURIComponent(type),
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const list = (res && res.data) || [];
      const rec = list.find(function (item) { return Number(item.id) === editId; });
      if (!rec) {
        showError('Master record not found.');
        return;
      }
      form.elements.name.value = rec.name || '';
      $('#masterActiveSelect').val(rec.active ? '1' : '0').trigger('change.select2');
      if (type === 'vehicle-models') {
        loadManufacturers(rec.manufacturer_id);
      }
    }).fail(function (xhr) {
      showError(KV.errorMessage(xhr, 'Failed to load master record.'));
    });
  }

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      const type = currentType();
      const name = form.elements.name.value.trim();

      if (type === 'vehicle-models' && !form.elements.manufacturer_id.value) {
        errors.push({ field: form.elements.manufacturer_id, msg: 'Vehicle manufacturer is required for Vehicle models.' });
      }
      if (!name || name.length > 150) {
        errors.push({ field: form.elements.name, msg: 'Name is required (max 150 characters).' });
      }
    }

    if (errors.length) {
      errors.forEach(function (err) { markInvalid(err.field); });
      const summary = errors.length > 1
        ? errors[0].msg + ' (' + errors.length + ' fields need attention.)'
        : errors[0].msg;
      showError(summary, errors[0].field);
      return false;
    }
    return true;
  }

  function renderReview() {
    const type = currentType();
    const items = [
      ['Master type', $('#masterTypeSelect option:selected').text()]
    ];
    if (type === 'vehicle-models') {
      const mfrText = form.elements.manufacturer_id.selectedOptions[0]?.text || '—';
      items.push(['Vehicle manufacturer', mfrText]);
    }
    items.push(['Name', form.elements.name.value.trim() || '—']);
    items.push(['Status', $('#masterActiveSelect option:selected').text()]);

    $('#wizardReview').html(items.map(function (pair) {
      return '<div><small>' + esc(pair[0]) + '</small><b>' + esc(pair[1]) + '</b></div>';
    }).join(''));
  }

  function setStep(nextStep) {
    step = nextStep;
    form.dataset.step = String(step);
    $('.wizard-page').attr('hidden', true).eq(step).removeAttr('hidden');
    $('.wizard-header span').removeClass('selected').removeAttr('aria-current')
      .eq(step).addClass('selected').attr('aria-current', 'step');
    $('#wizardPrev').prop('hidden', false);
    $('#wizardNext').prop('hidden', step === 1);
    $('#wizardSave').prop('hidden', step !== 1);
    if (step === 1) renderReview();
  }

  $('#masterTypeSelect').on('change', toggleTypeFields);
  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { if (step === 0) { window.location.href = this.dataset.backUrl; return; } clearError(); setStep(step - 1); });
  $(form).on('input change', 'input, select, textarea', function () {
    clearFieldInvalid(this);
    if (!$(form).find('.is-invalid').length) $msg.attr('class', '').text('');
  });

  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0)) return;

    const type = currentType();
    const $btn = $('#wizardSave').prop('disabled', true);
    const payload = {
      name: form.elements.name.value.trim(),
      active: form.elements.active.value === '1'
    };
    if (type === 'vehicle-models') {
      payload.manufacturer_id = Number(form.elements.manufacturer_id.value);
    }

    $.ajax({
      url: apiBase + '/admin/masters/' + encodeURIComponent(type) + (isEdit ? '/' + editId : ''),
      method: isEdit ? 'PATCH' : 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify(payload)
    })
      .done(function (res) {
        KV.notify(res?.message || (isEdit ? 'Master record updated.' : 'Master record created.'), 'success');
        const nextUrl = isEdit
          ? 'view.php?type=' + encodeURIComponent(type) + '&id=' + editId
          : 'list.php?type=' + encodeURIComponent(type);
        setTimeout(function () { location.href = nextUrl; }, 900);
      })
      .fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not save master record.'));
      })
      .always(function () { $btn.prop('disabled', false); });
  });

  toggleTypeFields();
  if (isEdit) {
    populateEditRecord();
  }
  setStep(0);
});
</script>
</body>
</html>
