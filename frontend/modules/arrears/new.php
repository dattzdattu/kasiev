<?php
$base          = '../../';
$arrearsId     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$presetLeaseId = isset($_GET['lease_id']) ? (int) $_GET['lease_id'] : 0;
$isEdit        = $arrearsId > 0;
$title         = ($isEdit ? 'Edit record' : 'New record') . ' · Arrears and recovery';
$activePage    = 'arrears';
$crumb         = 'Finance';
$isEditor      = true;
$actionsHtml = '';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="arrears" data-id="<?= (int) $arrearsId ?>" data-preset-lease="<?= (int) $presetLeaseId ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Follow up on overdue accounts, log promises to pay and record resolution before closing.</span>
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
        <label id="agencyField">Agency *
          <select name="agency_id" id="agencySelect" required <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select agency</option>
          </select>
        </label>

        <label>Overdue installment *
          <select id="installmentSelect" required <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select overdue installment</option>
          </select>
          <input type="hidden" name="installment_id">
        </label>

        <label>Lease agreement
          <input type="text" id="leaseDisplay" readonly>
        </label>

        <label>Amount (TZS)
          <input type="number" name="amount" min="1" max="999999999999" step="0.01" required readonly>
        </label>

        <label>Installment due date
          <input type="date" name="due" required readonly>
        </label>

        <label>Driver name
          <input type="text" name="name" maxlength="150" required readonly>
        </label>

        <label>Contact
          <input type="tel" name="contact" maxlength="30" required readonly>
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Priority
          <select name="priority">
            <option value="Low">Low</option>
            <option value="Medium" selected>Medium</option>
            <option value="High">High</option>
            <option value="Critical">Critical</option>
          </select>
        </label>

        <label>Reminder channel
          <input type="text" name="reminder" maxlength="150" placeholder="e.g. Phone call / SMS">
        </label>

        <label>Next contact
          <input type="date" name="nextContact" placeholder="DD-MMM-YYYY">
        </label>

        <label class="span">Reason
          <input type="text" name="reason" maxlength="150">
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
          <small class="muted">JPEG, PNG, WebP or PDF up to 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">

      <div class="row">
        <button type="button" id="wizardPrev" data-back-url="<?= $isEdit ? 'view.php?id=' . (int) $arrearsId : 'list.php' ?>">Cancel</button>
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
  let allLeases = [];
  let allOverdueInstallments = [];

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

  function applyInstallment(installmentId) {
    const installment = allOverdueInstallments.find(function (item) { return String(item.id) === String(installmentId); });
    form.elements.installment_id.value = installment ? installment.id : '';
    form.elements.name.value = installment?.driver_name || '';
    form.elements.amount.value = installment?.amount || '';
    setDateVal(form.elements.due, installment?.due_date || '');
    form.elements.contact.value = installment?.contact || '';
    $('#leaseDisplay').val(installment ? installment.lease_number : '');
  }

  function filterInstallmentsByAgency(agencyId, selectedLeaseId) {
    const filtered = allOverdueInstallments.filter(function (item) {
      return !agencyId || String(item.agency_id) === String(agencyId);
    });
    const selectedInstallment = selectedLeaseId
      ? filtered.find(function (item) { return String(item.lease_id) === String(selectedLeaseId); })
      : null;
    KV.fillSelect('#installmentSelect', filtered, {
      placeholder: filtered.length ? 'Select overdue installment' : 'No overdue installments available',
      value: function (item) { return item.id; },
      label: function (item) {
        return item.lease_number + ' - Installment ' + item.installment_number + ' - ' + item.driver_name + ' - due ' + KV.formatDate(item.due_date) + ' - TZS ' + Number(item.amount).toLocaleString();
      },
      selected: selectedInstallment?.id || ''
    });
    applyInstallment(selectedInstallment?.id || '');
  }

  function populateForm(a) {
    form.elements.name.value = a.name || '';
    form.elements.amount.value = a.amount != null ? a.amount : '';
    setDateVal(form.elements.due, a.due_date ? String(a.due_date).slice(0, 10) : '');
    form.elements.contact.value = a.contact || '';
    $(form.elements.priority).val(a.priority || 'Medium').trigger('change.select2');
    form.elements.reminder.value = a.reminder || '';
    setDateVal(form.elements.nextContact, a.next_contact ? String(a.next_contact).slice(0, 10) : '');
    form.elements.reason.value = a.reason || '';
    form.elements.notes.value = a.notes || '';

    const agencyId = a.agency_id || '';
    if (agencyId) $('#agencySelect').val(String(agencyId)).trigger('change.select2');
    $('#leaseDisplay').val(allLeases.find(function (lease) { return String(lease.id) === String(a.lease_id); })?.lease_number || '');
    form.elements.installment_id.value = a.installment_id || '';
    const installmentLabel = a.installment
      ? 'Installment ' + a.installment.installment_number + ' - ' + KV.formatDate(String(a.installment.due_date).slice(0, 10))
      : 'Legacy arrears record';
    $('#installmentSelect').empty().append($('<option>').val(a.installment_id || '').text(installmentLabel));
  }

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders,
    data: { include_overdue_installments: 1 }
  }).done(function (res) {
    const d = res?.data || {};
    const agencies = d.agencies || [];
    allLeases = d.leases || [];
    allOverdueInstallments = d.overdue_installments || [];

    let defaultAgency = agencies.length === 1 ? agencies[0].id : '';
    if (presetLeaseId) {
      const match = allLeases.find(function (l) { return String(l.id) === String(presetLeaseId); });
      if (match) defaultAgency = match.agency_id;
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
    filterInstallmentsByAgency(defaultAgency, presetLeaseId || '');
  }).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/workspace/arrears/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load arrears record.'));
      });
    }
  });

  $('#agencySelect').on('change', function () {
    if (!isEdit) filterInstallmentsByAgency(this.value, '');
  });

  $('#installmentSelect').on('change', function () {
    applyInstallment(this.value);
  });

  function validateStep(currentStep) {
    clearError();
    const errors = [];
    if (currentStep === 0) {
      if (!isEdit && !form.elements.agency_id.value) errors.push({ field: form.elements.agency_id, msg: 'Agency is required.' });
      if (!form.elements.name.value.trim()) errors.push({ field: form.elements.name, msg: 'Name is required.' });
      if (!isEdit && !form.elements.installment_id.value) errors.push({ field: document.getElementById('installmentSelect'), msg: 'Select an overdue installment.' });
      const amt = Number(form.elements.amount.value);
      if (!amt || amt <= 0) errors.push({ field: form.elements.amount, msg: 'Amount (TZS) must be greater than 0.' });
      if (!form.elements.due.value) errors.push({ field: form.elements.due, msg: 'Due date is required.' });
      const contact = form.elements.contact.value.trim();
      if (!contact || contact.replace(/\D/g, '').length < 7) {
        errors.push({ field: form.elements.contact, msg: 'Contact phone is required (min 7 digits).' });
      }
    }
    if (currentStep === 2) {
      const file = form.elements.attachment.files[0];
      if (file) {
        const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
          errors.push({ field: form.elements.attachment, msg: 'Attachment must be JPG, PNG, WebP or PDF up to 2 MB.' });
        }
      }
    }
    if (errors.length) {
      errors.forEach(function (err) { markInvalid(err.field); });
      showError(errors.length > 1 ? errors[0].msg + ' (' + errors.length + ' fields need attention.)' : errors[0].msg, errors[0].field);
      return false;
    }
    return true;
  }

  function renderReview() {
    const items = [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Lease agreement', $('#leaseDisplay').val() || '—'],
      ['Overdue installment', $('#installmentSelect option:selected').text() || '—'],
      ['Amount (TZS)', form.elements.amount.value ? ('TZS ' + Number(form.elements.amount.value).toLocaleString()) : '—'],
      ['Due date', form.elements.due.value ? KV.formatDate(form.elements.due.value) : '—'],
      ['Contact', form.elements.contact.value.trim() || '—'],
      ['Priority', form.elements.priority.value || 'Medium']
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

    const fd = new FormData();
    if (isEdit) fd.append('_method', 'PATCH');
    else {
      fd.append('agency_id', form.elements.agency_id.value);
      fd.append('installment_id', form.elements.installment_id.value);
    }
    fd.append('priority', form.elements.priority.value || 'Medium');
    if (form.elements.reminder.value.trim()) fd.append('reminder', form.elements.reminder.value.trim());
    if (form.elements.nextContact.value) fd.append('nextContact', form.elements.nextContact.value);
    if (form.elements.reason.value.trim()) fd.append('reason', form.elements.reason.value.trim());
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

    $.ajax({
      url: apiBase + '/workspace/arrears' + (isEdit ? '/' + editId : ''),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      KV.notify(res?.message || (isEdit ? 'Arrears record updated.' : 'Arrears record created.'), 'success');
      const nextUrl = isEdit ? ('view.php?id=' + editId) : 'list.php';
      setTimeout(function () { location.href = nextUrl; }, 800);
    }).fail(function (xhr) {
      showError(KV.errorMessage(xhr, 'Could not save arrears record.'));
    }).always(function () { $btn.prop('disabled', false); });
  });

  setStep(0);
});
</script>
</body>
</html>
