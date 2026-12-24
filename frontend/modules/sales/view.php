<?php
$base         = '../../';
$salesOrderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab    = $_GET['tab'] ?? 'overview';
$activePage   = 'sales';
$crumb        = 'Commercial';
$title        = 'Sales order details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($salesOrderId > 0 ? '<a class="light-action" id="createInvoiceBtn" href="../invoices/new.php?sales_order_id=' . (int) $salesOrderId . '">＋ Create invoice</a>' : '')
    . ($salesOrderId > 0 ? '<button type="button" class="light-action" id="completeOrderBtn" hidden>✓ Mark completed</button>' : '')
    . ($salesOrderId > 0 ? '<button type="button" class="light-action" id="cancelOrderBtn" hidden>✕ Cancel order</button>' : '')
    . ($salesOrderId > 0 ? '<a class="primary" id="editOrderBtn" href="new.php?id=' . (int) $salesOrderId . '">Edit</a>' : '');

include '../../includes/workspace-start.php';
?>
<style>
  .quote-summary-box { max-width:340px; margin-left:auto; margin-top:14px; background:#f7f9fc; border:1px solid #dce5ee; border-radius:10px; padding:14px 16px; display:grid; gap:8px; }
  .quote-summary-row { display:flex; justify-content:space-between; gap:12px; font-size:.92rem; color:#41566d; }
  .quote-summary-row.total { border-top:1px solid #dce5ee; padding-top:8px; margin-top:4px; font-size:1.05rem; font-weight:700; color:#172942; }
  .terms-readonly { list-style:none; padding:0; margin:0; display:grid; gap:8px; }
  .terms-readonly li { padding:10px 12px; border:1px solid #e5ecf3; border-radius:8px; background:#f7f9fc; font-size:.92rem; }
</style>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong id="recordCode">—</strong> ·
      <span class="badge" id="recordStatusBadge">Loading...</span>
    </div>
  </div>

  <div class="tabs" role="tablist" aria-label="Record sections">
    <button type="button" role="tab" data-tab="overview" class="<?= $activeTab === 'overview' ? 'current' : '' ?>">Overview</button>
    <button type="button" role="tab" data-tab="documents" class="<?= $activeTab === 'documents' ? 'current' : '' ?>">Documents and photos</button>
    <button type="button" role="tab" data-tab="workflow" class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Status</button>
  </div>

  <div class="tab-body" data-tab-panel="overview" <?= $activeTab !== 'overview' ? 'hidden' : '' ?>>
    <section class="record-section">
      <h2>Core details</h2>
      <dl class="record-facts" id="coreFacts"></dl>
    </section>

    <section class="record-section" style="margin-top:20px;">
      <h2>Vehicle lines</h2>
      <div class="tablebox aligned-table">
        <table>
          <thead>
            <tr>
              <th>Vehicle</th>
              <th>Model</th>
              <th>Category</th>
              <th>Chassis / VIN</th>
              <th>Plate No</th>
              <th>Color</th>
              <th>Battery serial</th>
              <th class="number-cell">Unit price (TZS)</th>
              <th class="number-cell">Amount (TZS)</th>
            </tr>
          </thead>
          <tbody id="itemsBody"></tbody>
        </table>
      </div>
      <div class="quote-summary-box" id="totalsBox"></div>
    </section>

    <section class="record-section" style="margin-top:20px;" id="termsSection" hidden>
      <h2>Terms and conditions</h2>
      <ul class="terms-readonly" id="termsList"></ul>
    </section>

    <section class="record-section" style="margin-top:18px;" id="notesSection" hidden>
      <h2>Notes / Reason</h2>
      <p class="record-notes" id="notesText"></p>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <h3>Attachment</h3>
    <div class="doc-list" id="attachmentList">
      <p class="muted">No attachments</p>
    </div>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading"><h2 tabindex="-1">Record progress</h2></div>
      <ol class="record-progress" id="recordProgress"></ol>
    </section>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const salesOrderId = <?= (int) $salesOrderId ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;

  const termLabels = {
    delivery_14_days: 'Vehicle delivery within 14 days of cleared payment',
    warranty_12_month: '12-month manufacturer warranty on battery and drivetrain',
    reg_insurance: 'Registration and third-party insurance included in price',
    pdi_signoff: 'Pre-delivery inspection sign-off required before handover',
    deposit_50: '50% advance deposit required to reserve stock'
  };

  function fact(label, val) {
    return '<div><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function fmtTzs(val) {
    return 'TZS ' + Number(val || 0).toLocaleString();
  }

  function renderRecord(o) {
    const status = o.status || 'confirmed';
    const badgeCls = (status === 'confirmed' || status === 'draft' || status === 'pending') ? 'warn' : (status === 'cancelled' ? 'fail' : '');

    $('#completeOrderBtn, #cancelOrderBtn').prop('hidden', status !== 'confirmed');
    $('#createInvoiceBtn').prop('hidden', status === 'cancelled');
    $('#editOrderBtn').prop('hidden', status !== 'confirmed');

    $('.ops-heading h1').text(o.name || o.order_number || ('Sales Order #' + o.id));
    document.title = (o.name || o.order_number) + ' · KasiEV';
    $('#recordCode').text(o.code || ('SO-' + String(o.id).padStart(6, '0')));
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(status.charAt(0).toUpperCase() + status.slice(1));

    $('#coreFacts').html([
      fact('Order number', o.order_number),
      fact('Quotation', o.quotation ? o.quotation.quote_number : ''),
      fact('Contract reference', o.contract_reference),
      fact('Agent application', o.agency ? o.agency.name : ''),
      fact('Order date', o.order_date ? KV.formatDate(o.order_date) : ''),
      fact('Delivery date', o.delivery_date ? KV.formatDate(o.delivery_date) : '')
    ].join(''));

    const items = o.items || [];
    let subtotal = 0;
    $('#itemsBody').html(items.length
      ? items.map(function (it) {
          const lineTotal = (Number(it.quantity) || 0) * (Number(it.unit_price) || 0);
          subtotal += lineTotal;
          const cleanName = String(it.name || it.model || '').split(' · ')[0];
          return '<tr>'
            + '<td><strong>' + esc(cleanName) + '</strong></td>'
            + '<td>' + esc(it.model || '—') + '</td>'
            + '<td>' + esc(it.category || '—') + '</td>'
            + '<td class="ref-cell">' + esc(it.vin || '—') + '</td>'
            + '<td class="ref-cell">' + esc(it.registration_number || '—') + '</td>'
            + '<td>' + esc(it.color || '—') + '</td>'
            + '<td class="ref-cell">' + esc(it.battery_serial || '—') + '</td>'
            + '<td class="number-cell">' + esc(fmtTzs(it.unit_price)) + '</td>'
            + '<td class="number-cell"><strong>' + esc(fmtTzs(lineTotal)) + '</strong></td>'
            + '</tr>';
        }).join('')
      : '<tr><td colspan="9" class="muted">No items</td></tr>');

    const discount = Number(o.discount_amount || 0);
    const taxable = Math.max(0, subtotal - discount);
    const taxRate = Number(o.tax_rate || 0);
    const taxAmount = Number(o.tax_amount || 0);
    const total = Number(o.total_amount || 0);

    $('#totalsBox').html(
      '<div class="quote-summary-row"><span>Subtotal</span><strong>' + esc(fmtTzs(subtotal)) + '</strong></div>'
      + '<div class="quote-summary-row"><span>Discount</span><span>' + esc(fmtTzs(discount)) + '</span></div>'
      + '<div class="quote-summary-row"><span>Taxable amount</span><span>' + esc(fmtTzs(taxable)) + '</span></div>'
      + '<div class="quote-summary-row"><span>Tax (' + esc(String(taxRate)) + '%)</span><span>' + esc(fmtTzs(taxAmount)) + '</span></div>'
      + '<div class="quote-summary-row total"><span>Total amount (TZS)</span><strong>' + esc(fmtTzs(total)) + '</strong></div>'
    );

    const terms = o.terms || [];
    if (terms.length) {
      $('#termsSection').removeAttr('hidden');
      $('#termsList').html(terms.map(function (t) {
        return '<li>' + esc(termLabels[t] || t) + '</li>';
      }).join(''));
    } else {
      $('#termsSection').attr('hidden', true);
    }

    if (o.notes) {
      $('#notesSection').removeAttr('hidden');
      $('#notesText').text(o.notes);
    } else {
      $('#notesSection').attr('hidden', true);
    }

    if (o.attachment && o.attachment.available) {
      $('#attachmentList').html('<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(o.attachment.name || 'Attachment') + ' <span>⇩</span></a>');
      $('#downloadAttachmentBtn').on('click', function (e) {
        e.preventDefault();
        fetch(o.attachment.download_url, { headers: { Authorization: 'Bearer ' + token } })
          .then(function (r) { return r.blob(); })
          .then(function (blob) {
            const objUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = objUrl;
            a.download = o.attachment.name || 'sales-order-attachment';
            a.click();
            URL.revokeObjectURL(objUrl);
          });
      });
    } else {
      $('#attachmentList').html('<p class="muted">No attachments</p>');
    }

    const flow = status === 'cancelled' ? ['confirmed', 'cancelled'] : ['confirmed', 'completed'];
    const labels = { confirmed: 'Confirmed', completed: 'Completed', cancelled: 'Cancelled' };
    const idx = flow.indexOf(status);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = status === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
    }).join(''));
  }

  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  function loadSalesOrder() {
    $.ajax({
      url: apiBase + '/admin/vehicle-sales-orders/' + salesOrderId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && res.data) renderRecord(res.data);
    }).fail(function (xhr) {
      $('#recordStatusBadge').text('Error');
      KV.notify(KV.errorMessage(xhr, 'Failed to load sales order.'), 'warning');
    });
  }

  $('#completeOrderBtn').on('click', function () {
    $.ajax({
      url: apiBase + '/admin/vehicle-sales-orders/' + salesOrderId + '/complete',
      method: 'POST',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      KV.notify(res?.message || 'Sales order marked as completed.', 'success');
      if (res && res.data) renderRecord(res.data); else loadSalesOrder();
    }).fail(function (xhr) {
      KV.notify(KV.errorMessage(xhr, 'Could not complete sales order.'), 'warning');
    });
  });

  $('#cancelOrderBtn').on('click', function () {
    const reason = prompt('Reason for cancelling this sales order (optional):') || '';
    $.ajax({
      url: apiBase + '/admin/vehicle-sales-orders/' + salesOrderId + '/cancel',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ note: reason })
    }).done(function (res) {
      KV.notify(res?.message || 'Sales order cancelled.', 'success');
      if (res && res.data) renderRecord(res.data); else loadSalesOrder();
    }).fail(function (xhr) {
      KV.notify(KV.errorMessage(xhr, 'Could not cancel sales order.'), 'warning');
    });
  });

  if (salesOrderId) {
    loadSalesOrder();
  }
});
</script>
</body>
</html>
