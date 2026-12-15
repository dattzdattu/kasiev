<?php
$base        = '../../';
$quotationId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $quotationId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Quotations';
$activePage  = 'quotes';
$crumb       = 'Commercial';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

/* Static agents & vehicle models (aligned with kasiev DB) */
$agencies = [
    ['id' => 2, 'name' => 'Example Agency (AGT-002)'],
    ['id' => 1, 'name' => 'Example Agency (Old) (AGT-001)'],
];

$vehicleCatalog = [
    ['name' => 'MM City E2 · T123ABC',   'model' => 'MM City E2',  'price' => 6200000],
    ['name' => 'MM Cargo E3 · T3233ABC', 'model' => 'MM Cargo E3', 'price' => 7500000],
    ['name' => 'Toyota Vitz · T123ABC',  'model' => 'Vitz',        'price' => 6200000],
    ['name' => 'Toyota Corolla · T3233ABC', 'model' => 'Corolla',  'price' => 6200000],
];

$termsOptions = [
    'delivery_14_days'  => 'Vehicle delivery within 14 days of cleared payment',
    'warranty_12_month' => '12-month manufacturer warranty on battery and drivetrain',
    'reg_insurance'     => 'Registration and third-party insurance included in price',
    'pdi_signoff'       => 'Pre-delivery inspection sign-off required before handover',
    'deposit_50'        => '50% advance deposit required to reserve stock',
];

