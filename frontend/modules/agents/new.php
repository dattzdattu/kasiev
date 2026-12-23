<?php
$base        = '../../';
$editId      = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$recordType  = $_GET['recordType'] ?? 'agency';
$isEdit      = $editId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Agent applications';
$activePage  = 'agents';
$crumb       = 'Commercial';
$isEditor    = true;
$actionsHtml = '';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="agents" data-id="<?= (int) $editId ?>" data-type="<?= htmlspecialchars($recordType) ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Use sample business details. Review registration and permit references when required.</span>
      <a target="_blank" rel="noopener noreferrer" href="https://www.brela.go.tz/services/registration-of-companies">BRELA</a>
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

        <label>Business structure
          <select name="businessType">
            <option value="">Select business structure</option>
            <option value="Sole proprietor">Sole proprietor</option>
            <option value="Partnership">Partnership</option>
            <option value="Company">Company</option>
            <option value="Other">Other</option>
          </select>
        </label>

        <label>Business registry
          <input type="text" name="registrationAuthority" maxlength="120">
        </label>

        <label>Business registration
          <input type="text" name="businessId" maxlength="120">
        </label>

        <label>Tax ID
          <input type="text" name="taxId" maxlength="120">
        </label>

        <label>Business permit reference
          <input type="text" name="permitRef" maxlength="120">
        </label>

        <label>Permit expiry
          <input type="date" name="permitExpiry">
        </label>

        <label>Contact person
          <input type="text" name="contactName" maxlength="180">
        </label>

        <label>Licence / ID <?= $isEdit ? '' : '*' ?>
          <input type="text" name="license" maxlength="120" <?= $isEdit ? '' : 'required' ?>>
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Region *
          <select name="region_id" id="regionSelect" required>
            <option value="">Loading regions...</option>
          </select>
        </label>

        <label>District
          <select name="district" id="districtSelect">
            <option value="">Select district</option>
          </select>
        </label>

        <label>Ward
          <input type="text" name="ward" maxlength="120">
        </label>

        <label>Address <?= $isEdit ? '' : '*' ?>
          <input type="text" name="address" maxlength="1000" <?= $isEdit ? '' : 'required' ?>>
        </label>

        <label>Contact <?= $isEdit ? '' : '*' ?>
          <input type="tel" name="contact" maxlength="30" <?= $isEdit ? '' : 'required' ?> placeholder="+255700000000">
        </label>

        <label>Email *
          <input type="email" name="email" maxlength="255" required>
        </label>

        <label>Onboarding date
          <input type="date" name="onboardingDate" value="<?= date('Y-m-d') ?>">
        </label>

        <label>Risk
          <select name="risk">
            <option value="">Select risk level</option>
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>
          </select>
        </label>

        <label>Rating (1–5)
          <input type="number" name="rating" min="1" max="5" step="0.1">
        </label>

        <?php if (!$isEdit): ?>
          <label>Account password * (min 12 chars)
            <input type="password" name="password" minlength="12" required autocomplete="new-password">
          </label>
          <label>Confirm password *
            <input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password">
          </label>
        <?php endif; ?>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="<?= $isEdit ? '2000' : '700' ?>"></textarea>
        </label>

        <label class="span">Attachment
          <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">

      <div class="row">
        <button type="button" id="wizardPrev" data-back-url="<?= $isEdit ? 'view.php?id=' . (int) $editId . '&recordType=' . urlencode($recordType) : 'list.php' ?>">Cancel</button>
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
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const $msg = $('#formMessage');
  const todayInTanzania = new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Dar_es_Salaam' }).format(new Date());
  form.elements.permitExpiry.min = todayInTanzania;
  if (form.elements.permitExpiry._flatpickr) {
    form.elements.permitExpiry._flatpickr.set('minDate', todayInTanzania);
  }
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

  function populateForm(a) {
    form.elements.name.value = a.name || '';
    $(form.elements.businessType).val(a.business_type || '').trigger('change.select2');
    form.elements.registrationAuthority.value = a.registration_authority || '';
    form.elements.businessId.value = a.business_id || '';
    form.elements.taxId.value = a.tax_id || '';
    form.elements.permitRef.value = a.permit_reference || '';
    setDateVal(form.elements.permitExpiry, a.permit_expiry || '');
    form.elements.contactName.value = a.contact_name || '';
    form.elements.license.value = a.license_number || '';
    if (a.region && a.region.id) {
      $(form.elements.region_id).val(String(a.region.id)).trigger('change.select2');
    }
    if (a.district) {
      const $dist = $(form.elements.district);
      if ($dist.find('option').filter(function () { return this.value === a.district; }).length === 0) {
        $dist.append('<option value="' + KV.escapeHtml(a.district) + '">' + KV.escapeHtml(a.district) + '</option>');
      }
      $dist.val(a.district).trigger('change.select2');
    } else {
      $(form.elements.district).val('').trigger('change.select2');
    }
    form.elements.ward.value = a.ward || '';
    form.elements.address.value = a.address || '';
    form.elements.contact.value = a.phone || '';
    form.elements.email.value = a.email || '';
    setDateVal(form.elements.onboardingDate, a.onboarding_date || '');
    $(form.elements.risk).val(a.risk_level || '').trigger('change.select2');
    form.elements.rating.value = a.rating != null ? a.rating : '';
    form.elements.notes.value = a.notes || '';
  }

  const reqRegions = $.ajax({
    url: apiBase + '/regions',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders
  }).done(function (res) {
    const regions = (res && res.data) || [];
    const opts = ['<option value="">Select region</option>'].concat(regions.map(function (r) {
      return '<option value="' + KV.escapeHtml(r.id) + '">' + KV.escapeHtml(r.name) + '</option>';
    }));
    $('#regionSelect').html(opts.join('')).trigger('change.select2');
  });

  const reqDistricts = $.ajax({
    url: apiBase + '/admin/masters/districts',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders
  }).done(function (res) {
    const districts = ((res && res.data) || []).filter(function (d) { return d.active; });
    const opts = ['<option value="">Select district</option>'].concat(districts.map(function (d) {
      return '<option value="' + KV.escapeHtml(d.name) + '">' + KV.escapeHtml(d.name) + '</option>';
    }));
    $('#districtSelect').html(opts.join('')).trigger('change.select2');
  });

  $.when(reqRegions, reqDistricts).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/agencies/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (agRes) {
        if (agRes && agRes.data) populateForm(agRes.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load agency details.'));
      });
    }
  });

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      const name = form.elements.name.value.trim();
      const license = form.elements.license.value.trim();
      const permitExpiry = form.elements.permitExpiry.value;
      const permitRef = form.elements.permitRef.value.trim();

      if (!name || name.length > 180) {
        errors.push({ field: form.elements.name, msg: 'Name is required (max 180 characters).' });
      }
      if (!isEdit && !license) {
        errors.push({ field: form.elements.license, msg: 'Licence / ID is required.' });
      }
      if (permitExpiry && !permitRef) {
        errors.push({ field: form.elements.permitRef, msg: 'Permit expiry requires a business permit reference.' });
      }
      if (permitExpiry && permitExpiry < todayInTanzania) {
        errors.push({ field: form.elements.permitExpiry, msg: 'Permit expiry must be today or a future date.' });
      }
    }

    if (currentStep === 1) {
      const regionId = form.elements.region_id.value;
      const address = form.elements.address.value.trim();
      const contact = form.elements.contact.value.trim();
      const email = form.elements.email.value.trim().toLowerCase();
      const rating = form.elements.rating.value;

      if (!regionId) {
        errors.push({ field: form.elements.region_id, msg: 'Region is required.' });
      }
      if (!isEdit && !address) {
        errors.push({ field: form.elements.address, msg: 'Address is required.' });
      }
      if (!isEdit && (!contact || contact.replace(/\D/g, '').length < 7)) {
        errors.push({ field: form.elements.contact, msg: 'Contact phone is required (min 7 digits).' });
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errors.push({ field: form.elements.email, msg: 'Enter a valid email address.' });
      }
      if (rating !== '' && (Number(rating) < 1 || Number(rating) > 5)) {
        errors.push({ field: form.elements.rating, msg: 'Rating must be between 1 and 5.' });
      }
      if (!isEdit) {
        const pw = form.elements.password.value;
        const pwc = form.elements.password_confirmation.value;
        if (pw.length < 12) {
          errors.push({ field: form.elements.password, msg: 'Password must be at least 12 characters.' });
        }
        if (pw !== pwc) {
          errors.push({ field: form.elements.password_confirmation, msg: 'Passwords do not match.' });
        }
      }
    }

    if (currentStep === 2) {
      const file = form.elements.attachment.files[0];
      if (file) {
        const okTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
          errors.push({ field: form.elements.attachment, msg: 'Attachment must be JPG, PNG, or PDF up to 2 MB.' });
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
    const regionText = form.elements.region_id.value
      ? (form.elements.region_id.selectedOptions[0]?.text || '—')
      : '—';
    const items = [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Business structure', form.elements.businessType.value || '—'],
      ['Licence / ID', form.elements.license.value.trim() || '—'],
      ['Region', regionText],
      ['Contact', form.elements.contact.value.trim() || '—'],
      ['Email', form.elements.email.value.trim().toLowerCase() || '—'],
      ['Risk', form.elements.risk.value || '—'],
    ];
    $('#wizardReview').html(items.map(function (pair) {
      return '<div><small>' + KV.escapeHtml(pair[0]) + '</small><b>' + KV.escapeHtml(pair[1]) + '</b></div>';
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
    const email = form.elements.email.value.trim().toLowerCase();

    if (!isEdit) {
      const fd = new FormData();
      fd.append('name', form.elements.name.value.trim());
      fd.append('region_id', form.elements.region_id.value);
      fd.append('contact', form.elements.contact.value.trim());
      fd.append('email', email);
      fd.append('password', form.elements.password.value);
      fd.append('password_confirmation', form.elements.password_confirmation.value);
      fd.append('address', form.elements.address.value.trim());
      fd.append('license', form.elements.license.value.trim());
      if (form.elements.businessType.value) fd.append('business_type', form.elements.businessType.value);
      if (form.elements.registrationAuthority.value.trim()) fd.append('registration_authority', form.elements.registrationAuthority.value.trim());
      if (form.elements.businessId.value.trim()) fd.append('business_id', form.elements.businessId.value.trim());
      if (form.elements.taxId.value.trim()) fd.append('tax_id', form.elements.taxId.value.trim());
      if (form.elements.permitRef.value.trim()) fd.append('permit_reference', form.elements.permitRef.value.trim());
      if (form.elements.permitExpiry.value) fd.append('permit_expiry', form.elements.permitExpiry.value);
      if (form.elements.contactName.value.trim()) fd.append('contact_name', form.elements.contactName.value.trim());
      if (form.elements.district.value.trim()) fd.append('district', form.elements.district.value.trim());
      if (form.elements.ward.value.trim()) fd.append('ward', form.elements.ward.value.trim());
      if (form.elements.onboardingDate.value) fd.append('onboarding_date', form.elements.onboardingDate.value);
      if (form.elements.risk.value) fd.append('risk_level', form.elements.risk.value);
      if (form.elements.rating.value !== '') fd.append('rating', form.elements.rating.value);
      if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
      if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

      $.ajax({
        url: apiBase + '/agent-applications',
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        dataType: 'json',
        headers: authHeaders
      })
        .done(function (res) {
          KV.notify(res?.message || 'Agent application submitted.', 'success');
          setTimeout(function () { location.href = 'list.php'; }, 1000);
        })
        .fail(function (xhr) {
          showError(KV.errorMessage(xhr, 'Could not submit application.'));
        })
        .always(function () { $btn.prop('disabled', false); });
    } else {
      const payload = {
        name: form.elements.name.value.trim(),
        region_id: Number(form.elements.region_id.value),
        business_type: form.elements.businessType.value || null,
        registration_authority: form.elements.registrationAuthority.value.trim() || null,
        business_id: form.elements.businessId.value.trim() || null,
        tax_id: form.elements.taxId.value.trim() || null,
        license_number: form.elements.license.value.trim() || null,
        permit_reference: form.elements.permitRef.value.trim() || null,
        permit_expiry: form.elements.permitExpiry.value || null,
        contact_name: form.elements.contactName.value.trim() || null,
        district: form.elements.district.value.trim() || null,
        ward: form.elements.ward.value.trim() || null,
        email: email,
        phone: form.elements.contact.value.trim() || null,
        address: form.elements.address.value.trim() || null,
        onboarding_date: form.elements.onboardingDate.value || null,
        risk_level: form.elements.risk.value || null,
        rating: form.elements.rating.value !== '' ? Number(form.elements.rating.value) : null,
        notes: form.elements.notes.value.trim() || null
      };
      const fd = new FormData();
      fd.append('_method', 'PATCH');
      Object.keys(payload).forEach(function (key) {
        fd.append(key, payload[key] == null ? '' : String(payload[key]));
      });
      if (form.elements.attachment.files[0]) {
        fd.append('attachment', form.elements.attachment.files[0]);
      }

      $.ajax({
        url: apiBase + '/agencies/' + editId,
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        dataType: 'json',
        headers: authHeaders
      })
        .done(function () {
          KV.notify('Agency updated successfully.', 'success');
          setTimeout(function () { location.href = 'view.php?id=' + editId + '&recordType=agency'; }, 1000);
        })
        .fail(function (xhr) {
          showError(KV.errorMessage(xhr, 'Could not update agency.'));
        })
        .always(function () { $btn.prop('disabled', false); });
    }
  });

  setStep(0);
});
</script>
</body>
</html>
