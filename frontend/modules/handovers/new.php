<?php
$base          = '../../';
$handoverId    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$presetLeaseId = isset($_GET['lease_id']) ? (int) $_GET['lease_id'] : 0;
$isEdit        = $handoverId > 0;
$title         = ($isEdit ? 'Edit record' : 'New record') . ' · Vehicle handovers';
$activePage    = 'handovers';
$crumb         = 'Leasing';
$isEditor      = true;
$actionsHtml = '';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="handovers" data-id="<?= (int) $handoverId ?>" data-preset-lease="<?= (int) $presetLeaseId ?>" data-step="0" novalidate enctype="multipart/form-data">
    <input type="hidden" name="agency_id" id="agencyIdInput" value="">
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
          <input type="text" name="name" maxlength="150" required>
        </label>

        <label>Lease agreement *
          <select name="leaseRef" id="leaseSelect" required>
            <option value="">Select lease agreement</option>
          </select>
        </label>

        <label>Vehicle *
          <select name="vehicleRef" id="vehicleSelect" required>
            <option value="">Select vehicle</option>
          </select>
        </label>

        <label>Driver *
          <select name="driverRef" id="driverSelect" required>
            <option value="">Select driver</option>
          </select>
        </label>

        <label>Date *
          <input type="date" name="date" required placeholder="DD-MMM-YYYY">
        </label>

        <label>Site
          <input type="text" name="site" maxlength="150">
        </label>

        <label>Recipient
          <input type="text" name="receiver" maxlength="150">
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Vehicle condition
          <select name="condition">
            <option value="">Select condition</option>
            <option value="New">New</option>
            <option value="Good">Good</option>
            <option value="Inspection required">Inspection required</option>
          </select>
        </label>

        <label>Odometer (km)
          <input type="number" name="odometer" min="0" value="0">
        </label>

        <label>Battery (%)
          <input type="number" name="battery" min="0" max="100" value="100">
        </label>

        <label>Keys issued (0–10)
          <input type="number" name="keys" min="0" max="10" value="2">
        </label>

        <label>Charger serial
          <input type="text" name="charger" maxlength="150">
        </label>

        <label class="span">Inspection checklist summary
          <textarea name="checklist" rows="2" maxlength="150"></textarea>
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

        <label class="span">Attachment (Signed handover form)
          <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf">
          <small>PDF / JPEG / PNG / WebP · 2 MB</small>
        </label>

        <label class="span">Handover photos
          <input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp">
          <small>JPEG / PNG / WebP · 2 MB each</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">

      <div class="row">
        <button type="button" id="wizardPrev" data-back-url="list.php">Cancel</button>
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
  const presetLeaseId = Number(form.dataset.presetLease || 0);
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#formMessage');
  let step = 0;
  let leasesMap = {};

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

  function applyLease(l) {
    if (!l) return;
    $('#agencyIdInput').val(l.agency_id || '');
    if (l.vehicle_id) {
      const $vh = $('#vehicleSelect');
      if (!$vh.find('option[value="' + l.vehicle_id + '"]').length) {
        $vh.append('<option value="' + esc(l.vehicle_id) + '">' + esc(l.vehicle || ('#' + l.vehicle_id)) + '</option>');
      }
      $vh.val(String(l.vehicle_id)).trigger('change.select2');
    }
    if (l.driver_id) {
      const $dr = $('#driverSelect');
      if (!$dr.find('option[value="' + l.driver_id + '"]').length) {
        $dr.append('<option value="' + esc(l.driver_id) + '">' + esc(l.driver_name || ('#' + l.driver_id)) + '</option>');
      }
      $dr.val(String(l.driver_id)).trigger('change.select2');
    }
    if (!form.elements.receiver.value.trim() && l.driver_name) {
      form.elements.receiver.value = l.driver_name;
    }
  }

  $('#leaseSelect').on('change', function () {
    const l = leasesMap[this.value];
    if (l) applyLease(l);
  });

  function populateForm(h) {
    if (h.status === 'complete') {
      showError('Completed handovers cannot be edited.');
      $('#wizardNext, #wizardSave').prop('disabled', true);
    }
    form.elements.name.value = h.name || '';
    $('#agencyIdInput').val(h.agency_id || '');
    if (h.lease_id) {
      $('#leaseSelect').val(String(h.lease_id)).trigger('change.select2');
    }
    if (h.vehicle_id) {
      const $vh = $('#vehicleSelect');
      if (!$vh.find('option[value="' + h.vehicle_id + '"]').length) {
        $vh.append('<option value="' + esc(h.vehicle_id) + '">' + esc(h.vehicle || ('#' + h.vehicle_id)) + '</option>');
      }
      $vh.val(String(h.vehicle_id)).trigger('change.select2');
    }
    if (h.driver_id) {
      const $dr = $('#driverSelect');
      if (!$dr.find('option[value="' + h.driver_id + '"]').length) {
        $dr.append('<option value="' + esc(h.driver_id) + '">' + esc(h.driver || ('#' + h.driver_id)) + '</option>');
      }
      $dr.val(String(h.driver_id)).trigger('change.select2');
    }
    setDateVal(form.elements.date, h.date || '');
    form.elements.site.value = h.site || '';
    form.elements.receiver.value = h.receiver || '';
    $(form.elements.condition).val(h.condition || '').trigger('change.select2');
    form.elements.odometer.value = h.odometer != null ? h.odometer : 0;
    form.elements.battery.value = h.battery != null ? h.battery : 100;
    form.elements.keys.value = h.keys != null ? h.keys : 0;
    form.elements.charger.value = h.charger || '';
    form.elements.checklist.value = h.checklist || '';
    form.elements.notes.value = h.notes || '';
  }

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders,
    data: { only: 'leases,vehicles,handover_vehicles,drivers' }
  }).done(function (res) {
    const d = (res && res.data) || {};
    const leases = (d.leases || []).filter(function (lease) {
      return lease.status === 'approved' || lease.status === 'active';
    });
    leasesMap = {};
    leases.forEach(function (l) { leasesMap[String(l.id)] = l; });

    KV.fillSelect('#leaseSelect', leases, {
      placeholder: leases.length ? 'Select lease agreement' : 'No approved lease agreements',
      value: function (l) { return l.id; },
      label: function (l) { return l.lease_number + ' · ' + (l.driver_name || ''); },
      selected: presetLeaseId ? String(presetLeaseId) : ''
    });

    const vehicles = (d.vehicles || []).concat(d.handover_vehicles || []);
    KV.fillSelect('#vehicleSelect', vehicles, {
      placeholder: 'Select vehicle',
      value: function (v) { return v.id; },
      label: function (v) { return (v.registration_number || ('#' + v.id)) + ' · ' + (v.model || ''); }
    });

    KV.fillSelect('#driverSelect', d.drivers || [], {
      placeholder: 'Select driver',
      value: function (dr) { return dr.id; },
      label: function (dr) { return (dr.name || '') + ' (' + (dr.driver_number || '') + ')'; }
    });

    if (!isEdit && presetLeaseId && leasesMap[String(presetLeaseId)]) {
      applyLease(leasesMap[String(presetLeaseId)]);
    }
  }).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/workspace/handovers/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load handover record.'));
      });
    }
  });

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      if (!form.elements.name.value.trim()) errors.push({ field: form.elements.name, msg: 'Name is required.' });
      if (!form.elements.leaseRef.value) errors.push({ field: form.elements.leaseRef, msg: 'Lease agreement is required.' });
      if (!form.elements.vehicleRef.value) errors.push({ field: form.elements.vehicleRef, msg: 'Vehicle is required.' });
      if (!form.elements.driverRef.value) errors.push({ field: form.elements.driverRef, msg: 'Driver is required.' });
      if (!form.elements.date.value) errors.push({ field: form.elements.date, msg: 'Date is required.' });
    }

    if (currentStep === 1) {
      const odo = form.elements.odometer.value;
      const bat = form.elements.battery.value;
      const keys = form.elements.keys.value;
      if (odo !== '' && Number(odo) < 0) errors.push({ field: form.elements.odometer, msg: 'Odometer must be nonnegative.' });
      if (bat !== '' && (Number(bat) < 0 || Number(bat) > 100)) errors.push({ field: form.elements.battery, msg: 'Battery must be 0–100%.' });
      if (keys !== '' && (Number(keys) < 0 || Number(keys) > 10)) errors.push({ field: form.elements.keys, msg: 'Keys issued must be 0–10.' });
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
    const leaseText = form.elements.leaseRef.value ? (form.elements.leaseRef.selectedOptions[0]?.text || '—') : '—';
    const vehText = form.elements.vehicleRef.value ? (form.elements.vehicleRef.selectedOptions[0]?.text || '—') : '—';
    const items = [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Lease agreement', leaseText],
      ['Vehicle', vehText],
      ['Date', form.elements.date.value || '—'],
      ['Condition', form.elements.condition.value || '—'],
      ['Odometer (km)', form.elements.odometer.value || '0']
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
  $('#wizardPrev').on('click', function () { window.location.href = this.dataset.backUrl; });
  $(form).on('input change', 'input, select, textarea', function () {
    clearFieldInvalid(this);
    if (!$(form).find('.is-invalid').length) $msg.attr('class', '').text('');
  });

  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0) || !validateStep(1) || !validateStep(2)) return;

    const $btn = $('#wizardSave').prop('disabled', true);
    const fd = new FormData();
    if (isEdit) fd.append('_method', 'PATCH');
    if ($('#agencyIdInput').val()) fd.append('agency_id', $('#agencyIdInput').val());
    fd.append('name', form.elements.name.value.trim());
    fd.append('leaseRef', form.elements.leaseRef.value);
    fd.append('vehicleRef', form.elements.vehicleRef.value);
    fd.append('driverRef', form.elements.driverRef.value);
    fd.append('date', form.elements.date.value);
    if (form.elements.site.value.trim()) fd.append('site', form.elements.site.value.trim());
    if (form.elements.receiver.value.trim()) fd.append('receiver', form.elements.receiver.value.trim());
    if (form.elements.condition.value) fd.append('condition', form.elements.condition.value);
    if (form.elements.odometer.value !== '') fd.append('odometer', form.elements.odometer.value);
    if (form.elements.battery.value !== '') fd.append('battery', form.elements.battery.value);
    if (form.elements.keys.value !== '') fd.append('keys', form.elements.keys.value);
    if (form.elements.charger.value.trim()) fd.append('charger', form.elements.charger.value.trim());
    if (form.elements.checklist.value.trim()) fd.append('checklist', form.elements.checklist.value.trim());
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);
    const galleryInput = form.elements['gallery[]'];
    if (galleryInput && galleryInput.files.length) {
      Array.from(galleryInput.files).forEach(function (f) { fd.append('gallery[]', f); });
    }

    $.ajax({
      url: apiBase + '/workspace/handovers' + (isEdit ? '/' + editId : ''),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: authHeaders
    })
      .done(function (res) {
        KV.notify(res?.message || (isEdit ? 'Handover updated.' : 'Vehicle handover created.'), 'success');
        const newId = (res && res.data && res.data.id) || editId;
        setTimeout(function () { location.href = newId ? 'view.php?id=' + newId : 'list.php'; }, 900);
      })
      .fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not save vehicle handover.'));
      })
      .always(function () { $btn.prop('disabled', false); });
  });

  setStep(0);
});
</script>
</body>
</html>
