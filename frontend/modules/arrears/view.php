<?php
$base       = '../../';
$arrearsId  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'arrears';
$crumb      = 'Finance';
$title      = 'Arrears details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($arrearsId > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $arrearsId . '" hidden>Edit</a>' : '');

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

    <section class="record-section" id="assigneeSection" style="margin-top:18px;" hidden>
      <h2>Assigned collector</h2>
      <dl class="record-facts" id="assigneeFacts"></dl>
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
      <div id="assigneePicker" hidden style="margin-top:12px;">
        <label for="arrearsAssignee">Collector</label>
        <select id="arrearsAssignee" required style="display:block;max-width:360px;width:100%;margin:6px 0 10px;">
          <option value="">Select a collector</option>
        </select>
        <button type="button" class="light-action decision-primary" id="confirmAssignment">Assign collector</button>
        <button type="button" class="light-action" id="cancelAssignment">Cancel</button>
      </div>
      <p id="transitionMessage" role="alert"></p>
    </section>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const arrearsId = <?= (int) $arrearsId ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#transitionMessage');
  let leaseMap = {};

  function fact(label, val, isLong) {
    return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function renderRecord(a) {
    const st = String(a.status || 'open').toLowerCase();
    const badgeCls = st === 'complete' ? '' : 'warn';
    const stLabel = st === 'complete' ? 'Completed' : (st.charAt(0).toUpperCase() + st.slice(1));
    const code = a.code || ('ARR-' + String(a.id).padStart(6, '0'));
    const leaseTxt = leaseMap[String(a.lease_id)] || (a.lease_id ? ('#' + a.lease_id) : '');

    $('.ops-heading h1').text(a.name || code);
    document.title = (a.name || code) + ' · KasiEV';
    $('#recordCode').text(code);
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(stLabel);
    $('#editBtn').prop('hidden', st === 'complete');

    $('#coreFacts').html([
      fact('Name', a.name),
      fact('Lease agreement', leaseTxt),
      fact('Overdue installment', a.installment ? ('Installment ' + a.installment.installment_number) : ''),
      fact('Amount (TZS)', a.amount != null ? ('TZS ' + Number(a.amount).toLocaleString()) : ''),
      fact('Due date', a.due_date ? KV.formatDate(String(a.due_date).slice(0, 10)) : ''),
      fact('Contact', a.contact)
    ].join(''));

    $('#extraFacts').html([
      fact('Priority', a.priority || 'Medium'),
      fact('Reminder channel', a.reminder),
      fact('Next contact', a.next_contact ? KV.formatDate(String(a.next_contact).slice(0, 10)) : ''),
      fact('Reason', a.reason, true)
    ].join(''));

    if (a.assignee_name) {
      $('#assigneeSection').removeAttr('hidden');
      $('#assigneeFacts').html(fact('Collector', a.assignee_name));
    } else {
      $('#assigneeSection').attr('hidden', true);
    }
    const $assigneeSelect = $('#arrearsAssignee').empty().append('<option value="">Select a collector</option>');
    (a.eligible_assignees || []).forEach(function (collector) {
      $assigneeSelect.append($('<option>').val(collector.id).text(collector.name));
    });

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
          .then(function (resp) { return resp.blob(); })
          .then(function (blob) {
            const url = URL.createObjectURL(blob);
            const aEl = document.createElement('a');
            aEl.href = url;
            aEl.download = a.attachment.name || 'arrears-attachment';
            aEl.click();
            URL.revokeObjectURL(url);
          });
      });
    } else {
      $('#attachmentList').html('<p class="muted">No attachments</p>');
    }

    const flow = ['open', 'assigned', 'complete'];
    const labels = { open: 'Open', assigned: 'Assigned', complete: 'Completed' };
    const idx = flow.indexOf(st);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = st === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
    }).join(''));

    let btns = '';
    if (st === 'open') {
      btns = '<button type="button" class="light-action decision-primary" data-action="assigned">Assign follow-up</button>'
           + '<button type="button" class="light-action" data-action="complete">Mark complete</button>';
    } else if (st === 'assigned') {
      btns = '<button type="button" class="light-action decision-primary" data-action="complete">Mark complete</button>';
    }
    $('#decisionActions').html(btns);
  }

  function loadRecord() {
    if (!arrearsId) return;
    $.ajax({
      url: apiBase + '/workspace/arrears/' + arrearsId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && res.data) renderRecord(res.data);
    }).fail(function (xhr) {
      $('#recordStatusBadge').text('Error');
      KV.notify(KV.errorMessage(xhr, 'Failed to load arrears record.'), 'warning');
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

    if (action === 'assigned') {
      $('#assigneePicker').removeAttr('hidden');
      if (!$('#arrearsAssignee option').length || $('#arrearsAssignee option').length === 1) {
        $msg.attr('class', 'notice').text('No active collectors are available in this agency.');
      }
      return;
    }

    $.ajax({
      url: apiBase + '/workspace/arrears/' + arrearsId + '/status',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ action: action })
    }).done(function (res) {
      KV.notify(res?.message || 'Arrears status updated.', 'success');
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update arrears status.'));
    });
  });

  $('#confirmAssignment').on('click', function () {
    const assigneeId = $('#arrearsAssignee').val();
    if (!assigneeId) {
      $msg.attr('class', 'notice danger').text('Select a collector to assign this follow-up.');
      return;
    }
    $(this).prop('disabled', true);
    $.ajax({
      url: apiBase + '/workspace/arrears/' + arrearsId + '/status',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ action: 'assigned', assigned_to_user_id: Number(assigneeId) })
    }).done(function (res) {
      $('#assigneePicker').attr('hidden', true);
      KV.notify(res?.message || 'Collector assigned.', 'success');
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not assign collector.'));
    }).always(() => $('#confirmAssignment').prop('disabled', false));
  });

  $('#cancelAssignment').on('click', function () {
    $('#assigneePicker').attr('hidden', true);
    $msg.attr('class', '').text('');
  });

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders,
    data: { only: 'leases' }
  }).done(function (res) {
    (res?.data?.leases || []).forEach(function (l) {
      leaseMap[String(l.id)] = l.lease_number;
    });
  }).always(function () {
    loadRecord();
  });
});
</script>
</body>
</html>
