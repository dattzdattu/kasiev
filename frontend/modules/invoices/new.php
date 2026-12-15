<?php
$base             = '../../';
$invoiceId        = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$presetOrderId    = isset($_GET['sales_order_id']) ? (int) $_GET['sales_order_id'] : 0;
$isEdit           = $invoiceId > 0;
$title            = ($isEdit ? 'Edit record' : 'New record') . ' · Invoices';
$activePage       = 'invoices';
$crumb            = 'Commercial';
$isEditor         = true;
$actionsHtml      = '<a class="light-action" href="list.php">← Back</a>';

$salesOrders = [
    [
        'id'              => 1,
        'code'            => 'SO-00000001',
        'name'            => 'Fleet Supply Order Q1',
        'quote_code'      => 'QTE-534534234',
        'agency_name'     => 'Example Agency (AGT-002)',
        'discount_amount' => 0,
        'tax_rate'        => 0,
        'terms'           => ['delivery_14_days', 'warranty_12_month'],
        'items'           => [
            ['name' => 'MM City E2 · T123ABC',   'model' => 'MM City E2',  'quantity' => 1, 'unit_price' => 6200000],
            ['name' => 'MM Cargo E3 · T3233ABC', 'model' => 'MM Cargo E3', 'quantity' => 1, 'unit_price' => 7500000],
        ],
    ],
    [
        'id'              => 2,
        'code'            => 'SO-00000002',
        'name'            => 'Four Vehicle Supply Order',
        'quote_code'      => 'QTE-TEST-001',
        'agency_name'     => 'Example Agency (AGT-002)',
        'discount_amount' => 0,
        'tax_rate'        => 0,
        'terms'           => ['delivery_14_days'],
        'items'           => [
            ['name' => 'Toyota Corolla · T3233ABC', 'model' => 'Corolla', 'quantity' => 1, 'unit_price' => 6200000],
        ],
    ],
];

$vehicleCatalog = [
    ['name' => 'MM City E2 · T123ABC',      'model' => 'MM City E2',  'price' => 6200000],
    ['name' => 'MM Cargo E3 · T3233ABC',    'model' => 'MM Cargo E3', 'price' => 7500000],
    ['name' => 'Toyota Vitz · T123ABC',     'model' => 'Vitz',        'price' => 6200000],
    ['name' => 'Toyota Corolla · T3233ABC', 'model' => 'Corolla',     'price' => 6200000],
];

$termsOptions = [
    'delivery_14_days'  => 'Vehicle delivery within 14 days of cleared payment',
    'warranty_12_month' => '12-month manufacturer warranty on battery and drivetrain',
    'reg_insurance'     => 'Registration and third-party insurance included in price',
    'pdi_signoff'       => 'Pre-delivery inspection sign-off required before handover',
    'deposit_50'        => '50% advance deposit required to reserve stock',
];

$selectedOrderId = $isEdit ? 1 : ($presetOrderId ?: 0);
$matchedOrder = null;
foreach ($salesOrders as $so) {
    if ($so['id'] === $selectedOrderId) { $matchedOrder = $so; break; }
}

