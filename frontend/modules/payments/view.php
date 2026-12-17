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
        <div class="fields" style="margin-top:12px;">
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

  function renderRecord(p) {
    const st = String(p.status || 'received').toLowerCase();
    const badgeCls = (st === 'received' || st === 'pending') ? 'warn' : (st === 'rejected' ? 'fail' : '');
    const stLabel = st.charAt(0).toUpperCase() + st.slice(1);
    const code = 'PAY-' + String(p.id).padStart(4, '0');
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
    if (!isDriver && ['pending', 'received'].includes(st) && readyForAgencyReview) {
      btns = '<button type="button" class="light-action decision-primary" data-action="approve">Confirm payment</button>'
           + '<button type="button" class="light-action" data-action="reject">Reject</button>';
      $('#decision-inline').removeAttr('hidden');
    } else {
      $('#decision-inline').attr('hidden', true);
    }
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

  $(document).on('click', '[data-action]', function () {
    const action = this.dataset.action;
    const note = $('#reviewNote').val().trim();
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
