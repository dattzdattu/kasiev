<?php
$base = '../../';
$quotationId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab = $_GET['tab'] ?? 'overview';
$activePage = 'quotes';
$crumb = 'Commercial';
$title = 'Quotation details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
  . '<a class="light-action" id="createSalesBtn" href="../sales/new.php?quote_id=' . (int) $quotationId . '" hidden>＋ Create sales order</a>'
  . ($quotationId > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $quotationId . '" hidden>Edit</a>' : '');

include '../../includes/workspace-start.php';
?>
<style>
  .quote-summary-box {
    max-width: 340px;
    margin-left: auto;
    margin-top: 14px;
    background: #f7f9fc;
    border: 1px solid #dce5ee;
    border-radius: 10px;
    padding: 14px 16px;
    display: grid;
    gap: 8px;
  }

  .quote-summary-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    font-size: .92rem;
    color: #41566d;
  }

  .quote-summary-row.total {
    border-top: 1px solid #dce5ee;
    padding-top: 8px;
    margin-top: 4px;
    font-size: 1.05rem;
    font-weight: 700;
    color: #172942;
  }

  .terms-readonly {
    list-style: none;
    padding: 0;
    margin: 0;
    display: grid;
    gap: 8px;
  }

  .terms-readonly li {
    padding: 10px 12px;
    border: 1px solid #e5ecf3;
    border-radius: 8px;
    background: #f7f9fc;
    font-size: .92rem;
  }
