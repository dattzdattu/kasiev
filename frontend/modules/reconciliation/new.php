<?php
$base             = '../../';
$reconciliationId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit           = $reconciliationId > 0;
$title            = ($isEdit ? 'Edit record' : 'New record') . ' · Reconciliation';
$activePage       = 'reconciliation';
$crumb            = 'Finance';
$isEditor         = true;
$actionsHtml      = '<a class="light-action" href="list.php">← Back</a>';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="reconciliation" data-id="<?= (int) $reconciliationId ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Compare confirmed collections against bank or mobile-money statement entries and flag any variance.</span>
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
          <select name="agency_id" id="agencySelect" required>
            <option value="">Select agency</option>
          </select>
        </label>

        <label>Name *
          <input type="text" name="name" maxlength="150" required>
        </label>

        <label>Payment *
          <select name="paymentRef" id="paymentSelect" required>
            <option value="">Select payment</option>
          </select>
        </label>

        <label>Statement reference *
          <input type="text" name="statement" maxlength="100" required>
        </label>

        <label>Settlement date
          <input type="date" name="settlementDate" placeholder="DD-MMM-YYYY">
        </label>

        <label>Payment channel *
          <select name="channel" id="channelSelect" required>
            <option value="">Select payment channel</option>
            <option value="M-Pesa">M-Pesa</option>
            <option value="Airtel Money">Airtel Money</option>
            <option value="Mixx by Yas">Mixx by Yas</option>
            <option value="Bank Transfer">Bank Transfer</option>
          </select>
        </label>

        <label>Method
          <input type="text" name="method" maxlength="150" placeholder="e.g. Mobile money">
        </label>

        <label>External reference *
          <input type="text" name="reference" maxlength="150" required>
        </label>

        <label>Date
          <input type="date" name="date" placeholder="DD-MMM-YYYY" value="<?= htmlspecialchars(date('Y-m-d')) ?>">
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Amount (TZS) *
          <input type="number" name="amount" min="1" max="999999999999" step="0.01" required>
        </label>

        <label>Fee (TZS)
          <input type="number" name="fee" min="0" max="999999999" step="0.01" value="0">
        </label>

        <label>Variance (TZS)
          <input type="number" name="variance" min="-999999999" max="999999999" step="0.01" value="0">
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
          <small class="muted">JPEG, PNG, WebP or PDF up to 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $reconciliationId : 'list.php' ?>">Cancel</a>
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
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#formMessage');
  const channelMap = {
    mpesa: 'M-Pesa',
    airtel_money: 'Airtel Money',
    mixx_by_yas: 'Mixx by Yas',
    bank_transfer: 'Bank Transfer'
  };
  let step = 0;
  let allPayments = [];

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

  function filterPaymentsByAgency(agencyId, selectedPayId) {
    const filtered = agencyId
      ? allPayments.filter(function (p) { return String(p.agency_id) === String(agencyId); })
      : allPayments;
    KV.fillSelect('#paymentSelect', filtered, {
      placeholder: 'Select payment',
      value: function (p) { return p.id; },
      label: function (p) { return p.name || ('PAY-' + p.id + ' · ' + (p.reference || '')); },
      selected: selectedPayId || ''
    });
  }

  function populateForm(r) {
    form.elements.name.value = r.name || '';
    form.elements.statement.value = r.statement_reference || r.statement || '';
    setDateVal(form.elements.settlementDate, r.settlementDate || r.settlement_date || '');
    $(form.elements.channel).val(r.channel || r.payment_channel || '').trigger('change.select2');
    form.elements.method.value = r.method || r.payment_method || '';
    form.elements.reference.value = r.reference || r.external_reference || '';
    setDateVal(form.elements.date, r.date || '');
    form.elements.amount.value = r.amount != null ? r.amount : '';
    form.elements.fee.value = r.fee != null ? r.fee : 0;
    form.elements.variance.value = r.variance != null ? r.variance : 0;
    form.elements.notes.value = r.notes || '';

    const agencyId = r.agency_id || '';
    if (agencyId) $('#agencySelect').val(String(agencyId)).trigger('change.select2');
    filterPaymentsByAgency(agencyId, r.payment_id || '');
  }

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders
  }).done(function (res) {
    const d = res?.data || {};
    const agencies = d.agencies || [];
    allPayments = d.payments || [];
    const defaultAgency = agencies.length === 1 ? agencies[0].id : '';

    KV.fillSelect('#agencySelect', agencies, {
      placeholder: 'Select agency',
      value: function (a) { return a.id; },
      label: function (a) { return a.name; },
      selected: defaultAgency
    });
    if (agencies.length === 1) {
      $('#agencyField').prop('hidden', true);
    }
    filterPaymentsByAgency(defaultAgency, '');
  }).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/workspace/reconciliation/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load reconciliation record.'));
      });
    }
  });

  $('#agencySelect').on('change', function () {
    filterPaymentsByAgency(this.value, '');
  });

  $('#paymentSelect').on('change', function () {
    if (isEdit || !this.value) return;
    const pay = allPayments.find(function (p) { return String(p.id) === String(form.elements.paymentRef.value); });
    if (!pay) return;
    if (pay.amount != null && !form.elements.amount.value) form.elements.amount.value = pay.amount;
    if (pay.reference && !form.elements.reference.value) form.elements.reference.value = pay.reference;
    const mappedCh = channelMap[String(pay.channel || '').toLowerCase()] || pay.channel || '';
    if (mappedCh && !form.elements.channel.value) {
      $(form.elements.channel).val(mappedCh).trigger('change.select2');
    }
  });

  function validateStep(currentStep) {
    clearError();
    const errors = [];
    if (currentStep === 0) {
      if (!form.elements.agency_id.value) errors.push({ field: form.elements.agency_id, msg: 'Agency is required.' });
      if (!form.elements.name.value.trim()) errors.push({ field: form.elements.name, msg: 'Name is required.' });
      if (!form.elements.paymentRef.value) errors.push({ field: form.elements.paymentRef, msg: 'Payment is required.' });
      if (!form.elements.statement.value.trim()) errors.push({ field: form.elements.statement, msg: 'Statement reference is required.' });
      if (!form.elements.channel.value) errors.push({ field: form.elements.channel, msg: 'Payment channel is required.' });
      if (!form.elements.reference.value.trim()) errors.push({ field: form.elements.reference, msg: 'External reference is required.' });
    }
    if (currentStep === 1) {
      const amt = Number(form.elements.amount.value);
      if (!amt || amt <= 0) errors.push({ field: form.elements.amount, msg: 'Amount (TZS) must be greater than 0.' });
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
      ['Payment', form.elements.paymentRef.selectedOptions[0]?.text || '—'],
      ['Statement reference', form.elements.statement.value.trim() || '—'],
      ['Payment channel', form.elements.channel.value || '—'],
      ['External reference', form.elements.reference.value.trim() || '—'],
      ['Amount (TZS)', form.elements.amount.value ? ('TZS ' + Number(form.elements.amount.value).toLocaleString()) : '—'],
      ['Variance (TZS)', 'TZS ' + Number(form.elements.variance.value || 0).toLocaleString()]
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
    fd.append('agency_id', form.elements.agency_id.value);
    fd.append('paymentRef', form.elements.paymentRef.value);
    fd.append('name', form.elements.name.value.trim());
    fd.append('statement', form.elements.statement.value.trim());
    if (form.elements.settlementDate.value) fd.append('settlementDate', form.elements.settlementDate.value);
    fd.append('channel', form.elements.channel.value);
    if (form.elements.method.value.trim()) fd.append('method', form.elements.method.value.trim());
    fd.append('reference', form.elements.reference.value.trim());
    if (form.elements.date.value) fd.append('date', form.elements.date.value);
    fd.append('amount', form.elements.amount.value);
    fd.append('fee', form.elements.fee.value || '0');
    fd.append('variance', form.elements.variance.value || '0');
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

    $.ajax({
      url: apiBase + '/workspace/reconciliation' + (isEdit ? '/' + editId : ''),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      KV.notify(res?.message || (isEdit ? 'Reconciliation updated.' : 'Reconciliation record created.'), 'success');
      const nextUrl = isEdit ? ('view.php?id=' + editId) : 'list.php';
      setTimeout(function () { location.href = nextUrl; }, 800);
    }).fail(function (xhr) {
      showError(KV.errorMessage(xhr, 'Could not save reconciliation record.'));
    }).always(function () { $btn.prop('disabled', false); });
  });

  setStep(0);
});
</script>
</body>
</html>
