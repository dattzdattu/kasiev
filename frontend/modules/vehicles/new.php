<?php
$base        = '../../';
$vehicleId   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $vehicleId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Vehicle inventory';
$activePage  = 'vehicles';
$crumb       = 'Commercial';
$isEditor    = true;
$actionsHtml = '';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="vehicles" data-id="<?= (int) $vehicleId ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Identify the vehicle by chassis number and record its registration stage. A plate is required once registered.</span>
      <a target="_blank" rel="noopener noreferrer" href="https://oagmis.oag.go.tz/portal/acts/revised/272/download">Road Traffic Act</a>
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
          <input type="text" name="name" maxlength="150" required>
        </label>

        <label>Manufacturer *
          <select name="manufacturer_id" id="manufacturerSelect" required>
            <option value="">Select manufacturer</option>
          </select>
        </label>

        <label>Vehicle model *
          <select name="model_id" id="modelSelect" required>
            <option value="">Select vehicle model</option>
          </select>
        </label>

        <label>Vehicle category
          <select name="category_id" id="categorySelect">
            <option value="">Select vehicle category</option>
          </select>
        </label>

        <label>Model year
          <input type="number" name="year" min="2000" max="2035" value="<?= date('Y') ?>">
        </label>

        <label>Chassis / VIN *
          <input type="text" name="vin" maxlength="80" required>
        </label>

        <label>Registration plate
          <input type="text" name="plate" maxlength="40">
        </label>

        <label>Registration stage
          <select name="registrationState">
            <option value="">Select registration stage</option>
            <option value="Unregistered stock">Unregistered stock</option>
            <option value="Registration pending">Registration pending</option>
            <option value="Registered">Registered</option>
          </select>
        </label>

        <label>Registration certificate reference
          <input type="text" name="registrationDocRef" maxlength="120">
        </label>

        <label>Intended vehicle use
          <select name="vehicleUse">
            <option value="">Select intended use</option>
            <option value="Commercial passenger hire">Commercial passenger hire</option>
            <option value="Commercial goods">Commercial goods</option>
            <option value="Private use">Private use</option>
          </select>
        </label>

        <label>Motor (kW)
          <input type="number" name="motor" min="0" max="1000" step="0.1">
        </label>

        <label>Battery serial
          <input type="text" name="serial" maxlength="150">
        </label>

        <label>Colour
          <input type="text" name="color" maxlength="50">
        </label>

        <label>Payload (kg)
          <input type="number" name="payload" min="0" max="50000">
        </label>

        <label>Battery (%)
          <input type="number" name="battery" min="0" max="100">
        </label>

        <label>Odometer (km)
          <input type="number" name="odometer" min="0" value="0">
        </label>

        <label>Vehicle condition
          <select name="condition">
            <option value="">Select condition</option>
            <option value="New">New</option>
            <option value="Good">Good</option>
            <option value="Inspection required">Inspection required</option>
          </select>
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Region *
          <select name="region_id" id="regionSelect" required>
            <option value="">Select region</option>
          </select>
        </label>

        <label>Supplier
          <input type="text" name="supplier" maxlength="150">
        </label>

        <label>Warranty expiry
          <input type="date" name="warranty">
        </label>

        <label>Amount (TZS) *
          <input type="number" name="amount" min="0" max="999999999999" required>
        </label>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"></textarea>
        </label>

        <label class="span">Attachment
          <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf">
          <small>PDF / JPEG / PNG / WebP · 2 MB</small>
        </label>

        <label class="span">Vehicle photos
          <input type="file" name="gallery" multiple accept="image/jpeg,image/png,image/webp">
          <small>JPEG / PNG / WebP · 5 MB each</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">

      <div class="row">
        <button type="button" id="wizardPrev" data-back-url="<?= $isEdit ? 'view.php?id=' . (int) $vehicleId : 'list.php' ?>">Cancel</button>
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
  const editId = Number(form.dataset.id || 0);
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#formMessage');
  let step = 0;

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

  function setDateVal(el, iso) {
    if (!el) return;
    if (el._flatpickr) el._flatpickr.setDate(iso || '', false);
    else el.value = iso || '';
  }

  function loadRegions() {
    return $.ajax({
      url: apiBase + '/regions',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const list = (res && res.data) || [];
      const opts = ['<option value="">Select region</option>'].concat(list.map(function (r) {
        return '<option value="' + esc(r.id) + '">' + esc(r.name) + '</option>';
      }));
      $('#regionSelect').html(opts.join('')).trigger('change.select2');
    });
  }

  function loadCategories(selectedCategoryId) {
    return $.ajax({
      url: apiBase + '/admin/masters/vehicle-categories',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const list = ((res && res.data) || []).filter(function (c) {
        return c.active || (selectedCategoryId && Number(c.id) === Number(selectedCategoryId));
      });
      const opts = ['<option value="">Select vehicle category</option>'].concat(list.map(function (c) {
        return '<option value="' + esc(c.id) + '">' + esc(c.name) + '</option>';
      }));
      $('#categorySelect').html(opts.join(''));
      if (selectedCategoryId) $('#categorySelect').val(String(selectedCategoryId));
      $('#categorySelect').trigger('change.select2');
    });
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
        return '<option value="' + esc(m.id) + '">' + esc(m.name) + '</option>';
      }));
      $('#manufacturerSelect').html(opts.join(''));
      if (selectedId) $('#manufacturerSelect').val(String(selectedId));
      $('#manufacturerSelect').trigger('change.select2');
    });
  }

  function loadModels(manufacturerId, selectedModelId) {
    if (!manufacturerId) {
      $('#modelSelect').html('<option value="">Select vehicle model</option>').trigger('change.select2');
      return $.Deferred().resolve().promise();
    }
    return $.ajax({
      url: apiBase + '/admin/masters/vehicle-models',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: { manufacturer_id: manufacturerId }
    }).done(function (res) {
      const list = ((res && res.data) || []).filter(function (m) {
        return m.active || (selectedModelId && Number(m.id) === Number(selectedModelId));
      });
      const opts = ['<option value="">Select vehicle model</option>'].concat(list.map(function (m) {
        return '<option value="' + esc(m.id) + '">' + esc(m.name) + '</option>';
      }));
      $('#modelSelect').html(opts.join(''));
      if (selectedModelId) $('#modelSelect').val(String(selectedModelId));
      $('#modelSelect').trigger('change.select2');
    });
  }

  function populateForm(v) {
    form.elements.name.value = v.name || '';
    form.elements.year.value = v.year != null ? v.year : '';
    form.elements.vin.value = v.vin || '';
    form.elements.plate.value = v.registration_number || '';
    $(form.elements.registrationState).val(v.registration_state || '').trigger('change.select2');
    syncRegistrationPlateRequirement();
    form.elements.registrationDocRef.value = v.registration_document_reference || '';
    $(form.elements.vehicleUse).val(v.vehicle_use || '').trigger('change.select2');
    form.elements.motor.value = v.motor_kw != null ? v.motor_kw : '';
    form.elements.serial.value = v.battery_serial || '';
    form.elements.color.value = v.color || '';
    form.elements.payload.value = v.payload_kg != null ? v.payload_kg : '';
    form.elements.battery.value = v.battery_percentage != null ? v.battery_percentage : '';
    form.elements.odometer.value = v.odometer_km != null ? v.odometer_km : '';
    $(form.elements.condition).val(v.condition || '').trigger('change.select2');
    if (v.region_id || (v.region && v.region.id)) {
      $(form.elements.region_id).val(String(v.region_id || v.region.id)).trigger('change.select2');
    }
    form.elements.supplier.value = v.supplier || '';
    setDateVal(form.elements.warranty, v.warranty_expiry || '');
    form.elements.amount.value = v.amount != null ? v.amount : '';
    form.elements.notes.value = v.notes || '';

    if (v.manufacturer_id) {
      loadManufacturers(v.manufacturer_id).then(function () {
        loadModels(v.manufacturer_id, v.model_id);
      });
    }
    if (v.category_id) {
      loadCategories(v.category_id);
    }
  }

  $('#manufacturerSelect').on('change', function () {
    loadModels(this.value, null);
  });

  function syncRegistrationPlateRequirement() {
    form.elements.plate.required = !isEdit && form.elements.registrationState.value === 'Registered';
  }

  $(form.elements.registrationState).on('change', syncRegistrationPlateRequirement);
  syncRegistrationPlateRequirement();

  $.when(loadRegions(), loadManufacturers(null), loadCategories(null)).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/admin/vehicles/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load vehicle details.'));
      });
    }
  });

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      const name = form.elements.name.value.trim();
      const manufacturerId = form.elements.manufacturer_id.value;
      const modelId = form.elements.model_id.value;
      const vin = form.elements.vin.value.trim();
      const plate = form.elements.plate.value.trim();
      const regState = form.elements.registrationState.value;
      const regDoc = form.elements.registrationDocRef.value.trim();
      const battery = form.elements.battery.value;
      const odometer = form.elements.odometer.value;
      const year = form.elements.year.value;

      if (!name || name.length > 150) {
        errors.push({ field: form.elements.name, msg: 'Name is required (max 150 characters).' });
      }
      if (!manufacturerId) {
        errors.push({ field: form.elements.manufacturer_id, msg: 'Manufacturer is required.' });
      }
      if (!modelId) {
        errors.push({ field: form.elements.model_id, msg: 'Vehicle model is required.' });
      }
      if (!vin) {
        errors.push({ field: form.elements.vin, msg: 'Chassis / VIN is required.' });
      }
      if (regState === 'Registered' && !plate) {
        errors.push({ field: form.elements.plate, msg: 'Registration plate is required for registered vehicles.' });
      }
      if (regState === 'Registered' && !regDoc) {
        errors.push({ field: form.elements.registrationDocRef, msg: 'Registration certificate reference is required when Registered.' });
      }
      if (year !== '' && (Number(year) < 2000 || Number(year) > 2035)) {
        errors.push({ field: form.elements.year, msg: 'Model year must be between 2000 and 2035.' });
      }
      if (battery !== '' && (Number(battery) < 0 || Number(battery) > 100)) {
        errors.push({ field: form.elements.battery, msg: 'Battery (%) must be between 0 and 100.' });
      }
      if (odometer !== '' && Number(odometer) < 0) {
        errors.push({ field: form.elements.odometer, msg: 'Odometer (km) must be nonnegative.' });
      }
    }

    if (currentStep === 1) {
      const regionId = form.elements.region_id.value;
      const amount = form.elements.amount.value;

      if (!regionId) {
        errors.push({ field: form.elements.region_id, msg: 'Region is required.' });
      }
      if (amount === '' || Number(amount) < 0) {
        errors.push({ field: form.elements.amount, msg: 'Amount (TZS) is required and must be nonnegative.' });
      }
    }

    if (currentStep === 2) {
      const file = form.elements.attachment.files[0];
      if (file) {
        const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
          errors.push({ field: form.elements.attachment, msg: 'Attachment must be JPG, PNG, WebP, or PDF up to 2 MB.' });
        }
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
    const mfrText = form.elements.manufacturer_id.value
      ? (form.elements.manufacturer_id.selectedOptions[0]?.text || '—')
      : '—';
    const modelText = form.elements.model_id.value
      ? (form.elements.model_id.selectedOptions[0]?.text || '—')
      : '—';
    const regionText = form.elements.region_id.value
      ? (form.elements.region_id.selectedOptions[0]?.text || '—')
      : '—';
    const items = [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Manufacturer', mfrText],
      ['Vehicle model', modelText],
      ['Chassis / VIN', form.elements.vin.value.trim() || '—'],
      ['Registration plate', form.elements.plate.value.trim().toUpperCase() || '—'],
      ['Registration stage', form.elements.registrationState.value || '—'],
      ['Region', regionText],
      ['Amount (TZS)', form.elements.amount.value || '—']
    ];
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
    $('#wizardNext').prop('hidden', step === 2);
    $('#wizardSave').prop('hidden', step !== 2);
    if (step === 2) renderReview();
  }

  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { if (step === 0) { window.location.href = this.dataset.backUrl; return; } clearError(); setStep(step - 1); });
  $(form).on('input change', 'input, select, textarea', function () {
    clearFieldInvalid(this);
    if (!$(form).find('.is-invalid').length) $msg.attr('class', '').text('');
  });

  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0) || !validateStep(1) || !validateStep(2)) return;

    const $btn = $('#wizardSave').prop('disabled', true);
    const hasFiles = !!(form.elements.attachment.files[0] || form.elements.gallery.files.length);

    if (!isEdit || hasFiles) {
      const fd = new FormData();
      if (isEdit) fd.append('_method', 'PATCH');
      fd.append('name', form.elements.name.value.trim());
      fd.append('manufacturer_id', form.elements.manufacturer_id.value);
      fd.append('model_id', form.elements.model_id.value);
      fd.append('vin', form.elements.vin.value.trim());
      fd.append('region_id', form.elements.region_id.value);
      fd.append('amount', form.elements.amount.value);
      if (form.elements.category_id.value) fd.append('category_id', form.elements.category_id.value);
      if (form.elements.plate.value.trim()) fd.append('registration_number', form.elements.plate.value.trim().toUpperCase());
      if (form.elements.registrationState.value) fd.append('registration_state', form.elements.registrationState.value);
      if (form.elements.registrationDocRef.value.trim()) fd.append('registration_document_reference', form.elements.registrationDocRef.value.trim());
      if (form.elements.vehicleUse.value) fd.append('vehicle_use', form.elements.vehicleUse.value);
      if (form.elements.year.value !== '') fd.append('year', form.elements.year.value);
      if (form.elements.motor.value !== '') fd.append('motor_kw', form.elements.motor.value);
      if (form.elements.serial.value.trim()) fd.append('battery_serial', form.elements.serial.value.trim());
      if (form.elements.color.value.trim()) fd.append('color', form.elements.color.value.trim());
      if (form.elements.payload.value !== '') fd.append('payload_kg', form.elements.payload.value);
      if (form.elements.battery.value !== '') fd.append('battery_percentage', form.elements.battery.value);
      if (form.elements.odometer.value !== '') fd.append('odometer_km', form.elements.odometer.value);
      if (form.elements.condition.value) fd.append('condition', form.elements.condition.value);
      if (form.elements.supplier.value.trim()) fd.append('supplier', form.elements.supplier.value.trim());
      if (form.elements.warranty.value) fd.append('warranty_expiry', form.elements.warranty.value);
      if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
      if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);
      Array.from(form.elements.gallery.files).forEach(function (file) {
        fd.append('gallery[]', file);
      });

      $.ajax({
        url: apiBase + '/admin/vehicles' + (isEdit ? '/' + editId : ''),
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        dataType: 'json',
        headers: authHeaders
      })
        .done(function (res) {
          KV.notify(res?.message || (isEdit ? 'Vehicle updated.' : 'Vehicle created.'), 'success');
          const nextUrl = isEdit ? 'view.php?id=' + editId : 'list.php';
          setTimeout(function () { location.href = nextUrl; }, 900);
        })
        .fail(function (xhr) {
          showError(KV.errorMessage(xhr, 'Could not save vehicle.'));
        })
        .always(function () { $btn.prop('disabled', false); });
    } else {
      const payload = {
        name: form.elements.name.value.trim(),
        manufacturer_id: Number(form.elements.manufacturer_id.value),
        model_id: Number(form.elements.model_id.value),
        category_id: form.elements.category_id.value ? Number(form.elements.category_id.value) : null,
        vin: form.elements.vin.value.trim(),
        registration_number: form.elements.plate.value.trim() ? form.elements.plate.value.trim().toUpperCase() : null,
        registration_state: form.elements.registrationState.value || null,
        registration_document_reference: form.elements.registrationDocRef.value.trim() || null,
        vehicle_use: form.elements.vehicleUse.value || null,
        year: form.elements.year.value !== '' ? Number(form.elements.year.value) : null,
        motor_kw: form.elements.motor.value !== '' ? Number(form.elements.motor.value) : null,
        battery_serial: form.elements.serial.value.trim() || null,
        color: form.elements.color.value.trim() || null,
        payload_kg: form.elements.payload.value !== '' ? Number(form.elements.payload.value) : null,
        battery_percentage: form.elements.battery.value !== '' ? Number(form.elements.battery.value) : null,
        odometer_km: form.elements.odometer.value !== '' ? Number(form.elements.odometer.value) : null,
        condition: form.elements.condition.value || null,
        region_id: Number(form.elements.region_id.value),
        supplier: form.elements.supplier.value.trim() || null,
        warranty_expiry: form.elements.warranty.value || null,
        amount: Number(form.elements.amount.value),
        notes: form.elements.notes.value.trim() || null
      };

      $.ajax({
        url: apiBase + '/admin/vehicles/' + editId,
        method: 'PATCH',
        contentType: 'application/json',
        dataType: 'json',
        headers: authHeaders,
        data: JSON.stringify(payload)
      })
        .done(function (res) {
          KV.notify(res?.message || 'Vehicle updated.', 'success');
          setTimeout(function () { location.href = 'view.php?id=' + editId; }, 900);
        })
        .fail(function (xhr) {
          showError(KV.errorMessage(xhr, 'Could not update vehicle.'));
        })
        .always(function () { $btn.prop('disabled', false); });
    }
  });

  setStep(0);
});
</script>
</body>
</html>