</style>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong id="recordCode">—</strong> ·
      <span class="badge" id="recordStatusBadge">Loading...</span>
    </div>
  </div>

  <div class="tabs" role="tablist" aria-label="Record sections">
    <button type="button" role="tab" data-tab="overview"
      class="<?= $activeTab === 'overview' ? 'current' : '' ?>">Overview</button>
    <button type="button" role="tab" data-tab="documents"
      class="<?= $activeTab === 'documents' ? 'current' : '' ?>">Documents and photos</button>
    <button type="button" role="tab" data-tab="workflow"
      class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Approval workflow</button>
  </div>

  <!-- Tab 1: Overview -->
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

  <!-- Tab 2: Documents and photos -->
  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <h3>Attachment</h3>
    <div class="doc-list" id="attachmentList">
      <p class="muted">No attachments</p>
    </div>
  </div>

  <!-- Tab 3: Approval workflow -->
  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions" id="decisionActions"></div>
      </div>

      <ol class="record-progress" id="recordProgress"></ol>
      <p id="transitionMessage" role="alert"></p>
    </section>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
  $(function () {
    const quotationId = <?= (int) $quotationId ?>;
    const token = KV.getToken();
    const apiBase = KV.apiBase;
    const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
    const esc = KV.escapeHtml;
    const $msg = $('#transitionMessage');
    const roleSlug = ((KV.getUser() || {}).roleSlug || '');
    const isAgencyRole = roleSlug.startsWith('agent-') || roleSlug === 'collection-agent';
    const baseEndpoint = isAgencyRole ? '/agency/vehicle-quotations/' : '/admin/vehicle-quotations/';

    const termLabels = {
      delivery_14_days: 'Vehicle delivery within 14 days of cleared payment',
      warranty_12_month: '12-month manufacturer warranty on battery and drivetrain',
      reg_insurance: 'Registration and third-party insurance included in price',
      pdi_signoff: 'Pre-delivery inspection sign-off required before handover',
      deposit_50: '50% advance deposit required to reserve stock'
    };

    function fact(label, val, isLong) {
      return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
    }

    function fmtTzs(val) {
      return 'TZS ' + Number(val || 0).toLocaleString();
    }

    function renderRecord(q) {
      const status = q.status || 'draft';
      const badgeCls = (status === 'draft' || status === 'sent') ? 'warn' : ((status === 'rejected' || status === 'cancelled') ? 'fail' : '');

      $('.ops-heading h1').text(q.name || q.quote_number || ('Quotation #' + q.id));
      document.title = (q.name || q.quote_number) + ' · KasiEV';
      $('#recordCode').text(q.code || ('QT-' + String(q.id).padStart(6, '0')));
      $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(status.charAt(0).toUpperCase() + status.slice(1));

      $('#editBtn').prop('hidden', isAgencyRole || status !== 'draft');
      $('#createSalesBtn').prop('hidden', isAgencyRole || status !== 'approved');

      $('#coreFacts').html([
        fact('Quote number', q.quote_number),
        fact('Contract reference', q.contract?.reference),
        fact('Agent application', q.agency?.name),
        fact('Date / Start date', q.contract?.start_date ? KV.formatDate(q.contract.start_date) : ''),
        fact('Due / End date', q.contract?.end_date ? KV.formatDate(q.contract.end_date) : ''),
        fact('Valid until', q.valid_until ? KV.formatDate(q.valid_until) : ''),
        fact('Validity (days)', q.validity != null ? String(q.validity) : ''),
        fact('Currency', q.currency || 'TZS')
      ].join(''));

      const items = q.items || [];
      $('#itemsBody').html(items.length
        ? items.map(function (it) {
          const lineTotal = (Number(it.quantity) || 0) * (Number(it.unit_price) || 0);
          const cleanName = String(it.name || it.model || '').split(' · ')[0];
          return '<tr>'
            + '<td><strong>' + esc(cleanName) + '</strong>'
            + '</td>'
            + '<td>' + esc(it.model || '—') + '</td>'
            + '<td class="number-cell">' + esc(fmtTzs(it.unit_price)) + '</td>'
            + '<td class="number-cell"><strong>' + esc(fmtTzs(lineTotal)) + '</strong></td>'
            + '</tr>';
        }).join('')
        : '<tr><td colspan="4" class="muted">No items</td></tr>');

      const subtotal = Number(q.subtotal || 0);
      const discount = Number(q.discount_amount || 0);
      const taxable = Math.max(0, subtotal - discount);
      const taxRate = Number(q.tax_rate || 0);
      const taxAmount = Number(q.tax_amount || 0);
      const total = Number(q.total_amount || 0);

      $('#totalsBox').html(
        '<div class="quote-summary-row"><span>Subtotal</span><strong>' + esc(fmtTzs(subtotal)) + '</strong></div>'
        + '<div class="quote-summary-row"><span>Discount</span><span>' + esc(fmtTzs(discount)) + '</span></div>'
        + '<div class="quote-summary-row"><span>Taxable amount</span><span>' + esc(fmtTzs(taxable)) + '</span></div>'
        + '<div class="quote-summary-row"><span>Tax (' + esc(String(taxRate)) + '%)</span><span>' + esc(fmtTzs(taxAmount)) + '</span></div>'
        + '<div class="quote-summary-row total"><span>Total amount (TZS)</span><strong>' + esc(fmtTzs(total)) + '</strong></div>'
      );

      const terms = q.terms || [];
      if (terms.length) {
        $('#termsSection').removeAttr('hidden');
        $('#termsList').html(terms.map(function (t) {
          return '<li>' + esc(termLabels[t] || t) + '</li>';
        }).join(''));
      } else {
        $('#termsSection').attr('hidden', true);
      }

      if (q.notes) {
        $('#notesSection').removeAttr('hidden');
        $('#notesText').text(q.notes);
      } else {
        $('#notesSection').attr('hidden', true);
      }

      if (q.attachment && q.attachment.available) {
        $('#attachmentList').html('<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(q.attachment.name || 'Attachment') + ' <span>⇩</span></a>');
        $('#downloadAttachmentBtn').on('click', function (e) {
          e.preventDefault();
          fetch(q.attachment.download_url, { headers: { Authorization: 'Bearer ' + token } })
            .then(function (r) { return r.blob(); })
            .then(function (blob) {
              const objUrl = URL.createObjectURL(blob);
              const a = document.createElement('a');
              a.href = objUrl;
              a.download = q.attachment.name || 'quotation-attachment';
              a.click();
              URL.revokeObjectURL(objUrl);
            });
        });
      } else {
        $('#attachmentList').html('<p class="muted">No attachments</p>');
      }

      const flow = ['draft', 'sent', 'approved'];
      const labels = { draft: 'Draft', sent: 'Sent', approved: 'Approved' };
      const idx = flow.indexOf(status);
      $('#recordProgress').html(flow.map(function (s, i) {
        const cls = status === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
        return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
      }).join(''));

      let btns = '';
      if (!isAgencyRole) {
        if (status === 'draft') btns += '<button type="button" class="light-action decision-primary" data-action="send">Send to agency</button>';
        if (status === 'draft' || status === 'sent') btns += '<button type="button" class="light-action" data-action="cancel">Cancel</button>';
      } else if (status === 'sent') {
        btns += '<button type="button" class="light-action decision-primary" data-action="approve">Approve</button>'
          + '<button type="button" class="light-action" data-action="reject">Reject</button>';
      }
      $('#decisionActions').html(btns);
    }

    function loadRecord() {
      if (!quotationId) return;
      $.ajax({
        url: apiBase + baseEndpoint + quotationId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) renderRecord(res.data);
      }).fail(function (xhr) {
        $('#recordStatusBadge').text('Error');
        KV.notify(KV.errorMessage(xhr, 'Failed to load quotation.'), 'warning');
      });
    }

    $('[role="tab"]').on('click', function () {
      const tab = this.dataset.tab;
      $('[role="tab"]').removeClass('current');
      $(this).addClass('current');
      $('[data-tab-panel]').attr('hidden', true);
      $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
    });

    $(document).on('click', '[data-action]', function () {
      const action = this.dataset.action;
      $msg.attr('class', '').text('');

      const postAction = function (payload) {
        const endpoint = (action === 'approve' || action === 'reject')
          ? '/agency/vehicle-quotations/' + quotationId + '/' + action
          : '/admin/vehicle-quotations/' + quotationId + '/' + action;
        $.ajax({
          url: apiBase + endpoint,
          method: 'POST',
          contentType: 'application/json',
          dataType: 'json',
          headers: authHeaders,
          data: JSON.stringify(payload || {})
        }).done(function (res) {
          KV.notify(res?.message || 'Quotation updated.', 'success');
          loadRecord();
        }).fail(function (xhr) {
          $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update quotation.'));
        });
      };

      if (action === 'reject' && window.Swal) {
        Swal.fire({
          title: 'Reject quotation',
          input: 'text',
          inputPlaceholder: 'Rejection reason (min 3 characters)',
          showCancelButton: true,
          confirmButtonColor: '#244e77',
          preConfirm: function (val) {
            if (!val || val.trim().length < 3) {
              Swal.showValidationMessage('Rejection reason is required (min 3 characters).');
              return false;
            }
            return val.trim();
          }
        }).then(function (r) {
          if (r.isConfirmed) postAction({ decision_note: r.value });
        });
        return;
      }

      postAction({});
    });

    loadRecord();
  });
</script>
</body>

</html>
