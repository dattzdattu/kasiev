<?php
$base          = '../../';
$invoiceId     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$presetOrderId = isset($_GET['sales_order_id']) ? (int) $_GET['sales_order_id'] : 0;
$isEdit        = $invoiceId > 0;
$title         = ($isEdit ? 'Edit record' : 'New record') . ' · Invoices';
$activePage    = 'invoices';
$crumb         = 'Commercial';
$isEditor      = true;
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
  <form id="editor" data-k="invoices" data-id="<?= (int) $invoiceId ?>" data-preset-order="<?= (int) $presetOrderId ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Select a Sales order to auto-fill vehicle lines and totals, then set the Invoice number, due date, and payment method.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Terms and conditions</span>
      <span><b>3</b>Evidence and review</span>
    </div>

    <!-- Step 1: Core details -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Sales order *
          <select name="sales_order_id" id="salesOrderSelect" required>
            <option value="">Select sales order</option>
          </select>
        </label>

        <label>Invoice number *
          <input type="text" name="invoice_number" maxlength="80" required placeholder="Enter invoice number">
        </label>

        <label>Name *
          <input type="text" name="name" maxlength="150" required>
        </label>

        <label>Quotation
          <input type="text" name="quote_code" id="quoteCodeField" readonly>
        </label>

        <label>Agent application
          <input type="text" name="agency_name" id="agencyNameField" readonly>
        </label>

        <label>Method *
          <select name="method" id="methodSelect" required>
            <option value="">Select payment method</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="M-Pesa">M-Pesa</option>
            <option value="Airtel Money">Airtel Money</option>
            <option value="Mixx by Yas">Mixx by Yas</option>
            <option value="Cash">Cash</option>
          </select>
        </label>

        <label>Date *
          <input type="date" name="invoice_date" required placeholder="DD-MMM-YYYY">
        </label>

        <label>Due date *
          <input type="date" name="due_date" required placeholder="DD-MMM-YYYY">
        </label>
      </div>

      <div class="quote-lines-head">
        <h3>Vehicle lines</h3>
        <button type="button" class="light-action" id="addVehicleLineBtn">＋ Add vehicle</button>
      </div>

<style>
  .lines-scroll { overflow-x: auto; }
  .lines-scroll .quote-lines-table { min-width: 1320px; }
  .lines-scroll .quote-lines-table th,
  .lines-scroll .quote-lines-table td { white-space: nowrap; }
  .lines-scroll .quote-lines-table input { min-width: 0; width: 100%; }
