<?php
$base          = '../../';
$paymentId     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$presetLeaseId = isset($_GET['lease_id']) ? (int) $_GET['lease_id'] : 0;
$presetInstallmentId = isset($_GET['installment_id']) ? (int) $_GET['installment_id'] : 0;
$returnPaymentId = isset($_GET['payment_id']) ? (int) $_GET['payment_id'] : 0;
$presetAmount  = isset($_GET['amount']) ? (float) $_GET['amount'] : 0;
$isEdit        = $paymentId > 0;
$title         = ($isEdit ? 'Edit record' : 'New record') . ' · Payments and receipts';
$activePage    = 'payments';
$crumb         = 'Finance';
$isEditor      = true;
$actionsHtml = '';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="payments" data-id="<?= (int) $paymentId ?>" data-preset-lease="<?= (int) $presetLeaseId ?>" data-preset-installment="<?= (int) $presetInstallmentId ?>" data-return-payment="<?= (int) $returnPaymentId ?>" data-preset-amount="<?= htmlspecialchars($presetAmount > 0 ? (string) $presetAmount : '') ?>" data-step="0" novalidate enctype="multipart/form-data">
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

        <label id="driverField" hidden>Driver *
          <select name="driver_id" id="driverSelect">
            <option value="">Select driver</option>
          </select>
        </label>

        <label id="nameField">Name *
          <input type="text" name="name" maxlength="150" required>
        </label>

        <label id="leaseField">Lease agreement
          <select name="leaseRef" id="leaseSelect" <?= !$isEdit ? 'required' : '' ?> <?= $isEdit ? 'disabled' : '' ?>>
            <option value="">Select lease agreement</option>
          </select>
        </label>

        <label id="saleField">Sales invoice
          <select name="saleRef" id="saleSelect" <?= !$isEdit ? 'required' : '' ?> <?= $isEdit ? 'disabled' : '' ?>>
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

      <div class="row">
        <button type="button" id="wizardPrev" data-back-url="<?= $isEdit ? 'view.php?id=' . (int) $paymentId : 'list.php' ?>">Cancel</button>
        <button type="button" class="primary" id="driverPay" hidden>Pay</button>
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
  const presetInstallmentId = Number(form.dataset.presetInstallment || 0);
  const presetDriverId = Number(new URLSearchParams(location.search).get('driver_id') || 0);
  let paymentId = Number(form.dataset.returnPayment || 0);
  const presetAmount = Number(form.dataset.presetAmount || 0);
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#formMessage');
  const user = KV.getUser() || {};
  const isDriver = (user.roleSlug || '') === 'driver';
  const roleSlugs = [user.roleSlug || ''];
  (Array.isArray(user.memberships) ? user.memberships : []).forEach(function (membership) {
    (Array.isArray(membership.roles) ? membership.roles : []).forEach(function (role) {
      roleSlugs.push(role.slug || '');
    });
  });
  const isStaffCollectingForDriver = !isDriver && roleSlugs.some(function (slug) {
    return ['agent-admin-owner', 'agent-manager', 'collection-agent'].includes(slug);
  });
  let step = 0;
  let allLeases = [];
  let allInvoices = [];
  let installmentDetails = null;
  let gatewayStatus = '';
  let gatewayName = 'Pesapal';
  let paymentStatus = '';
  let paymentConfirmed = false;
  let localPaymentSimulation = false;
  let allDrivers = [];
  let selectedDriverInstallments = [];
  let selectedDriverLease = null;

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

  function loadLeaseInstallments(leaseId, page, rows) {
    return $.ajax({
      url: apiBase + '/workspace/installments',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: { lease_id: leaseId, per_page: 100, page: page }
    }).then(function (res) {
      rows.push.apply(rows, res?.data || []);
      const lastPage = Number(res?.meta?.last_page || 1);
      return page < lastPage ? loadLeaseInstallments(leaseId, page + 1, rows) : rows;
    });
  }

  function selectedPaymentAllocation() {
    let remainingCents = Math.round(Number(form.elements.amount.value || 0) * 100);
    const allocations = [];
    selectedDriverInstallments.forEach(function (installment) {
      if (remainingCents <= 0) return;
      const balanceCents = Math.max(0, Math.round((Number(installment.amount || 0) - Number(installment.paid_amount || 0)) * 100));
      const appliedCents = Math.min(remainingCents, balanceCents);
      if (appliedCents <= 0) return;
      allocations.push({ number: installment.installment_number, appliedCents: appliedCents, cleared: appliedCents === balanceCents });
      remainingCents -= appliedCents;
    });
    return allocations;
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

  function syncPaymentReferenceRequirements() {
    const requireReference = !isDriver && !isStaffCollectingForDriver && !isEdit;
    const hasLease = !!form.elements.leaseRef.value;
    const hasSale = !!form.elements.saleRef.value;

    form.elements.leaseRef.required = requireReference && !hasSale;
    form.elements.saleRef.required = requireReference && !hasLease;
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
    $('#amountInput').prop('readOnly', false).attr({ min: '0.01', step: '0.01' });
    $('#agencyField, #nameField, #leaseField, #saleField, #methodField, #dateField, #currencyField, #refReqMark, #payerField, #settledDateField, #notesField').prop('hidden', true);
    $('#refReqMark').prop('hidden', true);
    $('#attachmentField').appendTo($('.wizard-page[data-page="1"] .fields')).prop('hidden', false);
    $('.wizard-header span').eq(1).html('<b>2</b>Receipt');
    $('.wizard-header span').eq(2).html('<b>3</b>Review');
    $('.wizard-page[data-page="1"] h2').text('Receipt (optional)');
    $('.wizard-page[data-page="2"] h2').text('Payment review');
    $('#guidanceText').text('Confirm the selected installment and pay securely through Pesapal.');
    $('#driverPay').prop('hidden', false);
    $('#wizardNext').prop('hidden', true);
    form.elements.reference.required = false;

    $.ajax({
      url: apiBase + '/driver/installments',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const installments = res?.data || [];
      installmentDetails = installments.find(function (item) { return Number(item.id) === presetInstallmentId; }) || null;
      if (!presetInstallmentId) {
        const firstDue = installments.find(function (item) { return item.can_pay; });
        if (firstDue) {
          const nextUrl = new URL(location.href);
          nextUrl.searchParams.set('installment_id', firstDue.id);
          nextUrl.searchParams.set('amount', firstDue.amount);
          location.replace(nextUrl.toString());
          return;
        }
        showError('There is no due installment to pay.');
        $('#driverPay').prop('disabled', true);
        return;
      }

      if (!installmentDetails || installmentDetails.status === 'paid' || !installmentDetails.can_pay) {
        showError('This installment is not available for payment. Return to the installment list and select the first due installment.');
        $('#driverPay').prop('disabled', true);
        return;
      }

      const todayIso = new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Dar_es_Salaam' }).format(new Date());
      const dueBalanceFromApi = Number(res?.due_balance);
      const dueTotal = res?.due_balance != null && Number.isFinite(dueBalanceFromApi)
        ? dueBalanceFromApi
        : installments.reduce(function (sum, item) {
        const dueDate = String(item.due_date || '').slice(0, 10);
        if (item.status === 'paid' || dueDate > todayIso) return sum;
        return sum + Number(item.amount_remaining != null ? item.amount_remaining : item.amount || 0);
      }, 0);
      $('#amountInput').attr('max', dueTotal.toFixed(2));
      form.elements.amount.value = dueTotal.toFixed(2);
      $('#guidanceText').text('Enter any amount up to TZS ' + dueTotal.toLocaleString() + '. We apply it to the oldest due instalment first. Instalment #'+installmentDetails.installment_number+' is next.');

      if (paymentId) {
          loadOnlinePaymentStatus();
      }
    }).fail(function (xhr) {
      showError(KV.errorMessage(xhr, 'Could not load your installment details.'));
      $('#driverPay').prop('disabled', true);
    });
  } else {
    if (!isStaffCollectingForDriver) {
      $('#channelSelect option[value="pesapal"]').prop('hidden', true);
    }
    if (isStaffCollectingForDriver) {
      $('#channelSelect option').not('[value="pesapal"]').remove();
      $('#channelSelect').val('pesapal').trigger('change.select2');
      $('#agencyField, #nameField, #leaseField, #saleField, #methodField, #dateField, #payerField, #settledDateField').prop('hidden', true);
      $('#driverField').prop('hidden', false);
      $('#driverSelect').prop('required', true);
      $('#refReqMark').prop('hidden', true);
      form.elements.reference.required = false;
      $('.wizard-page[data-page="0"] h2').text('Driver and payment details');
      $('.wizard-page[data-page="1"] h2').text('Receipt (optional)');
      $('.wizard-page[data-page="2"] h2').text('Payment review');
      $('.wizard-header span').eq(1).html('<b>2</b>Receipt');
      $('.wizard-header span').eq(2).html('<b>3</b>Review');
      $('#attachmentField').appendTo($('.wizard-page[data-page="1"] .fields'));
      $('#guidanceText').text('Select the driver, then enter the amount collected. The payment is applied to the oldest overdue installment first.');
      $('#driverPay').prop('hidden', false);
      $('#wizardNext').prop('hidden', true);
    }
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
      allDrivers = d.drivers || [];

      if (isStaffCollectingForDriver) {
        KV.fillSelect('#driverSelect', allDrivers, {
          placeholder: 'Select driver',
          value: function (driver) { return driver.id; },
          label: function (driver) { return (driver.name || 'Driver') + (driver.driver_number ? ' · ' + driver.driver_number : ''); }
        });
        if (presetDriverId) {
          $('#driverSelect').val(String(presetDriverId)).trigger('change');
        }
      }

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
      syncPaymentReferenceRequirements();
    });
    $('#saleSelect').on('change', function () {
      if (this.value && form.elements.leaseRef.value) {
        $(form.elements.leaseRef).val('').trigger('change.select2');
      }
      syncPaymentReferenceRequirements();
    });
    $('#driverSelect').on('change', function () {
      const driverId = Number(this.value || 0);
      selectedDriverLease = allLeases.find(function (lease) {
        return Number(lease.driver_id) === driverId && lease.status === 'active';
      }) || null;
      selectedDriverInstallments = [];
      installmentDetails = null;
      $('#amountInput').val('').removeAttr('max');
      if (!driverId) return;
      if (!selectedDriverLease) {
        showError('This driver does not have an active lease.');
        return;
      }
      loadLeaseInstallments(selectedDriverLease.id, 1, []).done(function (installments) {
        const todayIso = new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Dar_es_Salaam' }).format(new Date());
        selectedDriverInstallments = installments.filter(function (item) {
          return item.status !== 'paid' && String(item.due_date || '').slice(0, 10) <= todayIso;
        }).sort(function (left, right) {
          const dateOrder = String(left.due_date || '').localeCompare(String(right.due_date || ''));
          return dateOrder || Number(left.installment_number || 0) - Number(right.installment_number || 0);
        });
        selectedDriverInstallments = selectedDriverInstallments.filter(function (item) {
          return Number(item.amount || 0) > Number(item.paid_amount || 0);
        });
        installmentDetails = selectedDriverInstallments[0] || null;
        const dueTotal = selectedDriverInstallments.reduce(function (sum, item) {
          return sum + Math.max(0, Number(item.amount || 0) - Number(item.paid_amount || 0));
        }, 0);
        $('#amountInput').attr('max', dueTotal.toFixed(2)).val(dueTotal > 0 ? dueTotal.toFixed(2) : '');
        if (!installmentDetails) {
          showError('This driver has no overdue or due-today balance.');
          return;
        }
        clearError();
        if (paymentId) {
          loadOnlinePaymentStatus();
        }
        $('#guidanceText').text('Enter up to TZS ' + dueTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '. The amount applies oldest overdue installments first, then today’s installment.');
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not load this driver’s due installments.'));
      });
    });
  }

  syncPaymentReferenceRequirements();

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      if (!isDriver) {
        if (isStaffCollectingForDriver && !form.elements.driver_id.value) errors.push({ field: form.elements.driver_id, msg: 'Select a driver.' });
        if (isStaffCollectingForDriver && !installmentDetails) errors.push({ field: form.elements.driver_id, msg: 'Select a driver with an overdue or due-today installment.' });
        if (!isEdit && !isStaffCollectingForDriver && !form.elements.agency_id.value) errors.push({ field: form.elements.agency_id, msg: 'Agency is required.' });
        if (!isStaffCollectingForDriver && !form.elements.name.value.trim()) errors.push({ field: form.elements.name, msg: 'Name is required.' });
        const hasLease = !!form.elements.leaseRef.value;
        const hasSale = !!form.elements.saleRef.value;
        if (!isStaffCollectingForDriver && !isEdit && ((!hasLease && !hasSale) || (hasLease && hasSale))) {
          errors.push({ field: form.elements.leaseRef, msg: 'Choose either a Lease agreement or a Sales invoice (not both).' });
        }
        if (!isStaffCollectingForDriver && !form.elements.date.value) errors.push({ field: form.elements.date, msg: 'Date is required.' });
      }
      const amt = Number(form.elements.amount.value);
      if (!amt || amt <= 0) errors.push({ field: form.elements.amount, msg: 'Amount (TZS) must be greater than 0.' });
      const maxAmount = Number(form.elements.amount.max || 0);
      if ((isDriver || isStaffCollectingForDriver) && maxAmount > 0 && amt > maxAmount) {
        errors.push({
          field: form.elements.amount,
          msg: 'Amount cannot be more than the overdue and due today balance of TZS ' + maxAmount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '.'
        });
      }
      if (!form.elements.payment_method.value) errors.push({ field: form.elements.payment_method, msg: 'Payment channel is required.' });
    }

    if (currentStep === 1) {
      if (!isDriver && !isStaffCollectingForDriver && !form.elements.reference.value.trim()) {
        errors.push({ field: form.elements.reference, msg: 'External reference is required.' });
      }
    }

    if ((currentStep === 2 && !isDriver && !isStaffCollectingForDriver) || (currentStep === 1 && (isDriver || isStaffCollectingForDriver))) {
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
    ] : isStaffCollectingForDriver ? [
      ['Driver', form.elements.driver_id.selectedOptions[0]?.text || '—'],
      ['Lease', selectedDriverLease ? selectedDriverLease.lease_number : '—'],
      ['Installments covered', selectedPaymentAllocation().map(function (item) {
        return '#' + item.number + ' · TZS ' + (item.appliedCents / 100).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + (item.cleared ? '' : ' (partial)');
      }).join(', ') || '—'],
      ['Amount (TZS)', form.elements.amount.value ? ('TZS ' + Number(form.elements.amount.value).toLocaleString()) : '—'],
      ['Payment channel', channelTxt],
      ['Reference', form.elements.reference.value.trim() || '—']
    ] : [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Lease / Invoice', (form.elements.leaseRef.value ? form.elements.leaseRef.selectedOptions[0]?.text : form.elements.saleRef.selectedOptions[0]?.text) || '—'],
      ['Amount (TZS)', form.elements.amount.value ? ('TZS ' + Number(form.elements.amount.value).toLocaleString()) : '—'],
      ['Payment channel', channelTxt],
      ['External reference', form.elements.reference.value.trim() || '—'],
      ['Date', form.elements.date.value ? KV.formatDate(form.elements.date.value) : '—']
    ];
    if (isDriver) {
      items.unshift(['Installment', installmentDetails ? ('#' + installmentDetails.installment_number + ' · ID ' + installmentDetails.id) : '-']);
      items.push(['Gateway', localPaymentSimulation ? ('Local test (' + gatewayName + ' simulated)') : gatewayName]);
      items.push(['Gateway status', gatewayStatus || '-']);
      items.push(['Payment status', paymentStatus || '-']);
      items.push(['Reference', form.elements.reference.value.trim() || '-']);
    }

    $('#wizardReview').html(items.map(function (p) {
      return '<div><small>' + esc(p[0]) + '</small><b>' + esc(p[1]) + '</b></div>';
    }).join(''));
  }

  function setPaymentReady(payment) {
    gatewayStatus = String(payment.gateway_status || '');
    gatewayName = String(payment.payment_method || form.elements.payment_method.value || 'pesapal') === 'clickpesa' ? 'ClickPesa' : 'Pesapal';
    paymentStatus = String(payment.payment_status || payment.status || '');
    localPaymentSimulation = payment.local_simulation === true;
    if (payment.reference) form.elements.reference.value = payment.reference;

    if (localPaymentSimulation || ['COMPLETED', 'SUCCESS'].includes(gatewayStatus.toUpperCase()) || ['paid', 'received'].includes(paymentStatus.toLowerCase())) {
      paymentConfirmed = true;
      paymentId = Number(payment.payment_id || payment.id || paymentId);
      if (payment.amount != null) {
        $('#amountInput').val(Number(payment.amount).toFixed(2));
      }
      $('#amountInput, #channelSelect, #driverSelect').prop('disabled', true);
      $('#guidanceText').text(localPaymentSimulation
        ? ('Local test mode simulated ' + gatewayName + '. Continue to add an optional receipt and submit the payment for agency review.')
        : (gatewayName + ' confirmed this installment. Continue to add an optional receipt and review the payment.'));
      setStep(0);
      return true;
    }

    $('#guidanceText').text(gatewayName + ' status: ' + (gatewayStatus || 'Awaiting confirmation') + '. You can retry checkout when ready.');
    return false;
  }

  function loadOnlinePaymentStatus() {
    $.ajax({
      url: apiBase + (isStaffCollectingForDriver ? '/agency/payments/online/' : '/driver/payments/online/') + paymentId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const payment = res?.data || {};
      if (Number(payment.installment_id) !== presetInstallmentId) {
        showError('The payment does not match the selected installment.');
        return;
      }
      setPaymentReady(payment);
      const returnedFromGateway = ['pesapal', 'clickpesa'].some(function (provider) {
        return new URLSearchParams(location.search).get(provider) === 'returned';
      });
      if (returnedFromGateway) {
        KV.notify(gatewayName + ' returned you to this installment. Check the payment status before saving.', paymentConfirmed ? 'success' : 'info');
      }
    }).fail(function (xhr) {
      showError(KV.errorMessage(xhr, 'Could not verify the online payment status.'));
    });
  }

  $('#driverPay').on('click', function () {
    if (!validateStep(0) || !installmentDetails) return;
    const $btn = $(this).prop('disabled', true);
    const endpoint = isStaffCollectingForDriver
      ? '/agency/drivers/' + encodeURIComponent(form.elements.driver_id.value) + '/payments/online'
      : '/driver/payments/online';
    $.ajax({
      url: apiBase + endpoint,
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({
        amount: Number(form.elements.amount.value),
        installment_id: installmentDetails.id,
        payment_method: form.elements.payment_method.value,
        ...(isStaffCollectingForDriver && selectedDriverLease ? { lease_id: selectedDriverLease.id } : {})
      })
    }).done(function (res) {
      const data = res?.data || {};
      paymentId = Number(data.payment_id || paymentId);
      if (data.checkout_completed) {
        setPaymentReady(data);
        return;
      }
      if (data.redirect_url) {
        location.href = data.redirect_url;
        return;
      }
      showError(gatewayName + ' did not return a checkout link. Please try again.');
    }).fail(function (xhr) {
      showError(KV.errorMessage(xhr, 'Could not start the online payment.'));
    }).always(function () {
      $btn.prop('disabled', false);
    });
  });

  function setStep(nextStep) {
    step = nextStep;
    form.dataset.step = String(step);
    $('.wizard-page').attr('hidden', true).eq(step).removeAttr('hidden');
    $('.wizard-header span').removeClass('selected').removeAttr('aria-current')
      .eq(step).addClass('selected').attr('aria-current', 'step');
    $('#wizardPrev').prop('hidden', false);
    const requiresOnlinePayment = isDriver || isStaffCollectingForDriver;
    $('#wizardNext').prop('hidden', step === 2 || (requiresOnlinePayment && step === 0 && !paymentConfirmed));
    $('#driverPay').prop('hidden', !requiresOnlinePayment || step !== 0 || paymentConfirmed);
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

    if (isStaffCollectingForDriver || isDriver) {
      if (!paymentConfirmed || !paymentId) {
        showError('Complete the Pesapal payment before saving this record.');
        $btn.prop('disabled', false);
        return;
      }
      const fd = new FormData();
      if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
      if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);
      $.ajax({
        url: apiBase + (isStaffCollectingForDriver ? '/agency/payments/online/' : '/driver/payments/online/') + paymentId + '/complete',
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        KV.notify(res?.message || 'Payment record saved.', 'success');
        setTimeout(function () { location.href = 'list.php'; }, 800);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not save the online payment record.'));
        $btn.prop('disabled', false);
      });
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
