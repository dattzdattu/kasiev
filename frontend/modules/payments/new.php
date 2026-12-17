<?php
$base          = '../../';
$paymentId     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$presetLeaseId = isset($_GET['lease_id']) ? (int) $_GET['lease_id'] : 0;
$presetAmount  = isset($_GET['amount']) ? (float) $_GET['amount'] : 0;
$isEdit        = $paymentId > 0;
$title         = ($isEdit ? 'Edit record' : 'New record') . ' · Payments and receipts';
$activePage    = 'payments';
$crumb         = 'Finance';
$isEditor      = true;
$actionsHtml   = '<a class="light-action" href="list.php">← Back</a>';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="payments" data-id="<?= (int) $paymentId ?>" data-preset-lease="<?= (int) $presetLeaseId ?>" data-preset-amount="<?= htmlspecialchars($presetAmount > 0 ? (string) $presetAmount : '') ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span id="guidanceText">Check the payment amount and reference against the linked lease or invoice before confirming.</span>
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

        <label id="nameField">Name *
          <input type="text" name="name" maxlength="150" required>
        </label>

        <label id="leaseField">Lease agreement
          <select name="leaseRef" id="leaseSelect" <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select lease agreement</option>
          </select>
        </label>

        <label id="saleField">Sales invoice
          <select name="saleRef" id="saleSelect" <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select sales invoice</option>
          </select>
        </label>

        <label>Amount (TZS) *
          <input type="number" name="amount" id="amountInput" min="1" max="9999999999" step="0.01" required>
        </label>

        <label>Payment channel *
          <select name="payment_method" id="channelSelect" required>
            <option value="mpesa" selected>M-Pesa</option>
            <option value="airtel_money">Airtel Money</option>
            <option value="mixx_by_yas">Mixx by Yas</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="cash">Cash</option>
            <option value="pesapal">Pesapal (online)</option>
          </select>
        </label>

        <label id="methodField">Method
          <input type="text" name="method" maxlength="60" placeholder="e.g. Mobile money">
        </label>

        <label id="dateField">Date *
          <input type="date" name="date" required placeholder="DD-MMM-YYYY" value="<?= htmlspecialchars(date('Y-m-d')) ?>">
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label id="currencyField">Currency
          <select name="currency">
            <option value="TZS" selected>TZS</option>
          </select>
        </label>

        <label>External reference <span id="refReqMark">*</span>
          <input type="text" name="reference" maxlength="120" required>
        </label>

        <label id="payerField">Payer
          <input type="text" name="payer" maxlength="150">
        </label>

        <label id="settledDateField">Paid date
          <input type="date" name="settledDate" placeholder="DD-MMM-YYYY">
        </label>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span" id="notesField">Notes / Reason
          <textarea name="notes" rows="3" maxlength="2000"></textarea>
        </label>

        <label class="span" id="attachmentField">Attachment
          <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf">
          <small class="muted">JPEG, PNG, WebP or PDF up to 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $paymentId : 'list.php' ?>">Cancel</a>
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
  const presetAmount = Number(form.dataset.presetAmount || 0);
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#formMessage');
  const user = KV.getUser() || {};
  const isDriver = (user.roleSlug || '') === 'driver';
  let step = 0;
  let allLeases = [];
  let allInvoices = [];

  if (isDriver && isEdit) {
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

  function filterRelatedByAgency(agencyId, selectedLease, selectedSale) {
    const leases = agencyId
      ? allLeases.filter(function (l) { return String(l.agency_id) === String(agencyId); })
      : allLeases;
    const invoices = agencyId
      ? allInvoices.filter(function (inv) { return String(inv.agency_id) === String(agencyId); })
      : allInvoices;

    KV.fillSelect('#leaseSelect', leases, {
      placeholder: 'Select lease agreement',
      value: function (l) { return l.id; },
      label: function (l) { return l.lease_number + (l.driver_name ? ' · ' + l.driver_name : ''); },
      selected: selectedLease || ''
    });

    KV.fillSelect('#saleSelect', invoices, {
      placeholder: 'Select sales invoice',
      value: function (inv) { return inv.id; },
      label: function (inv) { return inv.invoice_number + (inv.total_amount ? (' · TZS ' + Number(inv.total_amount).toLocaleString()) : ''); },
      selected: selectedSale || ''
    });
  }

  function populateForm(d) {
    form.elements.name.value = d.name || '';
    form.elements.amount.value = d.amount != null ? d.amount : '';
    $(form.elements.payment_method).val(d.payment_method || 'mpesa').trigger('change.select2');
    form.elements.method.value = d.method || '';
    setDateVal(form.elements.date, d.payment_date || '');
    $(form.elements.currency).val(d.currency || 'TZS').trigger('change.select2');
    form.elements.reference.value = d.reference || '';
    form.elements.payer.value = d.payer || '';
    setDateVal(form.elements.settledDate, d.settled_date || '');
    form.elements.notes.value = d.notes || '';

    const leaseMatch = d.lease_number
      ? allLeases.find(function (l) { return l.lease_number === d.lease_number; })
      : null;
    const invMatch = d.invoice_number
      ? allInvoices.find(function (inv) { return inv.invoice_number === d.invoice_number; })
      : null;
    const agencyId = leaseMatch?.agency_id || invMatch?.agency_id || '';
    if (agencyId) $('#agencySelect').val(String(agencyId)).trigger('change.select2');
    filterRelatedByAgency(agencyId, leaseMatch?.id || '', invMatch?.id || '');
  }

  if (isDriver) {
    $('#channelSelect option').not('[value="pesapal"]').remove();
    $('#channelSelect').val('pesapal').trigger('change.select2');
    $('#guidanceText').text('Pay securely through Pesapal. Verified payments update your instalments automatically.');
    $('#agencyField, #nameField, #leaseField, #saleField, #methodField, #dateField, #currencyField, #payerField, #settledDateField, #notesField, #attachmentField').prop('hidden', true);
    $('#refReqMark').prop('hidden', true);
    form.elements.reference.required = false;

    $.ajax({
      url: apiBase + '/driver/dashboard',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const due = res?.data?.amount_due;
      if (due != null && Number(due) > 0) {
        form.elements.amount.value = Number(due);
      } else if (presetAmount > 0) {
        form.elements.amount.value = presetAmount;
      }
      if (!res?.data?.lease) {
        showError('You do not have an active lease agreement.');
      }
    });
  } else {
    $('#channelSelect option[value="pesapal"]').prop('hidden', true);
    if (!isEdit && presetAmount > 0) {
      form.elements.amount.value = presetAmount;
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
      allInvoices = d.invoices || [];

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
      filterRelatedByAgency(defaultAgency, presetLeaseId || '', '');
    }).always(function () {
      if (isEdit) {
        $.ajax({
          url: apiBase + '/workspace/payments/' + editId,
          method: 'GET',
          dataType: 'json',
          headers: authHeaders
        }).done(function (res) {
          if (res && res.data) populateForm(res.data);
        }).fail(function (xhr) {
          showError(KV.errorMessage(xhr, 'Failed to load payment record.'));
        });
      }
    });

    $('#agencySelect').on('change', function () {
      if (!isEdit) filterRelatedByAgency(this.value, '', '');
    });
    $('#leaseSelect').on('change', function () {
      if (this.value && form.elements.saleRef.value) {
        $(form.elements.saleRef).val('').trigger('change.select2');
      }
    });
    $('#saleSelect').on('change', function () {
      if (this.value && form.elements.leaseRef.value) {
        $(form.elements.leaseRef).val('').trigger('change.select2');
      }
    });
  }

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      if (!isDriver) {
        if (!isEdit && !form.elements.agency_id.value) errors.push({ field: form.elements.agency_id, msg: 'Agency is required.' });
        if (!form.elements.name.value.trim()) errors.push({ field: form.elements.name, msg: 'Name is required.' });
        const hasLease = !!form.elements.leaseRef.value;
        const hasSale = !!form.elements.saleRef.value;
        if (!isEdit && ((!hasLease && !hasSale) || (hasLease && hasSale))) {
          errors.push({ field: form.elements.leaseRef, msg: 'Choose either a Lease agreement or a Sales invoice (not both).' });
        }
        if (!form.elements.date.value) errors.push({ field: form.elements.date, msg: 'Date is required.' });
      }
      const amt = Number(form.elements.amount.value);
      if (!amt || amt <= 0) errors.push({ field: form.elements.amount, msg: 'Amount (TZS) must be greater than 0.' });
      if (!form.elements.payment_method.value) errors.push({ field: form.elements.payment_method, msg: 'Payment channel is required.' });
    }

    if (currentStep === 1) {
      if (!isDriver && !form.elements.reference.value.trim()) {
        errors.push({ field: form.elements.reference, msg: 'External reference is required.' });
      }
    }

    if (currentStep === 2 && !isDriver) {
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
    const channelTxt = form.elements.payment_method.selectedOptions[0]?.text || '—';
    const items = isDriver ? [
      ['Amount (TZS)', form.elements.amount.value ? ('TZS ' + Number(form.elements.amount.value).toLocaleString()) : '—'],
      ['Payment channel', channelTxt],
      ['External reference', form.elements.reference.value.trim() || '—']
    ] : [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Lease / Invoice', (form.elements.leaseRef.value ? form.elements.leaseRef.selectedOptions[0]?.text : form.elements.saleRef.selectedOptions[0]?.text) || '—'],
      ['Amount (TZS)', form.elements.amount.value ? ('TZS ' + Number(form.elements.amount.value).toLocaleString()) : '—'],
      ['Payment channel', channelTxt],
      ['External reference', form.elements.reference.value.trim() || '—'],
      ['Date', form.elements.date.value ? KV.formatDate(form.elements.date.value) : '—']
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

    if (isDriver) {
      const payload = {
        amount: Number(form.elements.amount.value),
        payment_method: form.elements.payment_method.value
      };
      if (form.elements.reference.value.trim()) payload.reference = form.elements.reference.value.trim();

      if (payload.payment_method === 'pesapal') {
        $.ajax({
          url: apiBase + '/driver/payments/pesapal',
          method: 'POST',
          contentType: 'application/json',
          dataType: 'json',
          headers: authHeaders,
          data: JSON.stringify({ amount: payload.amount })
        }).done(function (res) {
          if (res?.data?.completed) {
            KV.notify(res?.message || 'Pesapal payment is already confirmed.', res.data.status === 'paid' ? 'success' : 'info');
            setTimeout(function () { location.href = 'list.php'; }, 800);
            return;
          }
          if (res?.data?.redirect_url) {
            location.href = res.data.redirect_url;
            return;
          }
          showError('Pesapal did not return a checkout link. Please try again.');
          $btn.prop('disabled', false);
        }).fail(function (xhr) {
          showError(KV.errorMessage(xhr, 'Could not start Pesapal checkout.'));
          $btn.prop('disabled', false);
        });
        return;
      }

      $.ajax({
        url: apiBase + '/driver/payments',
        method: 'POST',
        contentType: 'application/json',
        dataType: 'json',
        headers: authHeaders,
        data: JSON.stringify(payload)
      }).done(function (res) {
        KV.notify(res?.message || 'Payment submitted.', 'success');
        setTimeout(function () { location.href = 'list.php'; }, 800);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not submit payment.'));
      }).always(function () { $btn.prop('disabled', false); });
      return;
    }

    const fd = new FormData();
    if (isEdit) fd.append('_method', 'PATCH');
    else {
      fd.append('agency_id', form.elements.agency_id.value);
      if (form.elements.leaseRef.value) fd.append('leaseRef', form.elements.leaseRef.value);
      if (form.elements.saleRef.value) fd.append('saleRef', form.elements.saleRef.value);
    }
    fd.append('name', form.elements.name.value.trim());
    fd.append('amount', form.elements.amount.value);
    fd.append('payment_method', form.elements.payment_method.value);
    if (form.elements.method.value.trim()) fd.append('method', form.elements.method.value.trim());
    fd.append('date', form.elements.date.value);
    fd.append('currency', form.elements.currency.value || 'TZS');
    fd.append('reference', form.elements.reference.value.trim());
    if (form.elements.payer.value.trim()) fd.append('payer', form.elements.payer.value.trim());
    if (form.elements.settledDate.value) fd.append('settledDate', form.elements.settledDate.value);
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

    $.ajax({
      url: apiBase + '/workspace/payments' + (isEdit ? '/' + editId : ''),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      KV.notify(res?.message || (isEdit ? 'Payment updated.' : 'Payment recorded.'), 'success');
      const nextUrl = isEdit ? ('view.php?id=' + editId) : 'list.php';
      setTimeout(function () { location.href = nextUrl; }, 800);
    }).fail(function (xhr) {
      showError(KV.errorMessage(xhr, 'Could not save payment.'));
    }).always(function () { $btn.prop('disabled', false); });
  });

  setStep(0);
});
</script>
</body>
</html>