$quotationRecord = $isEdit ? [
    'id'                  => $quotationId,
    'name'                => 'Fleet Supply Quote Q1',
    'quote_number'        => 'QTE-534534234',
    'agency_id'           => 2,
    'contract_reference'  => 'CONTRACT-543434',
    'currency'            => 'TZS',
    'contract_start_date' => '2026-12-11',
    'contract_end_date'   => '2027-12-10',
    'validity'            => 14,
    'valid_until'         => '2026-12-20',
    'discount_amount'     => 0,
    'tax_rate'            => 0,
    'notes'               => 'Vehicle supply contract',
    'items'               => [
        ['name' => 'MM City E2 · T123ABC',   'model' => 'MM City E2',  'quantity' => 1, 'unit_price' => 6200000],
        ['name' => 'MM Cargo E3 · T3233ABC', 'model' => 'MM Cargo E3', 'quantity' => 1, 'unit_price' => 7500000],
    ],
    'selectedTerms'       => ['delivery_14_days', 'warranty_12_month'],
] : [
    'id'                  => 0,
    'name'                => '',
    'quote_number'        => 'QTE-' . date('Y') . '-' . rand(100, 999),
    'agency_id'           => '',
    'contract_reference'  => '',
    'currency'            => 'TZS',
    'contract_start_date' => date('Y-m-d'),
    'contract_end_date'   => '',
    'validity'            => 14,
    'valid_until'         => date('Y-m-d', strtotime('+14 days')),
    'discount_amount'     => 0,
    'tax_rate'            => 0,
    'notes'               => '',
    'items'               => [
        ['name' => 'MM City E2 · T123ABC', 'model' => 'MM City E2', 'quantity' => 1, 'unit_price' => 6200000],
    ],
    'selectedTerms'       => ['delivery_14_days', 'warranty_12_month'],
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
  <form id="editor" data-k="quotes" data-id="<?= (int) $quotationRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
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
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($quotationRecord['name']) ?>">
        </label>

        <label>Quote number *
          <input type="text" name="quote_number" maxlength="80" required value="<?= htmlspecialchars($quotationRecord['quote_number']) ?>">
        </label>

        <label>Agent application *
          <select name="agency_id" required>
            <option value="">—</option>
            <?php foreach ($agencies as $ag): ?>
              <option value="<?= (int) $ag['id'] ?>" <?= (string) $quotationRecord['agency_id'] === (string) $ag['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($ag['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Contract reference *
          <input type="text" name="contract_reference" maxlength="120" required value="<?= htmlspecialchars($quotationRecord['contract_reference']) ?>">
        </label>

        <label>Date / Start date *
          <input type="date" name="contract_start_date" required value="<?= htmlspecialchars($quotationRecord['contract_start_date']) ?>">
        </label>

        <label>Due / End date
          <input type="date" name="contract_end_date" value="<?= htmlspecialchars($quotationRecord['contract_end_date']) ?>">
        </label>

        <label>Validity (days)
          <input type="number" name="validity" min="1" max="365" value="<?= (int) $quotationRecord['validity'] ?>">
        </label>

        <label>Valid until
          <input type="date" name="valid_until" value="<?= htmlspecialchars($quotationRecord['valid_until']) ?>">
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
              <th style="width:150px;">Model</th>
              <th style="width:95px;">Quantity *</th>
              <th style="width:165px;">Unit price (TZS) *</th>
              <th class="number-cell" style="width:150px;">Amount (TZS)</th>
              <th style="width:54px;"></th>
            </tr>
          </thead>
          <tbody id="quoteLinesBody">
            <?php foreach ($quotationRecord['items'] as $idx => $item):
              $lineTotal = (float) $item['quantity'] * (float) $item['unit_price'];
            ?>
              <tr class="quote-line-row">
                <td>
                  <select class="line-vehicle" required>
                    <option value="">Select vehicle</option>
                    <?php foreach ($vehicleCatalog as $cat): ?>
                      <option
                        value="<?= htmlspecialchars($cat['name']) ?>"
                        data-model="<?= htmlspecialchars($cat['model']) ?>"
                        data-price="<?= (float) $cat['price'] ?>"
                        <?= ($item['name'] ?? '') === $cat['name'] ? 'selected' : '' ?>
                      ><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <input type="text" class="line-model" maxlength="120" value="<?= htmlspecialchars($item['model']) ?>">
                </td>
                <td>
                  <input type="number" class="line-qty" min="1" max="1000" required value="<?= (int) $item['quantity'] ?>">
                </td>
                <td>
                  <input type="number" class="line-price" min="1" max="999999999999" required value="<?= (float) $item['unit_price'] ?>">
                </td>
                <td class="number-cell line-amount">TZS <?= number_format($lineTotal) ?></td>
                <td>
                  <button type="button" class="light-action remove-line-btn" title="Remove">×</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="quote-totals-wrap">
        <div class="fields">
          <label>Discount (TZS)
            <input type="number" name="discount_amount" id="discountAmount" min="0" max="999999999" value="<?= (float) $quotationRecord['discount_amount'] ?>">
          </label>
          <label>Tax (%)
            <input type="number" name="tax_rate" id="taxRate" min="0" max="100" step="0.1" value="<?= (float) $quotationRecord['tax_rate'] ?>">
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

    <!-- Step 2: Terms and conditions (Multi-select checkboxes only) -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and conditions</h2>
      <div class="terms-checklist">
        <?php foreach ($termsOptions as $termKey => $termLabel): ?>
          <label class="terms-item">
            <input type="checkbox" name="terms[]" value="<?= htmlspecialchars($termKey) ?>" <?= in_array($termKey, $quotationRecord['selectedTerms'], true) ? 'checked' : '' ?>>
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
          <textarea name="notes" rows="3" maxlength="5000"><?= htmlspecialchars($quotationRecord['notes']) ?></textarea>
        </label>

        <label class="span">Attachment
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $quotationRecord['id'] : 'list.php' ?>">Cancel</a>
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
  const isEdit = <?= $isEdit ? 'true' : 'false' ?>;
  const $msg = $('#formMessage');
  const catalog = <?= json_encode($vehicleCatalog) ?>;
  let step = 0;

  function fmtTzs(val) {
    return 'TZS ' + new Intl.NumberFormat('en-TZ').format(Math.round(Number(val) || 0));
  }

  function recalcTotals() {
    let subtotal = 0;
    $('#quoteLinesBody .quote-line-row').each(function () {
      const qty = Math.max(0, Number($(this).find('.line-qty').val()) || 0);
      const price = Math.max(0, Number($(this).find('.line-price').val()) || 0);
      const lineTotal = qty * price;
      subtotal += lineTotal;
      $(this).find('.line-amount').text(fmtTzs(lineTotal));
    });

    const discount = Math.max(0, Number($('#discountAmount').val()) || 0);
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

  function addLineRow() {
    const opts = catalog.map(function (c) {
      return '<option value="' + c.name + '" data-model="' + c.model + '" data-price="' + c.price + '">' + c.name + '</option>';
    }).join('');

    const rowHtml = '<tr class="quote-line-row">'
      + '<td><select class="line-vehicle" required><option value="">Select vehicle</option>' + opts + '</select></td>'
      + '<td><input type="text" class="line-model" maxlength="120"></td>'
      + '<td><input type="number" class="line-qty" min="1" max="1000" required value="1"></td>'
      + '<td><input type="number" class="line-price" min="1" max="999999999999" required value="0"></td>'
      + '<td class="number-cell line-amount">TZS 0</td>'
      + '<td><button type="button" class="light-action remove-line-btn" title="Remove">×</button></td>'
      + '</tr>';
    $('#quoteLinesBody').append(rowHtml);
    if (window.KV && KV.initSelect2) KV.initSelect2($('#quoteLinesBody'));
    recalcTotals();
  }

  $('#addVehicleLineBtn').on('click', addLineRow);

  $(document).on('change', '.line-vehicle', function () {
    const $opt = $(this).find('option:selected');
    const $row = $(this).closest('.quote-line-row');
    if ($opt.data('model')) $row.find('.line-model').val($opt.data('model'));
    if ($opt.data('price')) $row.find('.line-price').val($opt.data('price'));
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

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  function clearError() {
    $msg.attr('class', '').text('');
  }

  function collectItems() {
    const items = [];
    $('#quoteLinesBody .quote-line-row').each(function () {
      items.push({
        name: $(this).find('.line-vehicle').val(),
        model: $(this).find('.line-model').val().trim(),
        quantity: Number($(this).find('.line-qty').val()) || 0,
        unit_price: Number($(this).find('.line-price').val()) || 0
      });
    });
    return items;
  }

  function validateStep(currentStep) {
    clearError();
    if (currentStep === 0) {
      const name = form.elements.name.value.trim();
      const quoteNo = form.elements.quote_number.value.trim();
      const agencyId = form.elements.agency_id.value;
      const contractRef = form.elements.contract_reference.value.trim();
      const startDate = form.elements.contract_start_date.value;
      const endDate = form.elements.contract_end_date.value;

      if (!name) { showError('Name is required.', form.elements.name); return false; }
      if (!quoteNo) { showError('Quote number is required.', form.elements.quote_number); return false; }
      if (!agencyId) { showError('Agent application is required.', form.elements.agency_id); return false; }
      if (!contractRef) { showError('Contract reference is required.', form.elements.contract_reference); return false; }
      if (!startDate) { showError('Start date is required.', form.elements.contract_start_date); return false; }
      if (endDate && endDate < startDate) {
        showError('Due / End date must be on or after Start date.', form.elements.contract_end_date);
        return false;
      }

      const items = collectItems();
      if (!items.length) { showError('Add at least one vehicle line.'); return false; }
      for (let i = 0; i < items.length; i++) {
        if (!items[i].model) { showError('Select a vehicle model on line ' + (i + 1) + '.'); return false; }
        if (items[i].quantity < 1 || items[i].quantity > 1000) { showError('Quantity must be 1–1000 on line ' + (i + 1) + '.'); return false; }
        if (items[i].unit_price <= 0) { showError('Unit price must be positive on line ' + (i + 1) + '.'); return false; }
      }
    }

    if (currentStep === 2) {
      const file = form.elements.attachment.files[0];
      if (file) {
        const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
          showError('Attachment must be JPG, PNG, WebP, or PDF up to 2 MB.', form.elements.attachment);
          return false;
        }
      }
    }
    return true;
  }

  function renderReview() {
    const agentText = form.elements.agency_id.selectedOptions[0]?.text || '—';
    const checkedTerms = $('input[name="terms[]"]:checked').length;
    const items = collectItems();
    const reviewItems = [
      ['Quote number', form.elements.quote_number.value.trim() || '—'],
      ['Agent application', agentText],
      ['Contract reference', form.elements.contract_reference.value.trim() || '—'],
      ['Vehicle lines', String(items.length)],
      ['Selected terms', checkedTerms + ' selected'],
      ['Total amount', $('#sumTotal').text()],
    ];
    $('#wizardReview').html(reviewItems.map(function (pair) {
      return '<div><small>' + $('<div>').text(pair[0]).html() + '</small><b>' + $('<div>').text(pair[1]).html() + '</b></div>';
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

  $('#wizardNext').on('click', function () {
    if (validateStep(step)) setStep(step + 1);
  });

  $('#wizardPrev').on('click', function () {
    clearError();
    setStep(Math.max(0, step - 1));
  });

  $(form).on('input change', clearError);

  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0) || !validateStep(1) || !validateStep(2)) return;

    const selectedTerms = $('input[name="terms[]"]:checked').map(function () { return this.value; }).get();

    /* Payload aligned to POST /api/v1/admin/vehicle-quotations */
    const payload = {
      name: form.elements.name.value.trim(),
      agency_id: Number(form.elements.agency_id.value),
      quote_number: form.elements.quote_number.value.trim(),
      contract_reference: form.elements.contract_reference.value.trim(),
      currency: 'TZS',
      contract_start_date: form.elements.contract_start_date.value,
      contract_end_date: form.elements.contract_end_date.value || null,
      valid_until: form.elements.valid_until.value || null,
      discount_amount: Number($('#discountAmount').val()) || 0,
      tax_rate: Number($('#taxRate').val()) || 0,
      notes: form.elements.notes.value.trim() || null,
      terms: selectedTerms,
      items: collectItems()
    };

    const endpoint = isEdit ? '/api/v1/admin/vehicle-quotations/' + form.dataset.id : '/api/v1/admin/vehicle-quotations';
    console.log((isEdit ? 'PATCH ' : 'POST ') + endpoint + ' payload:', payload);

    $msg.attr('class', 'notice success').text('Validated & payload ready (static demo mode).');
    $('#toast').text('Quotation validated.');
  });

  recalcTotals();
  setStep(0);
});
</script>
</body>
</html>

