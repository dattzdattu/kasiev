<?php
$base       = '../../';
$paymentId  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'payments';
$crumb      = 'Finance';
$title      = 'Payment details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($paymentId > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $paymentId . '" hidden>Edit</a>' : '');

include '../../includes/workspace-start.php';
?>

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
    <button type="button" role="tab" data-tab="workflow" class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Approval workflow</button>
  </div>

  <div class="tab-body" data-tab-panel="overview" <?= $activeTab !== 'overview' ? 'hidden' : '' ?>>
    <section class="record-section">
      <h2>Core details</h2>
      <dl class="record-facts" id="coreFacts"></dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts" id="extraFacts"></dl>
    </section>

    <section class="record-section payment-lifecycle-section">
      <h2>Payment progress</h2>
      <ol class="record-progress payment-lifecycle" id="paymentLifecycleProgress"></ol>
      <p class="payment-lifecycle-note" id="paymentLifecycleNote"></p>
    </section>

    <section class="record-section" id="notesSection" style="margin-top:18px;" hidden>
      <h2>Notes / Reason</h2>
      <p class="record-notes" id="notesText"></p>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <h3>Attachment</h3>
    <div class="doc-list" id="attachmentList"><p class="muted">No attachments</p></div>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions" id="decisionActions"></div>
      </div>

      <ol class="record-progress" id="recordProgress"></ol>

      <div id="decision-inline" hidden>
        <section class="record-section payment-allocation-preview" id="paymentAllocationPreview" hidden>
          <h2>Installments this payment covers</h2>
          <p class="muted" id="paymentAllocationSummary">The payment is applied to the oldest unpaid installment first. Future installments are not included.</p>
          <div class="tablebox aligned-table">
            <table>
              <thead><tr><th>Installment</th><th>Due date</th><th class="number-cell">Remaining before payment</th><th class="number-cell">Applied from receipt</th><th>Status</th></tr></thead>
              <tbody id="paymentAllocationBody"><tr><td colspan="5" class="muted">Select “Review installments” to see the allocation.</td></tr></tbody>
            </table>
          </div>
        </section>
        <div class="fields" id="paymentReviewFields" style="margin-top:12px;">
          <label class="span">Review note (required when rejecting)
            <textarea id="reviewNote" rows="2" maxlength="2000" placeholder="Enter confirmation or rejection note..."></textarea>
          </label>
        </div>
        <p id="transitionMessage" role="alert"></p>
      </div>
    </section>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const paymentId = <?= (int) $paymentId ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#transitionMessage');
  const user = KV.getUser() || {};
  const isDriver = (user.roleSlug || '') === 'driver';
  let currentPayment = null;
  const channelLabels = {
    mpesa: 'M-Pesa',
    airtel_money: 'Airtel Money',
    mixx_by_yas: 'Mixx by Yas',
    bank_transfer: 'Bank Transfer',
    cash: 'Cash',
    pesapal: 'Pesapal'
  };

  function fact(label, val, isLong) {
    return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function loadWorkspaceInstallments(leaseId, page, rows) {
    return $.ajax({
      url: apiBase + '/workspace/installments',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: { lease_id: leaseId, per_page: 100, page: page }
    }).then(function (res) {
      const pageRows = res?.data || [];
      rows.push.apply(rows, pageRows);
      const lastPage = Number(res?.meta?.last_page || 1);
      return page < lastPage ? loadWorkspaceInstallments(leaseId, page + 1, rows) : rows;
    });
  }

  function allocationRows(payment, installments) {
    const savedAllocation = Array.isArray(payment.installment_allocation) ? payment.installment_allocation : [];
    if (savedAllocation.length) {
      return {
        items: savedAllocation.map(function (record) {
          const remainingCents = Math.round(Number(record.balance_before || 0) * 100);
          const appliedCents = Math.round(Number(record.amount_applied || 0) * 100);
          return {
            installment: {
              id: record.installment_id,
              installment_number: record.installment_number,
              due_date: record.due_date
            },
            remainingCents: remainingCents,
            appliedCents: appliedCents,
            balanceAfterCents: Math.round(Number(record.balance_after || 0) * 100),
            isCleared: record.status === 'paid'
          };
        }),
        unappliedCents: 0,
        historical: true
      };
    }

    const cutoffDate = String(payment.due_through || '').slice(0, 10);
    let remainingPaymentCents = Math.round(Number(payment.amount || 0) * 100);
    const dueRows = (installments || []).filter(function (installment) {
      const dueDate = String(installment.due_date || '').slice(0, 10);
      return installment.status !== 'paid'
        && dueDate
        && (!cutoffDate || dueDate <= cutoffDate)
        && Math.round(Number(installment.amount || 0) * 100) > Math.round(Number(installment.paid_amount || 0) * 100);
    }).sort(function (left, right) {
      const dateOrder = String(left.due_date || '').localeCompare(String(right.due_date || ''));
      return dateOrder || Number(left.installment_number || 0) - Number(right.installment_number || 0);
    });

    const allocations = [];
    dueRows.forEach(function (installment) {
      if (remainingPaymentCents <= 0) return;
      const amountCents = Math.round(Number(installment.amount || 0) * 100);
      const paidCents = Math.round(Number(installment.paid_amount || 0) * 100);
      const remainingCents = Math.max(0, amountCents - paidCents);
      const appliedCents = Math.min(remainingPaymentCents, remainingCents);
      if (appliedCents <= 0) return;
      allocations.push({
        installment: installment,
        remainingCents: remainingCents,
        appliedCents: appliedCents,
        balanceAfterCents: remainingCents - appliedCents,
        isCleared: appliedCents === remainingCents
      });
      remainingPaymentCents -= appliedCents;
    });

    return { items: allocations, unappliedCents: remainingPaymentCents };
  }

  function renderAllocationPreview(payment, installments) {
    const allocation = allocationRows(payment, installments);
    const items = allocation.items;
    if (!items.length) {
      $('#paymentAllocationBody').html('<tr><td colspan="5" class="muted">No unpaid installments through the payment due date were found.</td></tr>');
      $('#paymentAllocationSummary').text('No eligible overdue or due installments were found for this receipt.');
      return;
    }

    $('#paymentAllocationBody').html(items.map(function (item) {
      const installment = item.installment;
      const statusLabel = item.isCleared ? 'Cleared' : 'Partially covered';
      const statusClass = item.isCleared ? '' : 'warn';
      return '<tr>'
        + '<td>Instalment #' + esc(String(installment.installment_number || installment.sequence || installment.id)) + '</td>'
        + '<td class="date-cell">' + esc(installment.due_date ? KV.formatDate(String(installment.due_date).slice(0, 10)) : '—') + '</td>'
        + '<td class="number-cell">TZS ' + esc((item.remainingCents / 100).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })) + '</td>'
        + '<td class="number-cell">TZS ' + esc((item.appliedCents / 100).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })) + '</td>'
        + '<td><span class="badge ' + statusClass + '">' + statusLabel + '</span></td>'
        + '</tr>';
    }).join(''));

    const clearedCount = items.filter(function (item) { return item.isCleared; }).length;
    const summary = 'This receipt applies to ' + items.length + ' instalment' + (items.length === 1 ? '' : 's')
      + ' in due-date order. ' + clearedCount + ' will be fully cleared.';
    $('#paymentAllocationSummary').text(allocation.historical
      ? 'Saved payment history: this receipt applied to ' + items.length + ' instalment' + (items.length === 1 ? '' : 's') + '. The balances shown are from the time the payment was confirmed.'
      : allocation.unappliedCents > 0
      ? summary + ' TZS ' + (allocation.unappliedCents / 100).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' could not be matched to the eligible balance.'
      : summary + ' Future installments are not included.');
  }

  function showAllocationPreview(payment) {
    const paidHistory = String(payment.status || '').toLowerCase() === 'paid';
    const savedAllocation = Array.isArray(payment.installment_allocation) ? payment.installment_allocation : [];
    const buttonLabel = paidHistory ? 'View installment history' : 'Review installments';
    const $button = $('[data-allocation-preview]').prop('disabled', true).text(paidHistory ? 'Loading history...' : 'Loading installments...');
    $('#paymentAllocationPreview').removeAttr('hidden');
    $('#paymentAllocationSummary').text(paidHistory ? 'Loading saved payment history...' : 'Loading installment allocation...');
    $('#paymentAllocationBody').html('<tr><td colspan="5" class="muted">Loading...</td></tr>');

    if (paidHistory && !savedAllocation.length) {
      $('#paymentAllocationBody').html('<tr><td colspan="5" class="muted">Historical installment details were not saved for this older payment.</td></tr>');
      $('#paymentAllocationSummary').text('This payment was confirmed before installment history was recorded.');
      $button.prop('disabled', false).text(buttonLabel);
      return;
    }

    if (paidHistory) {
      renderAllocationPreview(payment, []);
      $button.prop('disabled', false).text(buttonLabel);
      return;
    }

    const request = isDriver
      ? $.ajax({ url: apiBase + '/driver/installments', method: 'GET', dataType: 'json', headers: authHeaders }).then(function (res) { return res?.data || []; })
      : loadWorkspaceInstallments(payment.lease_id, 1, []);
    request.done(function (installments) {
      renderAllocationPreview(payment, installments);
    }).fail(function (xhr) {
      $('#paymentAllocationBody').html('<tr><td colspan="5" class="muted">' + esc(KV.errorMessage(xhr, 'Could not load installment allocation.')) + '</td></tr>');
      $('#paymentAllocationSummary').text('The installment allocation could not be loaded.');
    }).always(function () {
      $button.prop('disabled', false).text(buttonLabel);
    });
  }

  function renderRecord(p) {
    currentPayment = p;
    const st = String(p.status || 'received').toLowerCase();
    const badgeCls = (st === 'received' || st === 'pending') ? 'warn' : (st === 'rejected' ? 'fail' : '');
    const stLabel = st.charAt(0).toUpperCase() + st.slice(1);
    const code = p.code || ('PAY-' + String(p.id).padStart(6, '0'));
    const titleTxt = p.name || code;
    const channelTxt = channelLabels[p.payment_method] || p.channel || p.payment_method || '';
    const dateRaw = p.payment_date || (p.submitted_at ? String(p.submitted_at).slice(0, 10) : '');

    $('.ops-heading h1').text(titleTxt);
    document.title = titleTxt + ' · KasiEV';
    $('#recordCode').text(code);
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(stLabel);
    $('#editBtn').prop('hidden', isDriver || !['pending', 'received'].includes(st));

    $('#coreFacts').html([
      fact('Name', p.name || code),
      fact('Lease agreement', p.lease_number || p.lease?.lease_number),
      fact('Sales invoice', p.invoice_number || p.invoice?.invoice_number),
      fact('Driver', p.driver?.name),
      fact('Amount (TZS)', p.amount != null ? ('TZS ' + Number(p.amount).toLocaleString()) : ''),
      fact('Payment channel', channelTxt),
      fact('Method', p.method),
      fact('Date', dateRaw ? KV.formatDate(String(dateRaw).slice(0, 10)) : '')
    ].join(''));

    $('#extraFacts').html([
      fact('Currency', p.currency || 'TZS'),
      fact('External reference', p.reference),
      fact('Payer', p.payer || p.driver?.name),
      fact('Paid date', p.settled_date ? KV.formatDate(String(p.settled_date).slice(0, 10)) : ''),
      fact('Instalments covered', p.installments_covered != null ? String(p.installments_covered) : ''),
      fact('Due through', p.due_through ? KV.formatDate(String(p.due_through).slice(0, 10)) : ''),
      fact('Source', p.source),
      fact('Review note', p.review_note, true)
    ].join(''));

    if (p.payment_method === 'pesapal') {
      $('#extraFacts').prepend(fact('Pesapal gateway status', p.pesapal_status || 'Awaiting confirmation'));
    }

    const lifecycleSteps = [
      { key: 'submitted', label: 'Payment submitted' },
      { key: 'review', label: st === 'rejected' ? 'Rejected' : 'Awaiting agent approval' },
      { key: 'completed', label: 'Paid and completed' }
    ];
    const currentStep = st === 'paid' ? 2 : 1;
    $('#paymentLifecycleProgress').html(lifecycleSteps.map(function (step, index) {
      const stepClass = st === 'rejected' && index === 1
        ? 'current rejected'
        : (index === currentStep ? 'current' : (index < currentStep ? 'passed' : ''));
      return '<li class="' + stepClass + '">' + esc(step.label) + '</li>';
    }).join(''));

    const lifecycleNote = st === 'paid'
      ? 'The agent confirmed the payment and the installment is marked paid.'
      : (st === 'rejected'
        ? 'This payment was rejected. Review the note below before submitting another payment.'
        : 'The payment is waiting for agent review. The installment will be marked paid after confirmation.');
    $('#paymentLifecycleNote').text(lifecycleNote);

    if (p.notes) {
      $('#notesSection').removeAttr('hidden');
      $('#notesText').text(p.notes);
    } else {
      $('#notesSection').attr('hidden', true);
    }

    if (p.attachment && p.attachment.available) {
      $('#attachmentList').html('<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(p.attachment.name || 'Receipt') + ' <span>⇩</span></a>');
      $('#downloadAttachmentBtn').on('click', function (e) {
        e.preventDefault();
        fetch(p.attachment.download_url, { headers: { Authorization: 'Bearer ' + token } })
          .then(function (r) { return r.blob(); })
          .then(function (blob) {
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = p.attachment.name || 'payment-receipt';
            a.click();
            URL.revokeObjectURL(url);
          });
      });
    } else {
      $('#attachmentList').html('<p class="muted">No attachments</p>');
    }

    const flow = st === 'rejected'
      ? [st === 'pending' ? 'pending' : 'received', 'rejected']
      : [st === 'pending' ? 'pending' : 'received', 'paid'];
    const labels = { pending: 'Pending', received: 'Received', paid: 'Paid', rejected: 'Rejected' };
    const idx = flow.indexOf(st);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = st === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
    }).join(''));

    let btns = '';
    const readyForAgencyReview = p.payment_method !== 'pesapal' || Boolean(p.driver_submitted_at);
    const canPreviewAllocation = ['pending', 'received', 'paid'].includes(st) && Boolean(p.lease_id && p.installment_id);
    const canReviewPayment = ['pending', 'received'].includes(st);
    if (canPreviewAllocation) {
      const allocationAction = st === 'paid' ? 'View installment history' : 'Review installments';
      btns = '<button type="button" class="light-action" data-allocation-preview>' + allocationAction + '</button>';
    }
    if (!isDriver && canReviewPayment && canPreviewAllocation && readyForAgencyReview) {
      btns += '<button type="button" class="light-action decision-primary" data-action="approve">Confirm payment</button>'
           + '<button type="button" class="light-action" data-action="reject">Reject</button>';
      $('#decision-inline').removeAttr('hidden');
    } else if (canPreviewAllocation) {
      $('#decision-inline').removeAttr('hidden');
    } else {
      $('#decision-inline').attr('hidden', true);
    }
    $('#paymentReviewFields').prop('hidden', !canReviewPayment || isDriver);
    $('#transitionMessage').prop('hidden', !canReviewPayment || isDriver);
    $('#decisionActions').html(btns);
  }

  function loadRecord() {
    if (!paymentId) return;
    if (isDriver) {
      $.ajax({
        url: apiBase + '/driver/payments',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        const match = (res?.data || []).find(function (item) { return Number(item.id) === paymentId; });
        if (match) renderRecord(match);
        else {
          $('#recordStatusBadge').text('Not found');
          KV.notify('Payment record not found.', 'warning');
        }
      }).fail(function (xhr) {
        $('#recordStatusBadge').text('Error');
        KV.notify(KV.errorMessage(xhr, 'Failed to load payment record.'), 'warning');
      });
      return;
    }

    $.ajax({
      url: apiBase + '/workspace/payments/' + paymentId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && res.data) renderRecord(res.data);
    }).fail(function (xhr) {
      $('#recordStatusBadge').text('Error');
      KV.notify(KV.errorMessage(xhr, 'Failed to load payment record.'), 'warning');
    });
  }

  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  $(document).on('click', '[data-allocation-preview]', function () {
    if (currentPayment) showAllocationPreview(currentPayment);
  });

  $(document).on('click', '[data-action]', function () {
    const action = this.dataset.action;
    const note = $('#reviewNote').val().trim();
    $('#reviewNote').prop('required', action === 'reject');
    $msg.attr('class', '').text('');

    if (action === 'reject' && note.length < 3) {
      $msg.attr('class', 'notice danger').text('Rejection note is required (minimum 3 characters).');
      $('#reviewNote').focus();
      return;
    }

    $.ajax({
      url: apiBase + '/workspace/payments/' + paymentId + '/status',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify(note ? { action: action, note: note } : { action: action })
    }).done(function (res) {
      KV.notify(res?.message || 'Payment updated.', 'success');
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update payment status.'));
    });
  });

  loadRecord();
});
</script>
</body>
</html>
