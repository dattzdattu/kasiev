<?php
$base        = '../../';
$quotationId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $quotationId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Quotations';
$activePage  = 'quotes';
$crumb       = 'Commercial';
$isEditor    = true;
$actionsHtml = '';

$termsOptions = [
    'delivery_14_days'  => 'Vehicle delivery within 14 days of cleared payment',
    'warranty_12_month' => '12-month manufacturer warranty on battery and drivetrain',
    'reg_insurance'     => 'Registration and third-party insurance included in price',
    'pdi_signoff'       => 'Pre-delivery inspection sign-off required before handover',
    'deposit_50'        => '50% advance deposit required to reserve stock',
];

include '../../includes/workspace-start.php';
?>
<style>
  .quote-lines-head { display:flex; align-items:center; justify-content:space-between; gap:10px; margin:20px 0 10px; }
  .quote-lines-head h3 { margin:0; font-size:1rem; }
  .quote-lines-table td, .quote-lines-table th { vertical-align:middle; }
  .quote-lines-table td:first-child { width:34% !important; min-width:220px; }
  .quote-lines-table td:nth-child(2) { width:150px; }
  .quote-lines-table input, .quote-lines-table select { min-height:38px; margin:0; font-size:.9rem; width:100%; }
  .quote-totals-wrap { display:grid; grid-template-columns:1fr minmax(260px, 340px); gap:20px; margin-top:16px; align-items:start; }
  .quote-summary-box { background:#f7f9fc; border:1px solid #dce5ee; border-radius:10px; padding:14px 16px; display:grid; gap:8px; }
  .quote-summary-row { display:flex; justify-content:space-between; gap:12px; font-size:.92rem; color:#41566d; }
  .quote-summary-row.total { border-top:1px solid #dce5ee; padding-top:8px; margin-top:4px; font-size:1.05rem; font-weight:700; color:#172942; }
  .terms-checklist { display:grid; gap:10px; }
  .terms-item { display:flex !important; align-items:flex-start; gap:10px; padding:12px 14px; border:1px solid #dce5ee; border-radius:10px; background:#f9fbfd; font-weight:400 !important; cursor:pointer; }
  .terms-item input[type="checkbox"] { width:18px !important; min-width:18px; min-height:18px !important; height:18px; margin-top:2px; accent-color:#244e77; }
  @media (max-width: 760px) { .quote-totals-wrap { grid-template-columns:1fr; } }
</style>

<section class="panel">
  <form id="editor" data-k="quotes" data-id="<?= (int) $quotationId ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Select an approved Agent, add one or more vehicles with quantity and unit price, and choose applicable terms.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Terms and conditions</span>
      <span><b>3</b>Evidence and review</span>
    </div>

    <!-- Step 1: Core details + Multiple Vehicle Lines + Totals -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="150" required>
        </label>

        <label>Quote number *
          <input type="text" name="quote_number" maxlength="80" required placeholder="Enter quotation number">
        </label>

        <label>Agent application *
          <select name="agency_id" id="agencySelect" required>
            <option value="">Select agent application</option>
          </select>
        </label>

        <label>Contract reference *
          <input type="text" name="contract_reference" maxlength="120" required>
        </label>

        <label>Date / Start date *
          <input type="date" name="contract_start_date" required placeholder="DD-MMM-YYYY" value="<?= $isEdit ? '' : date('Y-m-d') ?>">
        </label>

        <label>Due / End date
          <input type="date" name="contract_end_date" placeholder="DD-MMM-YYYY">
        </label>

        <label>Validity (days)
          <input type="number" name="validity" min="1" max="365" placeholder="Enter days">
        </label>

        <label>Valid until
          <input type="date" name="valid_until" placeholder="DD-MMM-YYYY">
        </label>
      </div>

      <div class="quote-lines-head">
        <h3>Vehicle lines</h3>
        <button type="button" class="light-action" id="addVehicleLineBtn">＋ Add vehicle</button>
      </div>

      <div class="tablebox aligned-table">
        <table class="quote-lines-table" id="quoteLinesTable">
          <thead>
            <tr>
              <th>Vehicle name *</th>
              <th style="width:150px;">Model *</th>
              <th style="width:165px;">Unit price (TZS) *</th>
              <th class="number-cell" style="width:150px;">Amount (TZS)</th>
              <th style="width:54px;"></th>
            </tr>
          </thead>
          <tbody id="quoteLinesBody"></tbody>
        </table>
      </div>

      <div class="quote-totals-wrap">
        <div class="fields">
          <label>Discount type
            <select id="discountType">
              <option value="amount">Direct price (TZS)</option>
              <option value="percent">Percentage (%)</option>
            </select>
          </label>
          <label><span id="discountLabel">Discount (TZS)</span>
            <input type="number" name="discount_amount" id="discountAmount" min="0" max="999999999" step="0.01" value="0">
          </label>
          <label>Tax (%)
            <input type="number" name="tax_rate" id="taxRate" min="0" max="100" step="0.1" value="0">
          </label>
        </div>

        <div class="quote-summary-box">
          <div class="quote-summary-row"><span>Subtotal</span><strong id="sumSubtotal">TZS 0</strong></div>
          <div class="quote-summary-row"><span>Discount</span><span id="sumDiscount">TZS 0</span></div>
          <div class="quote-summary-row"><span>Taxable amount</span><span id="sumTaxable">TZS 0</span></div>
          <div class="quote-summary-row"><span id="sumTaxLabel">Tax (0%)</span><span id="sumTax">TZS 0</span></div>
          <div class="quote-summary-row total"><span>Total amount (TZS)</span><strong id="sumTotal">TZS 0</strong></div>
        </div>
      </div>
    </section>

    <!-- Step 2: Terms and conditions -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and conditions</h2>
      <div class="terms-checklist">
        <?php foreach ($termsOptions as $termKey => $termLabel): ?>
          <label class="terms-item">
            <input type="checkbox" name="terms[]" value="<?= htmlspecialchars($termKey) ?>" <?= !$isEdit && in_array($termKey, ['delivery_14_days', 'warranty_12_month'], true) ? 'checked' : '' ?>>
            <span><?= htmlspecialchars($termLabel) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="5000"></textarea>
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
        <button type="button" id="wizardPrev" data-back-url="<?= $isEdit ? 'view.php?id=' . (int) $quotationId : 'list.php' ?>">Cancel</button>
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
  const roleSlug = ((KV.getUser() || {}).roleSlug || '');
  if (roleSlug.startsWith('agent-') || roleSlug === 'collection-agent') {
    location.replace('list.php');
    return;
  }

  const form = document.getElementById('editor');
  const editId = Number(form.dataset.id || 0);
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#formMessage');
  const validUntilField = form.querySelector('[name="valid_until"]');
  let step = 0;
  let vehicleCatalog = [];

  function todayInTanzania() {
    const dateParts = new Intl.DateTimeFormat('en-CA', {
      timeZone: 'Africa/Dar_es_Salaam',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit'
    }).formatToParts(new Date()).reduce(function (parts, part) {
      parts[part.type] = part.value;
      return parts;
    }, {});

    return dateParts.year + '-' + dateParts.month + '-' + dateParts.day;
  }

  if (validUntilField) {
    validUntilField.min = todayInTanzania();
    if (validUntilField._flatpickr) {
      validUntilField._flatpickr.set('minDate', validUntilField.min);
    }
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

  function fmtTzs(val) {
    return 'TZS ' + new Intl.NumberFormat('en-TZ').format(Math.round(Number(val) || 0));
  }

  function getDiscountTzs(subtotal) {
    const raw = Math.max(0, Number($('#discountAmount').val()) || 0);
    if ($('#discountType').val() === 'percent') {
      return Math.round(subtotal * (Math.min(100, raw) / 100));
    }
    return raw;
  }

  function recalcTotals() {
    let subtotal = 0;
    $('#quoteLinesBody .quote-line-row').each(function () {
      const price = Math.max(0, Number($(this).find('.line-price').val()) || 0);
      const lineTotal = price;
      subtotal += lineTotal;
      $(this).find('.line-amount').text(fmtTzs(lineTotal));
    });

    const discount = getDiscountTzs(subtotal);
    const taxable = Math.max(0, subtotal - discount);
    const taxRate = Math.min(100, Math.max(0, Number($('#taxRate').val()) || 0));
    const taxAmount = taxable * (taxRate / 100);
    const grandTotal = taxable + taxAmount;

    $('#sumSubtotal').text(fmtTzs(subtotal));
    $('#sumDiscount').text(fmtTzs(discount));
    $('#sumTaxable').text(fmtTzs(taxable));
    $('#sumTaxLabel').text('Tax (' + taxRate + '%)');
    $('#sumTax').text(fmtTzs(taxAmount));
    $('#sumTotal').text(fmtTzs(grandTotal));
  }

  $('#discountType').on('change', function () {
    const isPct = this.value === 'percent';
    $('#discountLabel').text(isPct ? 'Discount (%)' : 'Discount (TZS)');
    $('#discountAmount').attr('max', isPct ? '100' : '999999999');
    if (isPct && Number($('#discountAmount').val()) > 100) {
      $('#discountAmount').val('100');
    }
    recalcTotals();
  });

  $('#discountAmount').on('input', function () {
    if ($('#discountType').val() === 'percent' && Number(this.value) > 100) {
      this.value = '100';
      showError('Discount percentage cannot exceed 100%.', this);
    }
    recalcTotals();
  });

  function buildVehicleOptions(selectedName) {
    const seen = new Set();
    let html = '<option value="">Select vehicle</option>';
    vehicleCatalog.forEach(function (v) {
      const label = v.name + (v.registration_number ? ' · ' + v.registration_number : '');
      const val = v.name || label;
      seen.add(val);
      const sel = (selectedName === val || selectedName === label) ? ' selected' : '';
      html += '<option value="' + esc(val) + '"'
        + ' data-model="' + esc(v.model || '') + '"'
        + ' data-manufacturer="' + esc(v.manufacturer || '') + '"'
        + ' data-price="' + esc(v.amount != null ? v.amount : 0) + '"'
        + sel + '>' + esc(label) + '</option>';
    });
    if (selectedName && !seen.has(selectedName)) {
      html += '<option value="' + esc(selectedName) + '" selected>' + esc(selectedName) + '</option>';
    }
    return html;
  }

  function addLineRow(preset) {
    const p = preset || {};
    const rowHtml = '<tr class="quote-line-row" data-manufacturer="' + esc(p.manufacturer || '') + '">'
      + '<td><select class="line-vehicle" required>' + buildVehicleOptions(p.name || '') + '</select></td>'
      + '<td><input type="text" class="line-model" maxlength="120" required value="' + esc(p.model || '') + '" placeholder="Auto-filled model"></td>'
      + '<td><input type="number" class="line-price" min="1" max="999999999999" required value="' + esc(p.unit_price != null ? p.unit_price : '') + '"></td>'
      + '<td class="number-cell line-amount">TZS 0</td>'
      + '<td><button type="button" class="light-action remove-line-btn" title="Remove">×</button></td>'
      + '</tr>';
    const $row = $(rowHtml);
    $('#quoteLinesBody').append($row);
    if (window.KV && KV.initSelect2) KV.initSelect2($row);
    recalcTotals();
  }

  $('#addVehicleLineBtn').on('click', function () {
    clearError();
    if (vehicleCatalog.length > 0 && $('#quoteLinesBody .quote-line-row').length >= vehicleCatalog.length) {
      showError('All available vehicles are already added.');
      return;
    }
    addLineRow();
  });

  $(document).on('change', '.line-vehicle', function () {
    const selVal = $(this).val() || '';
    const $row = $(this).closest('.quote-line-row');
    if (selVal) {
      let isDup = false;
      const currentEl = this;
      $('#quoteLinesBody .line-vehicle').each(function () {
        if (this !== currentEl && $(this).val() === selVal) {
          isDup = true;
          return false;
        }
      });
      if (isDup) {
        $(this).val('').trigger('change.select2');
        $row.find('.line-model').val('');
        $row.find('.line-price').val('');
        $row.attr('data-manufacturer', '');
        recalcTotals();
        showError('This vehicle is already selected.', this);
        return;
      }
    }

    const $opt = $(this).find('option:selected');
    const model = $opt.attr('data-model') || '';
    const mfr = $opt.attr('data-manufacturer') || '';
    const price = $opt.attr('data-price');
    $row.find('.line-model').val(model);
    $row.attr('data-manufacturer', mfr);
    if (price !== undefined && price !== '') {
      $row.find('.line-price').val(price);
    }
    clearFieldInvalid($row.find('.line-model')[0]);
    clearFieldInvalid($row.find('.line-price')[0]);
    recalcTotals();
  });

  $(document).on('input', '.line-qty, .line-price, #discountAmount, #taxRate', recalcTotals);

  $(document).on('click', '.remove-line-btn', function () {
    if ($('#quoteLinesBody .quote-line-row').length <= 1) {
      showError('At least one vehicle line is required.');
      return;
    }
    $(this).closest('.quote-line-row').remove();
    recalcTotals();
  });

  function loadAgencies() {
    return $.ajax({
      url: apiBase + '/agencies',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: { status: 'active', per_page: 100 }
    }).done(function (res) {
      const list = (res && res.data) || [];
      KV.fillSelect('#agencySelect', list, {
        placeholder: 'Select agent application',
        value: function (a) { return a.id; },
        label: function (a) { return a.name + ' (AGT-' + String(a.id).padStart(3, '0') + ')'; }
      });
    });
  }

  function loadVehicles() {
    return $.ajax({
      url: apiBase + '/admin/vehicles',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: { status: 'ready', per_page: 100 }
    }).done(function (res) {
      vehicleCatalog = (res && res.data) || [];
    });
  }

  function populateForm(q) {
    if (q.status !== 'draft') {
      showError('Only draft quotations can be edited.');
      $('#wizardNext, #wizardSave').prop('disabled', true);
    }
    form.elements.name.value = q.name || '';
    form.elements.quote_number.value = q.quote_number || '';
    form.elements.contract_reference.value = q.contract?.reference || '';
    setDateVal(form.elements.contract_start_date, q.contract?.start_date || '');
    setDateVal(form.elements.contract_end_date, q.contract?.end_date || '');
    setDateVal(form.elements.valid_until, q.valid_until || '');
    form.elements.validity.value = q.validity != null ? q.validity : '';
    $('#discountAmount').val(q.discount_amount != null ? q.discount_amount : 0);
    $('#taxRate').val(q.tax_rate != null ? q.tax_rate : 0);
    form.elements.notes.value = q.notes || '';

    if (q.agency && q.agency.id) {
      const $ag = $(form.elements.agency_id);
      if (!$ag.find('option[value="' + q.agency.id + '"]').length) {
        $ag.append('<option value="' + esc(q.agency.id) + '">' + esc(q.agency.name) + '</option>');
      }
      $ag.val(String(q.agency.id)).trigger('change.select2');
    }

    const terms = q.terms || [];
    $('input[name="terms[]"]').each(function () {
      this.checked = terms.includes(this.value);
    });

    $('#quoteLinesBody').empty();
    const items = q.items || [];
    if (items.length) {
      items.forEach(function (item) {
        addLineRow({
          name: item.name || item.model,
          manufacturer: item.manufacturer || '',
          model: item.model || '',
          quantity: item.quantity || 1,
          unit_price: item.unit_price || 0
        });
      });
    } else {
      addLineRow();
    }
    recalcTotals();
  }

  $.when(loadAgencies(), loadVehicles()).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/admin/vehicle-quotations/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load quotation.'));
      });
    } else {
      addLineRow();
    }
  });

  function collectItems() {
    const items = [];
    $('#quoteLinesBody .quote-line-row').each(function () {
      const mfr = $(this).attr('data-manufacturer') || '';
      const item = {
        name: $(this).find('.line-vehicle').val() || '',
        model: $(this).find('.line-model').val().trim(),
        quantity: 1,
        unit_price: Number($(this).find('.line-price').val()) || 0
      };
      if (mfr) item.manufacturer = mfr;
      items.push(item);
    });
    return items;
  }

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      const name = form.elements.name.value.trim();
      const quoteNo = form.elements.quote_number.value.trim();
      const agencyId = form.elements.agency_id.value;
      const contractRef = form.elements.contract_reference.value.trim();
      const startDate = form.elements.contract_start_date.value;
      const endDate = form.elements.contract_end_date.value;
      const validUntil = validUntilField ? validUntilField.value : '';

      if (!name) errors.push({ field: form.elements.name, msg: 'Name is required.' });
      if (!quoteNo) errors.push({ field: form.elements.quote_number, msg: 'Quote number is required.' });
      if (!agencyId) errors.push({ field: form.elements.agency_id, msg: 'Agent application is required.' });
      if (!contractRef) errors.push({ field: form.elements.contract_reference, msg: 'Contract reference is required.' });
      if (!startDate) errors.push({ field: form.elements.contract_start_date, msg: 'Start date is required.' });
      if (endDate && startDate && endDate < startDate) {
        errors.push({ field: form.elements.contract_end_date, msg: 'Due / End date must be on or after Start date.' });
      }
      if (validUntil && validUntil < todayInTanzania()) {
        errors.push({ field: validUntilField, msg: 'Valid until must be today or a future date.' });
      }

      const seenVehicles = new Set();
      $('#quoteLinesBody .quote-line-row').each(function (i) {
        const $veh = $(this).find('.line-vehicle');
        const $mod = $(this).find('.line-model');
        const $prc = $(this).find('.line-price');
        const prc = Number($prc.val()) || 0;
        const vehVal = $veh.val() || '';

        if (!vehVal) errors.push({ field: $veh[0], msg: 'Select a vehicle on line ' + (i + 1) + '.' });
        else if (seenVehicles.has(vehVal)) errors.push({ field: $veh[0], msg: 'This vehicle is already selected on another line.' });
        else seenVehicles.add(vehVal);
        if (!$mod.val().trim()) errors.push({ field: $mod[0], msg: 'Vehicle model is required on line ' + (i + 1) + '.' });
        if (prc <= 0) errors.push({ field: $prc[0], msg: 'Unit price must be positive on line ' + (i + 1) + '.' });
      });
      if ($('#discountType').val() === 'percent' && Number($('#discountAmount').val()) > 100) {
        errors.push({ field: form.elements.discount_amount, msg: 'Discount percentage cannot exceed 100%.' });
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
    const agentText = form.elements.agency_id.value
      ? (form.elements.agency_id.selectedOptions[0]?.text || '—')
      : '—';
    const checkedTerms = $('input[name="terms[]"]:checked').length;
    const items = collectItems();
    const reviewItems = [
      ['Quote number', form.elements.quote_number.value.trim() || '—'],
      ['Agent application', agentText],
      ['Contract reference', form.elements.contract_reference.value.trim() || '—'],
      ['Vehicle lines', String(items.length)],
      ['Selected terms', checkedTerms + ' selected'],
      ['Total amount', $('#sumTotal').text()]
    ];
    $('#wizardReview').html(reviewItems.map(function (pair) {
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
  $('#wizardPrev').on('click', function () { if (step === 0) { window.location.href = this.dataset.backUrl; return; } clearError(); setStep(step - 1); });
  $(form).on('input change', 'input, select, textarea', function () {
    clearFieldInvalid(this);
    if (!$(form).find('.is-invalid').length) $msg.attr('class', '').text('');
  });

  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0) || !validateStep(1) || !validateStep(2)) return;

    const $btn = $('#wizardSave').prop('disabled', true);
    const selectedTerms = $('input[name="terms[]"]:checked').map(function () { return this.value; }).get();
    const items = collectItems();

    const fd = new FormData();
    if (isEdit) fd.append('_method', 'PATCH');
    fd.append('name', form.elements.name.value.trim());
    fd.append('agency_id', form.elements.agency_id.value);
    fd.append('quote_number', form.elements.quote_number.value.trim());
    fd.append('contract_reference', form.elements.contract_reference.value.trim());
    fd.append('currency', 'TZS');
    fd.append('contract_start_date', form.elements.contract_start_date.value);
    if (form.elements.contract_end_date.value) fd.append('contract_end_date', form.elements.contract_end_date.value);
    if (form.elements.valid_until.value) fd.append('valid_until', form.elements.valid_until.value);
    if (form.elements.validity.value !== '') fd.append('validity', form.elements.validity.value);
    const subtotal = items.reduce(function (s, it) { return s + (it.quantity * it.unit_price); }, 0);
    fd.append('discount_amount', String(getDiscountTzs(subtotal)));
    fd.append('tax_rate', $('#taxRate').val() || '0');
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    selectedTerms.forEach(function (t, i) { fd.append('terms[' + i + ']', t); });
    items.forEach(function (it, i) {
      fd.append('items[' + i + '][name]', it.name);
      if (it.manufacturer) fd.append('items[' + i + '][manufacturer]', it.manufacturer);
      fd.append('items[' + i + '][model]', it.model);
      fd.append('items[' + i + '][quantity]', String(it.quantity));
      fd.append('items[' + i + '][unit_price]', String(it.unit_price));
    });
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

    $.ajax({
      url: apiBase + '/admin/vehicle-quotations' + (isEdit ? '/' + editId : ''),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: authHeaders
    })
      .done(function (res) {
        KV.notify(res?.message || (isEdit ? 'Quotation updated.' : 'Quotation created.'), 'success');
        const newId = (res && res.data && res.data.id) || editId;
        setTimeout(function () { location.href = newId ? 'view.php?id=' + newId : 'list.php'; }, 900);
      })
      .fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not save quotation.'));
      })
      .always(function () { $btn.prop('disabled', false); });
  });

  recalcTotals();
  setStep(0);
});
</script>
</body>
</html>