</style>
      <div class="tablebox aligned-table lines-scroll">
        <table class="quote-lines-table" id="invoiceLinesTable">
          <thead>
            <tr>
              <th style="width:180px;min-width:180px;">Vehicle name *</th>
              <th style="width:140px;min-width:140px;">Model *</th>
              <th style="width:135px;min-width:135px;">Category</th>
              <th style="width:185px;min-width:185px;">Chassis / VIN</th>
              <th style="width:115px;min-width:115px;">Plate No</th>
              <th style="width:100px;min-width:100px;">Color</th>
              <th style="width:175px;min-width:175px;">Battery serial</th>
              <th style="width:140px;min-width:140px;">Unit price (TZS) *</th>
              <th class="number-cell" style="width:130px;min-width:130px;">Amount (TZS)</th>
              <th style="width:48px;min-width:48px;"></th>
            </tr>
          </thead>
          <tbody id="invoiceLinesBody"></tbody>
        </table>
      </div>

      <div class="quote-totals-wrap">
        <div class="fields">
          <label>Discount (TZS)
            <input type="number" name="discount_amount" id="discountAmount" min="0" value="0">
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
            <input type="checkbox" name="terms[]" value="<?= htmlspecialchars($termKey) ?>" <?= !$isEdit && $termKey === 'delivery_14_days' ? 'checked' : '' ?>>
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
        <button type="button" id="wizardPrev" data-back-url="<?= $isEdit ? 'view.php?id=' . (int) $invoiceId : 'list.php' ?>">Cancel</button>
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
  const presetOrderId = Number(form.dataset.presetOrder || 0);
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#formMessage');
  let step = 0;
  let ordersMap = {};
  let vehicleCatalog = [];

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

  function recalcTotals() {
    let subtotal = 0;
    $('#invoiceLinesBody .quote-line-row').each(function () {
      const price = Math.max(0, Number($(this).find('.line-price').val()) || 0);
      const lineTotal = price;
      subtotal += lineTotal;
      $(this).find('.line-amount').text(fmtTzs(lineTotal));
    });
    const discount = Math.max(0, Number($('#discountAmount').val()) || 0);
    const taxable = Math.max(0, subtotal - discount);
    const taxRate = Math.min(100, Math.max(0, Number($('#taxRate').val()) || 0));
    const taxAmount = taxable * (taxRate / 100);
    $('#sumSubtotal').text(fmtTzs(subtotal));
    $('#sumDiscount').text(fmtTzs(discount));
    $('#sumTaxable').text(fmtTzs(taxable));
    $('#sumTaxLabel').text('Tax (' + taxRate + '%)');
    $('#sumTax').text(fmtTzs(taxAmount));
    $('#sumTotal').text(fmtTzs(taxable + taxAmount));
  }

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
        + ' data-category="' + esc(v.category || '') + '"'
        + ' data-vin="' + esc(v.vin || '') + '"'
        + ' data-plate="' + esc(v.registration_number || '') + '"'
        + ' data-color="' + esc(v.color || '') + '"'
        + ' data-battery="' + esc(v.battery_serial || '') + '"'
        + ' data-price="' + esc(v.amount != null ? v.amount : 0) + '"'
        + sel + '>' + esc(label) + '</option>';
    });
    if (selectedName && !seen.has(selectedName)) {
      html += '<option value="' + esc(selectedName) + '" selected>' + esc(selectedName) + '</option>';
    }
    return html;
  }

  function findCatalogVehicle(it) {
    const cleanName = String(it.name || '').split(' · ')[0].trim();
    return vehicleCatalog.find(function (v) {
      return (cleanName && v.name === cleanName) || (it.model && v.model === it.model);
    }) || {};
  }

  function addLineRow(preset) {
    const p = preset || {};
    const cleanName = String(p.name || '').split(' · ')[0].trim();
    const rowHtml = '<tr class="quote-line-row">'
      + '<td><select class="line-vehicle" required>' + buildVehicleOptions(cleanName) + '</select></td>'
      + '<td><input type="text" class="line-model" maxlength="120" required value="' + esc(p.model || '') + '" placeholder="Model"></td>'
      + '<td><input type="text" class="line-category" maxlength="120" readonly value="' + esc(p.category || '') + '" placeholder="Category"></td>'
      + '<td><input type="text" class="line-vin" maxlength="80" readonly value="' + esc(p.vin || '') + '" placeholder="Chassis / VIN"></td>'
      + '<td><input type="text" class="line-plate" maxlength="40" readonly value="' + esc(p.registration_number || '') + '" placeholder="Plate No"></td>'
      + '<td><input type="text" class="line-color" maxlength="50" readonly value="' + esc(p.color || '') + '" placeholder="Color"></td>'
      + '<td><input type="text" class="line-battery" maxlength="150" readonly value="' + esc(p.battery_serial || '') + '" placeholder="Battery serial"></td>'
      + '<td><input type="number" class="line-price" min="1" max="999999999999" required value="' + esc(p.unit_price != null ? p.unit_price : '') + '"></td>'
      + '<td class="number-cell line-amount">TZS 0</td>'
      + '<td><button type="button" class="light-action remove-line-btn" title="Remove">×</button></td>'
      + '</tr>';
    const $row = $(rowHtml);
    $('#invoiceLinesBody').append($row);
    if (window.KV && KV.initSelect2) KV.initSelect2($row);
    recalcTotals();
  }

  function applySalesOrder(o) {
    if (!o) return;
    $('#quoteCodeField').val(o.quotation ? o.quotation.quote_number : '');
    $('#agencyNameField').val(o.agency ? o.agency.name : '');
    $('#discountAmount').val(o.discount_amount != null ? o.discount_amount : 0);
    $('#taxRate').val(o.tax_rate != null ? o.tax_rate : 0);
    const terms = o.terms || [];
    $('input[name="terms[]"]').each(function () {
      this.checked = terms.includes(this.value);
    });
    $('#invoiceLinesBody').empty();
    const items = o.items || [];
    if (items.length) {
      items.forEach(function (it) {
        const fallback = findCatalogVehicle(it);
        addLineRow({
          name: String(it.name || it.model || '').split(' · ')[0].trim(),
          model: it.model || '',
          category: it.category || fallback.category || '',
          vin: it.vin || fallback.vin || '',
          registration_number: it.registration_number || fallback.registration_number || '',
          color: it.color || fallback.color || '',
          battery_serial: it.battery_serial || fallback.battery_serial || '',
          quantity: it.quantity || 1,
          unit_price: it.unit_price || 0
        });
      });
    } else {
      addLineRow();
    }
    recalcTotals();
  }

  $('#salesOrderSelect').on('change', function () {
    const o = ordersMap[this.value];
    if (o) applySalesOrder(o);
  });

  $('#addVehicleLineBtn').on('click', function () { addLineRow(); });

  $(document).on('change', '.line-vehicle', function () {
    const $opt = $(this).find('option:selected');
    const $row = $(this).closest('.quote-line-row');
    $row.find('.line-model').val($opt.attr('data-model') || '');
    $row.find('.line-category').val($opt.attr('data-category') || '');
    $row.find('.line-vin').val($opt.attr('data-vin') || '');
    $row.find('.line-plate').val($opt.attr('data-plate') || '');
    $row.find('.line-color').val($opt.attr('data-color') || '');
    $row.find('.line-battery').val($opt.attr('data-battery') || '');
    const price = $opt.attr('data-price');
    if (price !== undefined && price !== '') {
      $row.find('.line-price').val(price);
    }
    clearFieldInvalid($row.find('.line-model')[0]);
    clearFieldInvalid($row.find('.line-price')[0]);
    recalcTotals();
  });

  $(document).on('input', '.line-qty, .line-price, #discountAmount, #taxRate', recalcTotals);

  $(document).on('click', '.remove-line-btn', function () {
    if ($('#invoiceLinesBody .quote-line-row').length <= 1) {
      showError('At least one vehicle line is required.');
      return;
    }
    $(this).closest('.quote-line-row').remove();
    recalcTotals();
  });

  function loadSalesOrders() {
    return $.ajax({
      url: apiBase + '/admin/vehicle-sales-orders',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: { per_page: 100 }
    }).done(function (res) {
      const list = (res && res.data) || [];
      ordersMap = {};
      list.forEach(function (o) { ordersMap[String(o.id)] = o; });
      KV.fillSelect('#salesOrderSelect', list, {
        placeholder: 'Select sales order',
        value: function (o) { return o.id; },
        label: function (o) { return o.order_number + ' · ' + o.name; },
        selected: presetOrderId ? String(presetOrderId) : ''
      });
    });
  }

  function loadVehicles() {
    return $.ajax({
      url: apiBase + '/admin/vehicles',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: { per_page: 100 }
    }).done(function (res) {
      vehicleCatalog = (res && res.data) || [];
    });
  }

  function populateForm(inv) {
    if (!['draft', 'issued', 'overdue'].includes(inv.status)) {
      showError('Only unpaid invoices can be edited.');
      $('#wizardNext, #wizardSave').prop('disabled', true);
    }
    form.elements.invoice_number.value = inv.invoice_number || '';
    form.elements.name.value = inv.name || '';
    $('#quoteCodeField').val(inv.sales_order?.quotation?.quote_number || '');
    $('#agencyNameField').val(inv.agency ? inv.agency.name : '');
    $('#methodSelect').val(inv.method || '').trigger('change.select2');
    setDateVal(form.elements.invoice_date, inv.invoice_date || '');
    setDateVal(form.elements.due_date, inv.due_date || '');
    $('#discountAmount').val(inv.discount_amount != null ? inv.discount_amount : 0);
    $('#taxRate').val(inv.tax_rate != null ? inv.tax_rate : 0);
    form.elements.notes.value = inv.notes || '';

    if (inv.sales_order && inv.sales_order.id) {
      const $so = $('#salesOrderSelect');
      if (!$so.find('option[value="' + inv.sales_order.id + '"]').length) {
        $so.append('<option value="' + esc(inv.sales_order.id) + '">' + esc(inv.sales_order.order_number) + '</option>');
      }
      $so.val(String(inv.sales_order.id)).trigger('change.select2');
    }

    const terms = inv.terms || [];
    $('input[name="terms[]"]').each(function () {
      this.checked = terms.includes(this.value);
    });

    $('#invoiceLinesBody').empty();
    const items = inv.items || [];
    if (items.length) {
      items.forEach(function (it) {
        const fallback = findCatalogVehicle(it);
        addLineRow({
          name: it.name || it.model,
          model: it.model || '',
          category: it.category || fallback.category || '',
          vin: it.vin || fallback.vin || '',
          registration_number: it.registration_number || fallback.registration_number || '',
          color: it.color || fallback.color || '',
          battery_serial: it.battery_serial || fallback.battery_serial || '',
          quantity: it.quantity || 1,
          unit_price: it.unit_price || 0
        });
      });
    } else {
      addLineRow();
    }
    recalcTotals();
  }

  $.when(loadSalesOrders(), loadVehicles()).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/admin/invoices/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load invoice.'));
      });
    } else if (presetOrderId && ordersMap[String(presetOrderId)]) {
      applySalesOrder(ordersMap[String(presetOrderId)]);
    } else {
      addLineRow();
    }
  });

  function collectItems() {
    const items = [];
    $('#invoiceLinesBody .quote-line-row').each(function () {
      items.push({
        name: $(this).find('.line-vehicle').val() || '',
        model: $(this).find('.line-model').val().trim(),
        category: $(this).find('.line-category').val().trim(),
        vin: $(this).find('.line-vin').val().trim(),
        registration_number: $(this).find('.line-plate').val().trim(),
        color: $(this).find('.line-color').val().trim(),
        battery_serial: $(this).find('.line-battery').val().trim(),
        quantity: 1,
        unit_price: Number($(this).find('.line-price').val()) || 0
      });
    });
    return items;
  }

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      const orderId = form.elements.sales_order_id.value;
      const invNo = form.elements.invoice_number.value.trim();
      const name = form.elements.name.value.trim();
      const method = form.elements.method.value;
      const invDate = form.elements.invoice_date.value;
      const dueDate = form.elements.due_date.value;

      if (!orderId) errors.push({ field: form.elements.sales_order_id, msg: 'Sales order is required.' });
      if (!invNo) errors.push({ field: form.elements.invoice_number, msg: 'Invoice number is required.' });
      if (!name) errors.push({ field: form.elements.name, msg: 'Name is required.' });
      if (!method) errors.push({ field: form.elements.method, msg: 'Payment method is required.' });
      if (!invDate) errors.push({ field: form.elements.invoice_date, msg: 'Invoice date is required.' });
      if (!dueDate) errors.push({ field: form.elements.due_date, msg: 'Due date is required.' });
      if (invDate && dueDate && dueDate < invDate) {
        errors.push({ field: form.elements.due_date, msg: 'Due date must be on or after Invoice date.' });
      }

      $('#invoiceLinesBody .quote-line-row').each(function (i) {
        const $veh = $(this).find('.line-vehicle');
        const $mod = $(this).find('.line-model');
        const $vin = $(this).find('.line-vin');
        const $prc = $(this).find('.line-price');
        if (!$veh.val()) errors.push({ field: $veh[0], msg: 'Select a vehicle on line ' + (i + 1) + '.' });
        if (!$mod.val().trim()) errors.push({ field: $mod[0], msg: 'Vehicle model is required on line ' + (i + 1) + '.' });
        if (!$vin.val().trim()) errors.push({ field: $vin[0], msg: 'Chassis / VIN is required on line ' + (i + 1) + '.' });
        if ((Number($prc.val()) || 0) <= 0) errors.push({ field: $prc[0], msg: 'Unit price must be positive on line ' + (i + 1) + '.' });
      });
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
    const orderText = form.elements.sales_order_id.value
      ? (form.elements.sales_order_id.selectedOptions[0]?.text || '—')
      : '—';
    const items = collectItems();
    const reviewItems = [
      ['Invoice number', form.elements.invoice_number.value.trim() || '—'],
      ['Sales order', orderText],
      ['Payment method', form.elements.method.value || '—'],
      ['Vehicle lines', String(items.length)],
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
    fd.append('sales_order_id', form.elements.sales_order_id.value);
    fd.append('invoice_number', form.elements.invoice_number.value.trim());
    fd.append('name', form.elements.name.value.trim());
    fd.append('method', form.elements.method.value);
    fd.append('invoice_date', form.elements.invoice_date.value);
    fd.append('due_date', form.elements.due_date.value);
    fd.append('discount_amount', $('#discountAmount').val() || '0');
    fd.append('tax_rate', $('#taxRate').val() || '0');
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    selectedTerms.forEach(function (t, i) { fd.append('terms[' + i + ']', t); });
    items.forEach(function (it, i) {
      fd.append('items[' + i + '][name]', it.name);
      fd.append('items[' + i + '][model]', it.model);
      if (it.category) fd.append('items[' + i + '][category]', it.category);
      if (it.vin) fd.append('items[' + i + '][vin]', it.vin);
      if (it.registration_number) fd.append('items[' + i + '][registration_number]', it.registration_number);
      if (it.color) fd.append('items[' + i + '][color]', it.color);
      if (it.battery_serial) fd.append('items[' + i + '][battery_serial]', it.battery_serial);
      fd.append('items[' + i + '][quantity]', String(it.quantity));
      fd.append('items[' + i + '][unit_price]', String(it.unit_price));
    });
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

    $.ajax({
      url: apiBase + '/admin/invoices' + (isEdit ? '/' + editId : ''),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: authHeaders
    })
      .done(function (res) {
        KV.notify(res?.message || (isEdit ? 'Invoice updated.' : 'Invoice created.'), 'success');
        const newId = (res && res.data && res.data.id) || editId;
        setTimeout(function () { location.href = newId ? 'view.php?id=' + newId : 'list.php'; }, 900);
      })
      .fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not save invoice.'));
      })
      .always(function () { $btn.prop('disabled', false); });
  });

  recalcTotals();
  setStep(0);
});
</script>
</body>
</html>
