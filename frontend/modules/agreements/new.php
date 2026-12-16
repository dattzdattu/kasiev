<?php
$base           = '../../';
$agreementId    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$presetDriverId = isset($_GET['driver_id']) ? (int) $_GET['driver_id'] : 0;
$isEdit         = $agreementId > 0;
$title          = ($isEdit ? 'Edit record' : 'New record') . ' · Lease agreements';
$activePage     = 'agreements';
$crumb          = 'Leasing';
$isEditor       = true;
$actionsHtml    = '<a class="light-action" href="list.php">← Back</a>';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="agreements" data-id="<?= (int) $agreementId ?>" data-preset-driver="<?= (int) $presetDriverId ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Record itemised costs, repayment terms, early settlement and the ownership option before approval.</span>
      <a target="_blank" rel="noopener noreferrer" href="https://www.bot.go.tz/DFDI/ConsumerProtection?lang=en">Bank of Tanzania</a>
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

        <label>Lease number *
          <input type="text" name="lease_number" maxlength="80" required placeholder="Enter lease number" <?= $isEdit ? 'readonly' : '' ?>>
        </label>

        <label id="agencyField">Agent application *
          <select name="agency_id" id="agencySelect" required <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select agent application</option>
          </select>
        </label>

        <label>Driver *
          <select name="driver_id" id="driverSelect" required <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select driver</option>
          </select>
        </label>

        <label>Vehicle *
          <select name="vehicle_id" id="vehicleSelect" required <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select vehicle</option>
          </select>
        </label>

        <label>Payment plan *
          <select name="plan" id="leasePlan" required>
            <option value="Lump-sum purchase">Lump-sum purchase</option>
            <option value="12 months">12 months</option>
            <option value="24 months" selected>24 months</option>
            <option value="36 months">36 months</option>
            <option value="Custom">Custom</option>
          </select>
        </label>

        <label>Installment count / Term * (1–3660)
          <input type="number" name="installment_count" id="installmentCount" min="1" max="3660" required value="24" <?= $isEdit ? 'readonly' : '' ?>>
        </label>

        <label>Frequency
          <select name="frequency" id="frequencySelect">
            <option value="Daily">Daily</option>
            <option value="Weekly">Weekly</option>
            <option value="Monthly" selected>Monthly</option>
          </select>
        </label>

        <label>Date
          <input type="date" name="date" placeholder="DD-MMM-YYYY">
        </label>

        <label>Due date *
          <input type="date" name="due" required placeholder="DD-MMM-YYYY" <?= $isEdit ? 'readonly' : '' ?>>
        </label>

        <label>Start date *
          <input type="date" name="start_date" required placeholder="DD-MMM-YYYY" <?= $isEdit ? 'readonly' : '' ?>>
        </label>

        <label>Signature / Delivery date
          <input type="date" name="delivered_at" placeholder="DD-MMM-YYYY">
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Amount (TZS) *
          <input type="number" name="total_amount" id="totalAmount" min="1" max="999999999999" step="0.01" required <?= $isEdit ? 'readonly' : '' ?>>
        </label>

        <label>Deposit (TZS)
          <input type="number" name="deposit" min="0" step="0.01" value="0">
        </label>

        <label>Instalment (TZS) *
          <input type="number" name="daily_installment" id="dailyInstallment" min="1" max="9999999999" step="0.01" required <?= $isEdit ? 'readonly' : '' ?>>
        </label>

        <label>Grace days (0–90)
          <input type="number" name="graceDays" min="0" max="90" value="3">
        </label>

        <label>Method
          <select name="method">
            <option value="">Select payment method</option>
            <option value="M-Pesa">M-Pesa</option>
            <option value="Airtel Money">Airtel Money</option>
            <option value="Mixx by Yas">Mixx by Yas</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="Cash">Cash</option>
          </select>
        </label>

        <label>Custom term rationale
          <input type="text" name="rationale" maxlength="150">
        </label>

        <label>Disclosure document version
          <input type="text" name="disclosureVersion" maxlength="100" value="v1.2">
        </label>

        <label>Disclosure delivered on
          <input type="date" name="disclosureDate" placeholder="DD-MMM-YYYY">
        </label>

        <label class="span">Itemised interest, fees and charges
          <textarea name="feeDisclosure" rows="2" maxlength="4000"></textarea>
        </label>

        <label class="span">Purchase option and ownership transfer terms
          <textarea name="ownershipTerms" rows="2" maxlength="4000"></textarea>
        </label>

        <label class="span">Early settlement terms
          <textarea name="earlySettlement" rows="2" maxlength="4000"></textarea>
        </label>

        <label class="span">Default and termination terms
          <textarea name="defaultTerms" rows="2" maxlength="4000"></textarea>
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
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $agreementId : 'list.php' ?>">Cancel</a>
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
  const presetDriverId = Number(form.dataset.presetDriver || 0);
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#formMessage');
  let step = 0;
  let allDrivers = [];
  let allVehicles = [];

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

  function filterByAgency(agencyId, selectedDriverId, selectedVehicleId) {
    const agId = Number(agencyId || 0);
    const drivers = agId ? allDrivers.filter(function (d) { return Number(d.agency_id) === agId; }) : allDrivers;
    const vehicles = agId ? allVehicles.filter(function (v) { return Number(v.agency_id) === agId; }) : allVehicles;

    KV.fillSelect('#driverSelect', drivers, {
      placeholder: 'Select driver',
      value: function (d) { return d.id; },
      label: function (d) { return (d.name || 'Driver') + ' (' + (d.driver_number || ('DRV-' + d.id)) + ')'; },
      selected: selectedDriverId ? String(selectedDriverId) : ''
    });

    KV.fillSelect('#vehicleSelect', vehicles, {
      placeholder: 'Select vehicle',
      value: function (v) { return v.id; },
      label: function (v) { return (v.registration_number || ('#' + v.id)) + ' · ' + (v.model || ''); },
      selected: selectedVehicleId ? String(selectedVehicleId) : ''
    });
  }

  $('#agencySelect').on('change', function () {
    filterByAgency(this.value);
  });

  $('#leasePlan').on('change', function () {
    if (isEdit) return;
    const p = this.value;
    if (p === 'Lump-sum purchase') {
      $('#installmentCount').val('1');
      $('#frequencySelect').val('Monthly').trigger('change.select2');
    } else if (p === '12 months') {
      $('#installmentCount').val('12');
      $('#frequencySelect').val('Monthly').trigger('change.select2');
    } else if (p === '24 months') {
      $('#installmentCount').val('24');
      $('#frequencySelect').val('Monthly').trigger('change.select2');
    } else if (p === '36 months') {
      $('#installmentCount').val('36');
      $('#frequencySelect').val('Monthly').trigger('change.select2');
    }
  });

  $('#totalAmount, #installmentCount').on('input', function () {
    if (isEdit) return;
    const total = Number($('#totalAmount').val()) || 0;
    const count = Number($('#installmentCount').val()) || 0;
    if (total > 0 && count > 0) {
      $('#dailyInstallment').val((total / count).toFixed(2).replace(/\.00$/, ''));
    }
  });

  $('#dailyInstallment').on('input', function () {
    if (isEdit) return;
    const inst = Number(this.value) || 0;
    const count = Number($('#installmentCount').val()) || 0;
    if (inst > 0 && count > 0) {
      $('#totalAmount').val((inst * count).toFixed(2).replace(/\.00$/, ''));
    }
  });

  function populateForm(a) {
    if (a.status !== 'active') {
      showError('Only active agreements can be edited.');
      $('#wizardNext, #wizardSave').prop('disabled', true);
    }
    form.elements.name.value = a.name || '';
    form.elements.lease_number.value = a.lease_number || '';
    if (a.agency_id) {
      $(form.elements.agency_id).val(String(a.agency_id)).trigger('change.select2');
    }
    if (a.driver && a.driver.id) {
      const $dr = $('#driverSelect');
      if (!$dr.find('option[value="' + a.driver.id + '"]').length) {
        $dr.append('<option value="' + esc(a.driver.id) + '">' + esc((a.driver.name || '') + ' (' + (a.driver.driver_number || '') + ')') + '</option>');
      }
      $dr.val(String(a.driver.id)).trigger('change.select2');
    }
    if (a.vehicle && a.vehicle.id) {
      const $vh = $('#vehicleSelect');
      if (!$vh.find('option[value="' + a.vehicle.id + '"]').length) {
        $vh.append('<option value="' + esc(a.vehicle.id) + '">' + esc((a.vehicle.registration_number || '') + ' · ' + (a.vehicle.model || '')) + '</option>');
      }
      $vh.val(String(a.vehicle.id)).trigger('change.select2');
    }
    $('#leasePlan').val(a.plan || '24 months').trigger('change.select2');
    $('#installmentCount').val(a.installment_count != null ? a.installment_count : '');
    $('#frequencySelect').val(a.frequency || 'Monthly').trigger('change.select2');
    setDateVal(form.elements.date, a.agreement_date || '');
    setDateVal(form.elements.due, a.first_due_date || '');
    setDateVal(form.elements.start_date, a.start_date || '');
    setDateVal(form.elements.delivered_at, a.delivered_at || '');
    $('#totalAmount').val(a.total_amount != null ? a.total_amount : '');
    form.elements.deposit.value = a.deposit != null ? a.deposit : 0;
    $('#dailyInstallment').val(a.daily_installment != null ? a.daily_installment : '');
    form.elements.graceDays.value = a.grace_days != null ? a.grace_days : 3;
    $(form.elements.method).val(a.method || '').trigger('change.select2');
    form.elements.rationale.value = a.rationale || '';
    form.elements.disclosureVersion.value = a.disclosure_version || '';
    setDateVal(form.elements.disclosureDate, a.disclosure_date || '');
    form.elements.feeDisclosure.value = a.fee_disclosure || '';
    form.elements.ownershipTerms.value = a.ownership_terms || '';
    form.elements.earlySettlement.value = a.early_settlement || '';
    form.elements.defaultTerms.value = a.default_terms || '';
    form.elements.notes.value = a.notes || '';
  }

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders
  }).done(function (res) {
    const d = (res && res.data) || {};
    const agencies = d.agencies || [];
    allDrivers = d.drivers || [];
    allVehicles = d.vehicles || [];

    let initialAgency = agencies.length === 1 ? String(agencies[0].id) : '';
    if (presetDriverId) {
      const matchedDriver = allDrivers.find(function (dr) { return Number(dr.id) === presetDriverId; });
      if (matchedDriver && matchedDriver.agency_id) {
        initialAgency = String(matchedDriver.agency_id);
      }
    }

    KV.fillSelect('#agencySelect', agencies, {
      placeholder: 'Select agent application',
      value: function (a) { return a.id; },
      label: function (a) { return a.name + ' (AGT-' + String(a.id).padStart(3, '0') + ')'; },
      selected: initialAgency
    });
    if (!isEdit && agencies.length === 1) {
      $('#agencyField').prop('hidden', true);
    }

    filterByAgency(initialAgency, presetDriverId || '', '');
  }).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/workspace/agreements/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load agreement details.'));
      });
    }
  });

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      const name = form.elements.name.value.trim();
      const leaseNo = form.elements.lease_number.value.trim();
      const agencyId = form.elements.agency_id.value;
      const driverId = form.elements.driver_id.value;
      const vehicleId = form.elements.vehicle_id.value;
      const count = Number(form.elements.installment_count.value);
      const startDate = form.elements.start_date.value;
      const dueDate = form.elements.due.value;

      if (!name) errors.push({ field: form.elements.name, msg: 'Name is required.' });
      if (!leaseNo) errors.push({ field: form.elements.lease_number, msg: 'Lease number is required.' });
      if (!isEdit && !agencyId) errors.push({ field: form.elements.agency_id, msg: 'Agent application is required.' });
      if (!isEdit && !driverId) errors.push({ field: form.elements.driver_id, msg: 'Driver is required.' });
      if (!isEdit && !vehicleId) errors.push({ field: form.elements.vehicle_id, msg: 'Vehicle is required.' });
      if (!count || count < 1 || count > 3660) errors.push({ field: form.elements.installment_count, msg: 'Installment count must be 1–3660.' });
      if (!startDate) errors.push({ field: form.elements.start_date, msg: 'Start date is required.' });
      if (!dueDate) errors.push({ field: form.elements.due, msg: 'Due date is required.' });
      if (startDate && dueDate && dueDate < startDate) {
        errors.push({ field: form.elements.due, msg: 'Due date must be on or after Start date.' });
      }
    }

    if (currentStep === 1) {
      const total = Number(form.elements.total_amount.value);
      const deposit = Number(form.elements.deposit.value || 0);
      const inst = Number(form.elements.daily_installment.value);
      const count = Number(form.elements.installment_count.value);
      const plan = form.elements.plan.value;
      const rationale = form.elements.rationale.value.trim();
      const discDate = form.elements.disclosureDate.value;
      const delivDate = form.elements.delivered_at.value;

      if (!total || total <= 0) errors.push({ field: form.elements.total_amount, msg: 'Amount (TZS) must be positive.' });
      if (deposit < 0 || (total > 0 && deposit >= total)) {
        errors.push({ field: form.elements.deposit, msg: 'Deposit must be nonnegative and less than total amount.' });
      }
      if (!inst || inst <= 0) errors.push({ field: form.elements.daily_installment, msg: 'Instalment (TZS) must be positive.' });
      if (!isEdit && total > 0 && inst > 0 && count > 0 && Math.round(total * 100) !== Math.round(inst * 100) * count) {
        errors.push({ field: form.elements.daily_installment, msg: 'Amount must equal Instalment × Installment count.' });
      }
      if (plan === 'Custom' && !rationale) {
        errors.push({ field: form.elements.rationale, msg: 'Custom term rationale is required for the Custom plan.' });
      }
      if (discDate && delivDate && discDate > delivDate) {
        errors.push({ field: form.elements.disclosureDate, msg: 'Disclosure date must be on or before Signature / Delivery date.' });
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
    const driverText = form.elements.driver_id.value ? (form.elements.driver_id.selectedOptions[0]?.text || '—') : '—';
    const vehicleText = form.elements.vehicle_id.value ? (form.elements.vehicle_id.selectedOptions[0]?.text || '—') : '—';
    const items = [
      ['Lease number', form.elements.lease_number.value.trim() || '—'],
      ['Driver', driverText],
      ['Vehicle', vehicleText],
      ['Payment plan', form.elements.plan.value || '—'],
      ['Amount (TZS)', form.elements.total_amount.value || '—'],
      ['Instalment (TZS)', form.elements.daily_installment.value || '—']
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
    fd.append('name', form.elements.name.value.trim());
    fd.append('plan', form.elements.plan.value);
    fd.append('frequency', form.elements.frequency.value);
    fd.append('deposit', form.elements.deposit.value || '0');
    fd.append('graceDays', form.elements.graceDays.value || '0');
    if (form.elements.method.value) fd.append('method', form.elements.method.value);
    if (form.elements.rationale.value.trim()) fd.append('rationale', form.elements.rationale.value.trim());
    if (form.elements.disclosureVersion.value.trim()) fd.append('disclosureVersion', form.elements.disclosureVersion.value.trim());
    if (form.elements.disclosureDate.value) fd.append('disclosureDate', form.elements.disclosureDate.value);
    if (form.elements.feeDisclosure.value.trim()) fd.append('feeDisclosure', form.elements.feeDisclosure.value.trim());
    if (form.elements.ownershipTerms.value.trim()) fd.append('ownershipTerms', form.elements.ownershipTerms.value.trim());
    if (form.elements.earlySettlement.value.trim()) fd.append('earlySettlement', form.elements.earlySettlement.value.trim());
    if (form.elements.defaultTerms.value.trim()) fd.append('defaultTerms', form.elements.defaultTerms.value.trim());
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

    if (!isEdit) {
      fd.append('agency_id', form.elements.agency_id.value);
      fd.append('driver_id', form.elements.driver_id.value);
      fd.append('vehicle_id', form.elements.vehicle_id.value);
      fd.append('lease_number', form.elements.lease_number.value.trim());
      fd.append('installment_count', form.elements.installment_count.value);
      fd.append('total_amount', form.elements.total_amount.value);
      fd.append('daily_installment', form.elements.daily_installment.value);
      fd.append('start_date', form.elements.start_date.value);
      fd.append('due', form.elements.due.value);
      if (form.elements.date.value) fd.append('date', form.elements.date.value);
      if (form.elements.delivered_at.value) fd.append('delivered_at', form.elements.delivered_at.value);
    }

    $.ajax({
      url: apiBase + '/workspace/agreements' + (isEdit ? '/' + editId : ''),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: authHeaders
    })
      .done(function (res) {
        KV.notify(res?.message || (isEdit ? 'Agreement updated.' : 'Lease agreement created.'), 'success');
        const newId = (res && res.data && res.data.id) || editId;
        setTimeout(function () { location.href = newId ? 'view.php?id=' + newId : 'list.php'; }, 900);
      })
      .fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not save lease agreement.'));
      })
      .always(function () { $btn.prop('disabled', false); });
  });

  setStep(0);
});
</script>
</body>
</html>
