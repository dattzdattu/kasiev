<?php
$base        = '../../';
$driverId    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$recordType  = $_GET['recordType'] ?? 'driver';
$isEdit      = $driverId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Drivers and verification';
$activePage  = 'drivers';
$crumb       = 'Leasing';
$isEditor    = true;
$actionsHtml = '';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="drivers" data-id="<?= (int) $driverId ?>" data-type="<?= htmlspecialchars($recordType) ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Use sample details only. Record the evidence type, licence class and any applicable commercial operating permit.</span>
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
          <input type="text" name="name" maxlength="180" required>
        </label>

        <label id="agencyField">Sponsor Agent *
          <select name="agency_id" id="agencySelect" required <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select sponsor agent</option>
          </select>
        </label>

        <label>Identity evidence reviewed
          <select name="identityType">
            <option value="">Select identity evidence</option>
            <option value="National ID">National ID</option>
            <option value="Passport">Passport</option>
            <option value="Other approved evidence">Other approved evidence</option>
          </select>
        </label>

        <label>Licence / ID *
          <input type="text" name="license_number" maxlength="120" required>
        </label>

        <label>Driving licence class
          <input type="text" name="licenceClass" maxlength="100">
        </label>

        <label>Licence expiry
          <input type="date" name="license_expires_at" placeholder="DD-MMM-YYYY">
        </label>

        <label>Verification result
          <select name="verification">
            <option value="Pending">Pending</option>
            <option value="Verified">Verified</option>
            <option value="Rejected">Rejected</option>
          </select>
        </label>

        <label>Intended operating use
          <select name="operatingUse">
            <option value="">Select intended use</option>
            <option value="Commercial passenger hire">Commercial passenger hire</option>
            <option value="Commercial goods">Commercial goods</option>
            <option value="Private use">Private use</option>
          </select>
        </label>

        <label>Operating permit reference
          <input type="text" name="operatorPermit" maxlength="100">
        </label>

        <label>Permit expiry
          <input type="date" name="permitExpiry" placeholder="DD-MMM-YYYY">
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

        <label>District
          <select name="district" id="districtSelect">
            <option value="">Select district</option>
          </select>
        </label>

        <label>Ward
          <input type="text" name="ward" maxlength="100">
        </label>

        <label>Address
          <input type="text" name="address" maxlength="1000">
        </label>

        <label>Contact * (+2556/7XXXXXXXX)
          <input type="tel" name="contact" maxlength="30" required placeholder="+255700123456">
        </label>

        <label>Email *
          <input type="email" name="email" maxlength="255" required>
        </label>

        <label>Date of birth <?= $isEdit ? '' : '<span class="req-star">*</span>' ?>
          <input type="date" name="date_of_birth" <?= $isEdit ? '' : 'required' ?> max="<?= (new DateTimeImmutable('today', new DateTimeZone('Africa/Dar_es_Salaam')))->modify('-18 years')->format('Y-m-d') ?>" placeholder="DD-MMM-YYYY">
        </label>

        <label>Gender
          <select name="gender">
            <option value="">Select gender</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
          </select>
        </label>

        <label>Emergency contact name
          <input type="text" name="emergency_contact_name" maxlength="180">
        </label>

        <label>Emergency contact phone
          <input type="tel" name="emergency_contact_phone" maxlength="30">
        </label>

        <label>Driving since
          <input type="date" name="driving_since" max="<?= (new DateTimeImmutable('today', new DateTimeZone('Africa/Dar_es_Salaam')))->format('Y-m-d') ?>" placeholder="DD-MMM-YYYY">
        </label>

        <label>Risk
          <select name="risk">
            <option value="">Select risk level</option>
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>
          </select>
        </label>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="2000"></textarea>
        </label>

        <label class="span">Attachment
          <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf">
          <small>PDF / JPEG / PNG / WebP · 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">

      <div class="row">
        <button type="button" id="wizardPrev" data-back-url="list.php">Cancel</button>
        <button type="button" class="primary" id="wizardNext">Continue</button>
        <button type="submit" class="primary wizard-save" id="wizardSave" hidden>
          <?= $isEdit ? 'Save record' : 'Submit application' ?>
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
  const recordType = form.dataset.type || 'driver';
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

  function populateForm(d) {
    form.elements.name.value = d.name || '';
    if (d.agency && d.agency.id) {
      const $ag = $(form.elements.agency_id);
      if (!$ag.find('option[value="' + d.agency.id + '"]').length) {
        $ag.append('<option value="' + esc(d.agency.id) + '">' + esc(d.agency.name) + '</option>');
      }
      $ag.val(String(d.agency.id)).trigger('change.select2');
    }
    $(form.elements.identityType).val(d.identity_type || '').trigger('change.select2');
    form.elements.license_number.value = d.license_number || '';
    form.elements.licenceClass.value = d.licence_class || '';
    setDateVal(form.elements.license_expires_at, d.license_expires_at || '');
    const ver = d.verification_status ? (d.verification_status.charAt(0).toUpperCase() + d.verification_status.slice(1)) : 'Pending';
    $(form.elements.verification).val(ver).trigger('change.select2');
    $(form.elements.operatingUse).val(d.operating_use || '').trigger('change.select2');
    form.elements.operatorPermit.value = d.operator_permit || '';
    setDateVal(form.elements.permitExpiry, d.permit_expiry || '');

    if (d.region && d.region.id) {
      $(form.elements.region_id).val(String(d.region.id)).trigger('change.select2');
    }
    if (d.district) {
      const $dist = $(form.elements.district);
      if (!$dist.find('option').filter(function () { return this.value === d.district; }).length) {
        $dist.append('<option value="' + esc(d.district) + '">' + esc(d.district) + '</option>');
      }
      $dist.val(d.district).trigger('change.select2');
    }
    form.elements.ward.value = d.ward || '';
    form.elements.address.value = d.address || '';
    form.elements.contact.value = d.contact || '';
    form.elements.email.value = d.email || '';
    setDateVal(form.elements.date_of_birth, d.date_of_birth || '');
    $(form.elements.gender).val((d.gender || '').toLowerCase()).trigger('change.select2');
    form.elements.emergency_contact_name.value = d.emergency_contact_name || '';
    form.elements.emergency_contact_phone.value = d.emergency_contact_phone || '';
    setDateVal(form.elements.driving_since, d.driving_since || '');
    $(form.elements.risk).val(d.risk_level || '').trigger('change.select2');
    form.elements.notes.value = d.notes || '';
  }

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders,
    data: { only: 'agencies,regions,districts' }
  }).done(function (res) {
    const d = (res && res.data) || {};
    const agencies = d.agencies || [];
    KV.fillSelect('#agencySelect', agencies, {
      placeholder: 'Select sponsor agent',
      value: function (a) { return a.id; },
      label: function (a) { return a.name + ' (AGT-' + String(a.id).padStart(6, '0') + ')'; },
      selected: agencies.length === 1 ? agencies[0].id : ''
    });
    if (!isEdit && agencies.length === 1) {
      $('#agencyField').prop('hidden', true);
    }

    KV.fillSelect('#regionSelect', d.regions || [], {
      placeholder: 'Select region',
      value: function (r) { return r.id; },
      label: function (r) { return r.name; }
    });

    KV.fillSelect('#districtSelect', d.districts || [], {
      placeholder: 'Select district',
      value: function (x) { return x.name; },
      label: function (x) { return x.name; }
    });
  }).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/workspace/drivers/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders,
        data: { record_type: recordType }
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load driver details.'));
      });
    }
  });

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      const name = form.elements.name.value.trim();
      const agencyId = form.elements.agency_id.value;
      const dateOfBirth = form.elements.date_of_birth.value;
      const license = form.elements.license_number.value.trim();
      const permitExp = form.elements.permitExpiry.value;
      const permitRef = form.elements.operatorPermit.value.trim();

      if (!name || name.length > 180) errors.push({ field: form.elements.name, msg: 'Name is required (max 180 characters).' });
      if (!isEdit && !agencyId) errors.push({ field: form.elements.agency_id, msg: 'Sponsor Agent is required.' });
      if (!isEdit && !dateOfBirth) errors.push({ field: form.elements.date_of_birth, msg: 'Date of birth is required.' });
      if (dateOfBirth && dateOfBirth > form.elements.date_of_birth.max) errors.push({ field: form.elements.date_of_birth, msg: 'Driver must be at least 18 years old.' });
      if (!license) errors.push({ field: form.elements.license_number, msg: 'Licence / ID is required.' });
      if (permitExp && !permitRef) errors.push({ field: form.elements.operatorPermit, msg: 'Permit expiry requires an operating permit reference.' });
    }

    if (currentStep === 1) {
      const regionId = form.elements.region_id.value;
      const contact = form.elements.contact.value.trim();
      const email = form.elements.email.value.trim().toLowerCase();

      if (!regionId) errors.push({ field: form.elements.region_id, msg: 'Region is required.' });
      if (form.elements.driving_since.value && form.elements.driving_since.value > form.elements.driving_since.max) {
        errors.push({ field: form.elements.driving_since, msg: 'Driving since cannot be a future date.' });
      }
      if (!contact || contact.replace(/\D/g, '').length < 7) {
        errors.push({ field: form.elements.contact, msg: 'Contact phone is required (min 7 digits).' });
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errors.push({ field: form.elements.email, msg: 'Enter a valid email address.' });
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
    const agencyText = form.elements.agency_id.value ? (form.elements.agency_id.selectedOptions[0]?.text || '—') : '—';
    const regionText = form.elements.region_id.value ? (form.elements.region_id.selectedOptions[0]?.text || '—') : '—';
    const items = [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Sponsor Agent', agencyText],
      ['Licence / ID', form.elements.license_number.value.trim() || '—'],
      ['Verification', form.elements.verification.value || '—'],
      ['Region', regionText],
      ['Contact', form.elements.contact.value.trim() || '—'],
      ['Email', form.elements.email.value.trim().toLowerCase() || '—']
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
    const agencyId = form.elements.agency_id.value;
    fd.append('name', form.elements.name.value.trim());
    if (!isEdit && agencyId) fd.append('agency_id', agencyId);
    fd.append('email', form.elements.email.value.trim().toLowerCase());
    fd.append('contact', form.elements.contact.value.trim());
    fd.append('region_id', form.elements.region_id.value);
    fd.append('license_number', form.elements.license_number.value.trim());
    if (form.elements.identityType.value) fd.append('identityType', form.elements.identityType.value);
    if (form.elements.licenceClass.value.trim()) fd.append('licenceClass', form.elements.licenceClass.value.trim());
    if (form.elements.license_expires_at.value) fd.append('license_expires_at', form.elements.license_expires_at.value);
    if (form.elements.verification.value) fd.append('verification', form.elements.verification.value);
    if (form.elements.operatingUse.value) fd.append('operatingUse', form.elements.operatingUse.value);
    if (form.elements.operatorPermit.value.trim()) fd.append('operatorPermit', form.elements.operatorPermit.value.trim());
    if (form.elements.permitExpiry.value) fd.append('permitExpiry', form.elements.permitExpiry.value);
    if (form.elements.district.value) fd.append('district', form.elements.district.value);
    if (form.elements.ward.value.trim()) fd.append('ward', form.elements.ward.value.trim());
    if (form.elements.address.value.trim()) fd.append('address', form.elements.address.value.trim());
    if (form.elements.date_of_birth.value) fd.append('date_of_birth', form.elements.date_of_birth.value);
    if (form.elements.gender.value) fd.append('gender', form.elements.gender.value);
    if (form.elements.emergency_contact_name.value.trim()) fd.append('emergency_contact_name', form.elements.emergency_contact_name.value.trim());
    if (form.elements.emergency_contact_phone.value.trim()) fd.append('emergency_contact_phone', form.elements.emergency_contact_phone.value.trim());
    if (form.elements.driving_since.value) fd.append('driving_since', form.elements.driving_since.value);
    if (form.elements.risk.value) fd.append('risk', form.elements.risk.value);
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

    $.ajax({
      url: apiBase + '/workspace/drivers' + (isEdit ? '/' + editId : ''),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: authHeaders
    })
      .done(function (res) {
        KV.notify(res?.message || (isEdit ? 'Driver updated.' : 'Driver record submitted for review.'), 'success');
        const nextUrl = isEdit
          ? 'view.php?id=' + editId + '&recordType=' + encodeURIComponent(recordType)
          : 'list.php';
        setTimeout(function () { location.href = nextUrl; }, 900);
      })
      .fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not save driver record.'));
      })
      .always(function () { $btn.prop('disabled', false); });
  });

  setStep(0);
});
</script>
</body>
</html>
