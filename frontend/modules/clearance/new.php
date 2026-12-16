<?php
$base          = '../../';
$clearanceId   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$presetLeaseId = isset($_GET['lease_id']) ? (int) $_GET['lease_id'] : 0;
$isEdit        = $clearanceId > 0;
$title         = ($isEdit ? 'Edit record' : 'New record') . ' · Clearance and ownership';
$activePage    = 'clearance';
$crumb         = 'Leasing';
$isEditor      = true;
$actionsHtml   = '<a class="light-action" href="list.php">← Back</a>';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="clearance" data-id="<?= (int) $clearanceId ?>" data-preset-lease="<?= (int) $presetLeaseId ?>" data-step="0" novalidate enctype="multipart/form-data">
    <input type="hidden" name="agency_id" id="agencyIdInput" value="">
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
        <label>Transfer date
          <input type="date" name="transferDate" placeholder="DD-MMM-YYYY">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Amount (TZS) *
          <input type="number" name="amount" min="1" max="999999999999" step="0.01" required>
        </label>
        <label>Issuing authority
          <input type="text" name="authority" maxlength="150">
        </label>
        <label>Certificate reference
          <input type="text" name="certificate" maxlength="150">
        </label>
        <label class="span">Checklist
          <input type="text" name="checklist" maxlength="150">
        </label>
      </div>
    </section>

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
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $clearanceId : 'list.php' ?>">Cancel</a>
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
  }

  $('#leaseSelect').on('change', function () {
    const l = leasesMap[this.value];
    if (l) applyLease(l);
  });

  function populateForm(c) {
    if (c.status !== 'review') {
      showError('Only clearance records in review can be edited.');
      $('#wizardNext, #wizardSave').prop('disabled', true);
    }
    form.elements.name.value = c.name || '';
    $('#agencyIdInput').val(c.agency_id || '');
    if (c.lease_id) $('#leaseSelect').val(String(c.lease_id)).trigger('change.select2');
    if (c.vehicle_id) {
      const $vh = $('#vehicleSelect');
      if (!$vh.find('option[value="' + c.vehicle_id + '"]').length) {
        $vh.append('<option value="' + esc(c.vehicle_id) + '">' + esc(c.vehicle || ('#' + c.vehicle_id)) + '</option>');
      }
      $vh.val(String(c.vehicle_id)).trigger('change.select2');
    }
    if (c.driver_id) {
      const $dr = $('#driverSelect');
      if (!$dr.find('option[value="' + c.driver_id + '"]').length) {
        $dr.append('<option value="' + esc(c.driver_id) + '">' + esc(c.driver || ('#' + c.driver_id)) + '</option>');
      }
      $dr.val(String(c.driver_id)).trigger('change.select2');
    }
    setDateVal(form.elements.date, c.date || '');
    setDateVal(form.elements.transferDate, c.transfer_date || '');
    form.elements.amount.value = c.amount != null ? c.amount : '';
    form.elements.authority.value = c.authority || '';
    form.elements.certificate.value = c.certificate || '';
    form.elements.checklist.value = c.checklist || '';
    form.elements.notes.value = c.notes || '';
  }

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders
  }).done(function (res) {
    const d = (res && res.data) || {};
    const leases = d.leases || [];
    leasesMap = {};
    leases.forEach(function (l) { leasesMap[String(l.id)] = l; });

    KV.fillSelect('#leaseSelect', leases, {
      placeholder: 'Select lease agreement',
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
        url: apiBase + '/workspace/clearance/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load clearance record.'));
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
      const amount = Number(form.elements.amount.value);
      if (!amount || amount <= 0) errors.push({ field: form.elements.amount, msg: 'Amount (TZS) must be positive.' });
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
      ['Amount (TZS)', form.elements.amount.value || '—'],
      ['Certificate', form.elements.certificate.value.trim() || '—']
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
    $('#wizardPrev').prop('hidden', step === 0);
    $('#wizardNext').prop('hidden', step === 2);
    $('#wizardSave').prop('hidden', step !== 2);
    if (step === 2) renderReview();
  }

  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { clearError(); setStep(Math.max(0, step - 1)); });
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
    if (form.elements.transferDate.value) fd.append('transferDate', form.elements.transferDate.value);
    fd.append('amount', form.elements.amount.value);
    if (form.elements.authority.value.trim()) fd.append('authority', form.elements.authority.value.trim());
    if (form.elements.certificate.value.trim()) fd.append('certificate', form.elements.certificate.value.trim());
    if (form.elements.checklist.value.trim()) fd.append('checklist', form.elements.checklist.value.trim());
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

    $.ajax({
      url: apiBase + '/workspace/clearance' + (isEdit ? '/' + editId : ''),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: authHeaders
    })
      .done(function (res) {
        KV.notify(res?.message || (isEdit ? 'Clearance updated.' : 'Clearance record created.'), 'success');
        const newId = (res && res.data && res.data.id) || editId;
        setTimeout(function () { location.href = newId ? 'view.php?id=' + newId : 'list.php'; }, 900);
      })
      .fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not save clearance record.'));
      })
      .always(function () { $btn.prop('disabled', false); });
  });

  setStep(0);
});
</script>
</body>
</html>
