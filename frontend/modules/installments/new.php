<?php
$base          = '../../';
$installmentId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$presetLeaseId = isset($_GET['lease_id']) ? (int) $_GET['lease_id'] : 0;
$isEdit        = $installmentId > 0;
$title         = ($isEdit ? 'Edit record' : 'New record') . ' · Instalment schedule';
$activePage    = 'installments';
$crumb         = 'Finance';
$isEditor      = true;
$actionsHtml   = '<a class="light-action" href="list.php">← Back</a>';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="installments" data-id="<?= (int) $installmentId ?>" data-preset-lease="<?= (int) $presetLeaseId ?>" data-step="0" novalidate>
    <div class="editor-guidance">
      <span>Scheduled dues are generated from active lease agreements and updated as payments are allocated.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Evidence and review</span>
    </div>

    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label id="agencyField">Agency *
          <select name="agency_id" id="agencySelect" required <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select agency</option>
          </select>
        </label>
        <label>Name *
          <input type="text" name="name" maxlength="150" required>
        </label>
        <label>Lease agreement *
          <select name="leaseRef" id="leaseSelect" required <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select lease agreement</option>
          </select>
        </label>
        <label>Instalment number *
          <input type="number" name="sequence" min="1" max="3660" required value="1" <?= $isEdit ? 'readonly' : '' ?>>
        </label>
        <label>Amount (TZS) *
          <input type="number" name="amount" min="1" max="999999999999" step="0.01" required>
        </label>
        <label>Due date *
          <input type="date" name="due" required placeholder="DD-MMM-YYYY" value="<?= htmlspecialchars(date('Y-m-d')) ?>">
        </label>
        <label>Expected date
          <input type="date" name="expectedDate" placeholder="DD-MMM-YYYY">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="2000"></textarea>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $installmentId : 'list.php' ?>">Cancel</a>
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
  const user = KV.getUser() || {};
  let step = 0;
  let allLeases = [];

  if ((user.roleSlug || '') === 'driver') {
    location.replace('list.php');
    return;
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

  function setDateVal(el, iso) {
    if (!el) return;
    if (el._flatpickr) el._flatpickr.setDate(iso || '', false);
    else el.value = iso || '';
  }

  function filterLeasesByAgency(agencyId, selectedLeaseId) {
    const filtered = agencyId
      ? allLeases.filter(function (l) { return String(l.agency_id) === String(agencyId); })
      : allLeases;
    KV.fillSelect('#leaseSelect', filtered, {
      placeholder: 'Select lease agreement',
      value: function (l) { return l.id; },
      label: function (l) { return l.lease_number + (l.driver_name ? ' · ' + l.driver_name : ''); },
      selected: selectedLeaseId || ''
    });
  }

  function populateForm(d) {
    form.elements.name.value = d.name || '';
    form.elements.sequence.value = d.installment_number || d.sequence || 1;
    form.elements.amount.value = d.amount != null ? d.amount : '';
    setDateVal(form.elements.due, d.due_date ? String(d.due_date).slice(0, 10) : '');
    setDateVal(form.elements.expectedDate, d.expected_date ? String(d.expected_date).slice(0, 10) : '');
    form.elements.notes.value = d.notes || '';

    const leaseId = d.lease_id || d.lease?.id || '';
    const leaseMatch = allLeases.find(function (l) { return String(l.id) === String(leaseId); });
    const agencyId = leaseMatch?.agency_id || d.lease?.agency_id || '';
    if (agencyId) {
      $('#agencySelect').val(String(agencyId)).trigger('change.select2');
    }
    filterLeasesByAgency(agencyId, leaseId);
  }

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders
  }).done(function (res) {
    const d = res?.data || {};
    const agencies = d.agencies || [];
    allLeases = d.leases || [];

    let defaultAgency = agencies.length === 1 ? agencies[0].id : '';
    if (presetLeaseId) {
      const presetMatch = allLeases.find(function (l) { return String(l.id) === String(presetLeaseId); });
      if (presetMatch) defaultAgency = presetMatch.agency_id;
    }

    KV.fillSelect('#agencySelect', agencies, {
      placeholder: 'Select agency',
      value: function (a) { return a.id; },
      label: function (a) { return a.name; },
      selected: defaultAgency
    });
    if (!isEdit && agencies.length === 1) {
      $('#agencyField').prop('hidden', true);
    }

    filterLeasesByAgency(defaultAgency, presetLeaseId || '');
  }).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/workspace/installments/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load instalment record.'));
      });
    }
  });

  $('#agencySelect').on('change', function () {
    if (!isEdit) filterLeasesByAgency(this.value, '');
  });

  function validateStep(currentStep) {
    clearError();
    const errors = [];
    if (currentStep === 0) {
      if (!isEdit && !form.elements.agency_id.value) errors.push({ field: form.elements.agency_id, msg: 'Agency is required.' });
      if (!form.elements.name.value.trim()) errors.push({ field: form.elements.name, msg: 'Name is required.' });
      if (!form.elements.leaseRef.value) errors.push({ field: form.elements.leaseRef, msg: 'Lease agreement is required.' });
      const seq = Number(form.elements.sequence.value);
      if (!seq || seq < 1) errors.push({ field: form.elements.sequence, msg: 'Instalment number must be at least 1.' });
      const amt = Number(form.elements.amount.value);
      if (!amt || amt <= 0) errors.push({ field: form.elements.amount, msg: 'Amount (TZS) must be greater than 0.' });
      if (!form.elements.due.value) errors.push({ field: form.elements.due, msg: 'Due date is required.' });
    }
    if (errors.length) {
      errors.forEach(function (err) { markInvalid(err.field); });
      showError(errors.length > 1 ? errors[0].msg + ' (' + errors.length + ' fields need attention.)' : errors[0].msg, errors[0].field);
      return false;
    }
    return true;
  }

  function renderReview() {
    const dueTxt = form.elements.due.value ? KV.formatDate(form.elements.due.value) : '—';
    const expTxt = form.elements.expectedDate.value ? KV.formatDate(form.elements.expectedDate.value) : '—';
    const items = [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Lease agreement', form.elements.leaseRef.selectedOptions[0]?.text || '—'],
      ['Instalment #', form.elements.sequence.value || '—'],
      ['Amount (TZS)', form.elements.amount.value ? ('TZS ' + Number(form.elements.amount.value).toLocaleString()) : '—'],
      ['Due date', dueTxt],
      ['Expected date', expTxt]
    ];
    $('#wizardReview').html(items.map(function (p) {
      return '<div><small>' + esc(p[0]) + '</small><b>' + esc(p[1]) + '</b></div>';
    }).join(''));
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
    if (step === 1) renderReview();
  }

  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { clearError(); setStep(Math.max(0, step - 1)); });
  $(form).on('input change', 'input, select, textarea', function () {
    clearFieldInvalid(this);
    if (!$(form).find('.is-invalid').length) $msg.attr('class', '').text('');
  });

  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0)) return;
    const $btn = $('#wizardSave').prop('disabled', true);

    const payload = {
      name: form.elements.name.value.trim(),
      amount: Number(form.elements.amount.value),
      due: form.elements.due.value,
      expectedDate: form.elements.expectedDate.value || null,
      notes: form.elements.notes.value.trim() || null
    };
    if (!isEdit) {
      payload.agency_id = Number(form.elements.agency_id.value);
      payload.leaseRef = Number(form.elements.leaseRef.value);
      payload.sequence = Number(form.elements.sequence.value);
    }

    $.ajax({
      url: apiBase + '/workspace/installments' + (isEdit ? '/' + editId : ''),
      method: isEdit ? 'PATCH' : 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify(payload)
    }).done(function (res) {
      KV.notify(res?.message || (isEdit ? 'Instalment updated.' : 'Instalment created.'), 'success');
      const nextUrl = isEdit ? ('view.php?id=' + editId) : 'list.php';
      setTimeout(function () { location.href = nextUrl; }, 800);
    }).fail(function (xhr) {
      showError(KV.errorMessage(xhr, 'Could not save instalment record.'));
    }).always(function () { $btn.prop('disabled', false); });
  });

  setStep(0);
});
</script>
</body>
</html>