$invoiceRecord = [
    'id'              => $invoiceId,
    'sales_order_id'  => $selectedOrderId,
    'invoice_number'  => $isEdit ? 'INV-00000001' : 'INV-' . str_pad((string) rand(3, 999), 8, '0', STR_PAD_LEFT),
    'name'            => $matchedOrder ? str_replace('Order', 'Invoice', $matchedOrder['name']) : '',
    'quote_code'      => $matchedOrder['quote_code'] ?? '',
    'agency_name'     => $matchedOrder['agency_name'] ?? '',
    'invoice_date'    => date('Y-m-d'),
    'due_date'        => date('Y-m-d', strtotime('+14 days')),
    'method'          => $isEdit ? 'Bank Transfer' : '',
    'discount_amount' => $matchedOrder['discount_amount'] ?? 0,
    'tax_rate'        => $matchedOrder['tax_rate'] ?? 0,
    'notes'           => $isEdit ? 'Invoice issued against SO-00000001.' : '',
    'items'           => $matchedOrder['items'] ?? [
        ['name' => '', 'model' => '', 'quantity' => 1, 'unit_price' => 0],
    ],
    'selectedTerms'   => $matchedOrder['terms'] ?? ['delivery_14_days'],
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
  <form id="editor" data-k="invoices" data-id="<?= (int) $invoiceRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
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
            <?php foreach ($salesOrders as $so): ?>
              <option value="<?= (int) $so['id'] ?>" <?= (int) $invoiceRecord['sales_order_id'] === (int) $so['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($so['code'] . ' · ' . $so['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Invoice number *
          <input type="text" name="invoice_number" maxlength="80" required value="<?= htmlspecialchars($invoiceRecord['invoice_number']) ?>">
        </label>

        <label>Name *
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($invoiceRecord['name']) ?>">
        </label>

        <label>Quotation
          <input type="text" name="quote_code" id="quoteCodeField" readonly value="<?= htmlspecialchars($invoiceRecord['quote_code']) ?>">
        </label>

        <label>Agent application
          <input type="text" name="agency_name" id="agencyNameField" readonly value="<?= htmlspecialchars($invoiceRecord['agency_name']) ?>">
        </label>

        <label>Method *
          <select name="method" required>
            <option value="">Select payment method</option>
            <?php foreach (['Bank Transfer', 'M-Pesa', 'Airtel Money', 'Mixx by Yas', 'Cash'] as $m): ?>
              <option value="<?= $m ?>" <?= $invoiceRecord['method'] === $m ? 'selected' : '' ?>><?= $m ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Date *
          <input type="date" name="invoice_date" required value="<?= htmlspecialchars($invoiceRecord['invoice_date']) ?>">
        </label>

        <label>Due date *
          <input type="date" name="due_date" required value="<?= htmlspecialchars($invoiceRecord['due_date']) ?>">
        </label>
      </div>

      <div class="quote-lines-head">
        <h3>Vehicle lines</h3>
        <button type="button" class="light-action" id="addVehicleLineBtn">＋ Add vehicle</button>
      </div>

      <div class="tablebox aligned-table">
        <table class="quote-lines-table" id="invoiceLinesTable">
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
          <tbody id="invoiceLinesBody">
            <?php foreach ($invoiceRecord['items'] as $item):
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
                <td><input type="text" class="line-model" maxlength="120" value="<?= htmlspecialchars($item['model']) ?>"></td>
                <td><input type="number" class="line-qty" min="1" max="1000" required value="<?= (int) $item['quantity'] ?>"></td>
                <td><input type="number" class="line-price" min="1" max="999999999999" required value="<?= (float) $item['unit_price'] ?>"></td>
                <td class="number-cell line-amount">TZS <?= number_format($lineTotal) ?></td>
                <td><button type="button" class="light-action remove-line-btn" title="Remove">×</button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="quote-totals-wrap">
        <div class="fields">
          <label>Discount (TZS)
            <input type="number" name="discount_amount" id="discountAmount" min="0" value="<?= (float) $invoiceRecord['discount_amount'] ?>">
          </label>
          <label>Tax (%)
            <input type="number" name="tax_rate" id="taxRate" min="0" max="100" step="0.1" value="<?= (float) $invoiceRecord['tax_rate'] ?>">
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
            <input type="checkbox" name="terms[]" value="<?= htmlspecialchars($termKey) ?>" <?= in_array($termKey, $invoiceRecord['selectedTerms'], true) ? 'checked' : '' ?>>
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
          <textarea name="notes" rows="3" maxlength="2000"><?= htmlspecialchars($invoiceRecord['notes']) ?></textarea>
        </label>
        <label class="span">Attachment
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $invoiceRecord['id'] : 'list.php' ?>">Cancel</a>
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
  const salesOrders = <?= json_encode($salesOrders) ?>;
  const catalog = <?= json_encode($vehicleCatalog) ?>;
  const $msg = $('#formMessage');
  let step = 0;

  function fmtTzs(val) {
    return 'TZS ' + new Intl.NumberFormat('en-TZ').format(Math.round(Number(val) || 0));
  }

  function recalcTotals() {
    let subtotal = 0;
    $('#invoiceLinesBody .quote-line-row').each(function () {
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
    $('#sumSubtotal').text(fmtTzs(subtotal));
    $('#sumDiscount').text(fmtTzs(discount));
    $('#sumTaxable').text(fmtTzs(taxable));
    $('#sumTaxLabel').text('Tax (' + taxRate + '%)');
    $('#sumTax').text(fmtTzs(taxAmount));
    $('#sumTotal').text(fmtTzs(taxable + taxAmount));
  }

  function buildLineRow(item) {
    const opts = catalog.map(function (c) {
      const sel = item && item.name === c.name ? 'selected' : '';
      return '<option value="' + c.name + '" data-model="' + c.model + '" data-price="' + c.price + '" ' + sel + '>' + c.name + '</option>';
    }).join('');
    return '<tr class="quote-line-row">'
      + '<td><select class="line-vehicle" required><option value="">Select vehicle</option>' + opts + '</select></td>'
      + '<td><input type="text" class="line-model" maxlength="120" value="' + (item?.model || '') + '"></td>'
      + '<td><input type="number" class="line-qty" min="1" max="1000" required value="' + (item?.quantity || 1) + '"></td>'
      + '<td><input type="number" class="line-price" min="1" max="999999999999" required value="' + (item?.unit_price || 0) + '"></td>'
      + '<td class="number-cell line-amount">TZS 0</td>'
      + '<td><button type="button" class="light-action remove-line-btn" title="Remove">×</button></td>'
      + '</tr>';
  }

  $('#salesOrderSelect').on('change', function () {
    const orderId = Number(this.value);
    const order = salesOrders.find(function (so) { return so.id === orderId; });
    if (!order) return;
    form.elements.name.value = order.name.replace('Order', 'Invoice');
    $('#quoteCodeField').val(order.quote_code);
    $('#agencyNameField').val(order.agency_name);
    $('#discountAmount').val(order.discount_amount || 0);
    $('#taxRate').val(order.tax_rate || 0);
    $('#invoiceLinesBody').html(order.items.map(buildLineRow).join(''));
    if (window.KV && KV.initSelect2) KV.initSelect2($('#invoiceLinesBody'));
    $('input[name="terms[]"]').each(function () {
      this.checked = order.terms.includes(this.value);
    });
    recalcTotals();
  });

  $('#addVehicleLineBtn').on('click', function () {
    $('#invoiceLinesBody').append(buildLineRow(null));
    if (window.KV && KV.initSelect2) KV.initSelect2($('#invoiceLinesBody'));
    recalcTotals();
  });

  $(document).on('change', '.line-vehicle', function () {
    const $opt = $(this).find('option:selected');
    const $row = $(this).closest('.quote-line-row');
    if ($opt.data('model')) $row.find('.line-model').val($opt.data('model'));
    if ($opt.data('price')) $row.find('.line-price').val($opt.data('price'));
    recalcTotals();
  });

  $(document).on('input', '.line-qty, .line-price, #discountAmount, #taxRate', recalcTotals);

  $(document).on('click', '.remove-line-btn', function () {
    if ($('#invoiceLinesBody .quote-line-row').length <= 1) return;
    $(this).closest('.quote-line-row').remove();
    recalcTotals();
  });

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  function validateStep(currentStep) {
    $msg.attr('class', '').text('');
    if (currentStep === 0) {
      if (!form.elements.sales_order_id.value) { showError('Select a Sales order.', form.elements.sales_order_id); return false; }
      if (!form.elements.invoice_number.value.trim()) { showError('Invoice number is required.', form.elements.invoice_number); return false; }
      if (!form.elements.name.value.trim()) { showError('Name is required.', form.elements.name); return false; }
      if (!form.elements.method.value) { showError('Select a payment method.', form.elements.method); return false; }
      if (!form.elements.invoice_date.value) { showError('Date is required.', form.elements.invoice_date); return false; }
      if (!form.elements.due_date.value) { showError('Due date is required.', form.elements.due_date); return false; }
      if (form.elements.due_date.value < form.elements.invoice_date.value) {
        showError('Due date must be on or after Date.', form.elements.due_date);
        return false;
      }
    }
    return true;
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
    if (step === 2) {
      const items = [
        ['Sales order', form.elements.sales_order_id.selectedOptions[0]?.text || '—'],
        ['Invoice number', form.elements.invoice_number.value.trim()],
        ['Method', form.elements.method.value || '—'],
        ['Due date', form.elements.due_date.value],
        ['Total amount', $('#sumTotal').text()],
      ];
      $('#wizardReview').html(items.map(function (p) {
        return '<div><small>' + p[0] + '</small><b>' + p[1] + '</b></div>';
      }).join(''));
    }
  }

  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { setStep(Math.max(0, step - 1)); });
  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0)) return;
    console.log('Invoice payload:', {
      sales_order_id: Number(form.elements.sales_order_id.value),
      invoice_number: form.elements.invoice_number.value.trim(),
      name: form.elements.name.value.trim(),
      method: form.elements.method.value,
      invoice_date: form.elements.invoice_date.value,
      due_date: form.elements.due_date.value,
      notes: form.elements.notes.value.trim() || null
    });
    $msg.attr('class', 'notice success').text('Invoice validated & payload ready (static demo mode).');
    $('#toast').text('Invoice validated.');
  });

  recalcTotals();
  setStep(0);
});
</script>
</body>
</html>

