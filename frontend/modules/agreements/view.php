<?php
$base        = '../../';
$agreementId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab   = $_GET['tab'] ?? 'overview';
$activePage  = 'agreements';
$crumb       = 'Leasing';
$title       = 'Lease agreement details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($agreementId > 0 ? '<a class="light-action" id="handoverActionBtn" href="../handovers/new.php?lease_id=' . (int) $agreementId . '" hidden>＋ Record handover</a>' : '')
    . ($agreementId > 0 ? '<a class="light-action" id="clearanceActionBtn" href="../clearance/new.php?lease_id=' . (int) $agreementId . '">＋ Clearance</a>' : '')
    . ($agreementId > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $agreementId . '" hidden>Edit</a>' : '');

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
    <button type="button" role="tab" data-tab="schedule" class="<?= $activeTab === 'schedule' ? 'current' : '' ?>">Payment schedule</button>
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
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions" id="decisionActions"></div>
      </div>

      <ol class="record-progress" id="recordProgress"></ol>
      <p id="transitionMessage" role="alert"></p>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="schedule" <?= $activeTab !== 'schedule' ? 'hidden' : '' ?>>
    <div class="tablebox aligned-table">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Due date</th>
            <th class="number-cell">Amount (TZS)</th>
            <th>Status</th>
            <th>Paid on</th>
          </tr>
        </thead>
        <tbody id="scheduleBody">
          <tr><td colspan="5" class="muted">Loading schedule...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const agreementId = <?= (int) $agreementId ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#transitionMessage');
  const user = KV.getUser() || {};
  const isDriver = (user.roleSlug || '') === 'driver';

  if (isDriver) {
    $('#handoverActionBtn, #clearanceActionBtn').prop('hidden', true);
  }

  function fact(label, val, isLong) {
    return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function fmtTzs(val) {
    return val != null && val !== '' ? ('TZS ' + Number(val).toLocaleString()) : '';
  }

  function renderRecord(a) {
    const status = a.status || 'active';
    const normStatus = status === 'completed' ? 'complete' : status;
    const badgeCls = (normStatus === 'draft' || normStatus === 'pending' || normStatus === 'approved') ? 'warn' : '';
    const statusTxt = normStatus === 'complete' ? 'Completed' : (normStatus === 'pending' ? 'Pending approval' : (normStatus.charAt(0).toUpperCase() + normStatus.slice(1)));

    $('.ops-heading h1').text(a.name || a.lease_number || ('Agreement #' + a.id));
    document.title = (a.name || a.lease_number) + ' · KasiEV';
    $('#recordCode').text(a.code || ('LE-' + String(a.id).padStart(6, '0')));
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(statusTxt);
    $('#editBtn').prop('hidden', isDriver || normStatus !== 'active');
    $('#handoverActionBtn').prop('hidden', isDriver || !['approved', 'active'].includes(normStatus));

    const vehText = a.vehicle ? ((a.vehicle.registration_number || '') + ' · ' + (a.vehicle.model || '')) : '';

    $('#coreFacts').html([
      fact('Lease number', a.lease_number),
      fact('Driver', a.driver ? (a.driver.name + ' (' + (a.driver.driver_number || '') + ')') : ''),
      fact('Vehicle', vehText),
      fact('Payment plan', a.plan),
      fact('Installments', (a.installment_count || 0) + ' (' + (a.frequency || '—') + ')'),
      fact('Date', a.agreement_date ? KV.formatDate(a.agreement_date) : ''),
      fact('Start date', a.start_date ? KV.formatDate(a.start_date) : ''),
      fact('Due date', a.first_due_date ? KV.formatDate(a.first_due_date) : ''),
      fact('Signature / Delivery date', a.delivered_at ? KV.formatDate(a.delivered_at) : '')
    ].join(''));

    $('#extraFacts').html([
      fact('Amount (TZS)', fmtTzs(a.total_amount)),
      fact('Deposit (TZS)', fmtTzs(a.deposit)),
      fact('Instalment (TZS)', fmtTzs(a.daily_installment)),
      fact('Grace days', a.grace_days != null ? String(a.grace_days) : ''),
      fact('Method', a.method),
      fact('Custom term rationale', a.rationale),
      fact('Disclosure version', a.disclosure_version ? (a.disclosure_version + (a.disclosure_date ? ' (' + KV.formatDate(a.disclosure_date) + ')' : '')) : ''),
      fact('Fee disclosure', a.fee_disclosure, true),
      fact('Ownership transfer terms', a.ownership_terms, true),
      fact('Early settlement terms', a.early_settlement, true),
      fact('Default & termination terms', a.default_terms, true)
    ].join(''));

    if (a.notes) {
      $('#notesSection').removeAttr('hidden');
      $('#notesText').text(a.notes);
    } else {
      $('#notesSection').attr('hidden', true);
    }

    if (a.attachment && a.attachment.available) {
      $('#attachmentList').html('<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(a.attachment.name || 'Attachment') + ' <span>⇩</span></a>');
      $('#downloadAttachmentBtn').on('click', function (e) {
        e.preventDefault();
        fetch(a.attachment.download_url, { headers: { Authorization: 'Bearer ' + token } })
          .then(function (r) { return r.blob(); })
          .then(function (blob) {
            const objUrl = URL.createObjectURL(blob);
            const aEl = document.createElement('a');
            aEl.href = objUrl;
            aEl.download = a.attachment.name || 'agreement-attachment';
            aEl.click();
            URL.revokeObjectURL(objUrl);
          });
      });
    } else {
      $('#attachmentList').html('<p class="muted">No attachments</p>');
    }

    const flow = ['pending', 'approved', 'active', 'complete'];
    const labels = { pending: 'Pending approval', approved: 'Approved', active: 'Active', complete: 'Completed' };
    const idx = flow.indexOf(normStatus);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = normStatus === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
    }).join(''));

    let btns = '';
    if (!isDriver) {
      if (normStatus === 'pending') {
        btns = '<button type="button" class="light-action decision-primary" data-action="approve">Approve agreement</button>';
      } else if (normStatus === 'draft') {
        btns = '<button type="button" class="light-action decision-primary" data-action="active">Activate agreement</button>';
      } else if (normStatus === 'active') {
        btns = '<button type="button" class="light-action decision-primary" data-action="complete">Complete agreement</button>';
      }
    }
    $('#decisionActions').html(btns);

    const schedule = a.installments || [];
    $('#scheduleBody').html(schedule.length
      ? schedule.map(function (inst) {
          const stCls = inst.status === 'paid' ? '' : 'warn';
          return '<tr>'
            + '<td class="ref-cell">' + esc(String(inst.installment_number || inst.sequence || '')) + '</td>'
            + '<td class="date-cell">' + esc(inst.due_date ? KV.formatDate(inst.due_date) : '—') + '</td>'
            + '<td class="number-cell">' + esc(fmtTzs(inst.amount) || '—') + '</td>'
            + '<td class="row-status"><span class="badge ' + stCls + '">' + esc(inst.status ? (inst.status.charAt(0).toUpperCase() + inst.status.slice(1)) : '—') + '</span></td>'
            + '<td class="date-cell">' + esc(inst.paid_at ? KV.formatDate(String(inst.paid_at).slice(0, 10)) : '—') + '</td>'
            + '</tr>';
        }).join('')
      : '<tr><td colspan="5" class="muted">No installments scheduled.</td></tr>');
  }

  function loadRecord() {
    if (!agreementId && !isDriver) return;
    if (isDriver) {
      $.when(
        $.ajax({ url: apiBase + '/driver/lease', method: 'GET', dataType: 'json', headers: authHeaders }),
        $.ajax({ url: apiBase + '/driver/installments', method: 'GET', dataType: 'json', headers: authHeaders })
      ).done(function (leaseRes, instRes) {
        const lease = leaseRes?.[0]?.data;
        if (!lease) {
          $('#recordStatusBadge').text('Not found');
          KV.notify('No active lease agreement found.', 'warning');
          return;
        }
        lease.installments = instRes?.[0]?.data || [];
        renderRecord(lease);
      }).fail(function (xhr) {
        $('#recordStatusBadge').text('Error');
        KV.notify(KV.errorMessage(xhr, 'Failed to load your lease agreement.'), 'warning');
      });
      return;
    }
    $.ajax({
      url: apiBase + '/workspace/agreements/' + agreementId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && res.data) renderRecord(res.data);
    }).fail(function (xhr) {
      $('#recordStatusBadge').text('Error');
      KV.notify(KV.errorMessage(xhr, 'Failed to load agreement.'), 'warning');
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
    $.ajax({
      url: apiBase + '/workspace/agreements/' + agreementId + '/status',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ action: action })
    }).done(function (res) {
      KV.notify(res?.message || 'Agreement status updated.', 'success');
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update agreement status.'));
    });
  });

  loadRecord();
});
</script>
</body>
</html>
