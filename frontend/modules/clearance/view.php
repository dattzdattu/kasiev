<?php
$base        = '../../';
$clearanceId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab   = $_GET['tab'] ?? 'overview';
$activePage  = 'clearance';
$crumb       = 'Leasing';
$title       = 'Clearance details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($clearanceId > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $clearanceId . '" hidden>Edit</a>' : '');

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
    <button type="button" role="tab" data-tab="audit" class="<?= $activeTab === 'audit' ? 'current' : '' ?>">Audit history</button>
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

  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Before</th><th>After</th><th>Notes</th></tr></thead>
        <tbody id="auditBody">
          <tr><td colspan="6" class="muted">Loading...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const clearanceId = <?= (int) $clearanceId ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#transitionMessage');

  function fact(label, val, isLong) {
    return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function renderRecord(c) {
    const status = c.status || 'review';
    const badgeCls = status === 'review' ? 'warn' : '';
    const statusTxt = status === 'review' ? 'In review' : (status === 'complete' ? 'Completed' : (status.charAt(0).toUpperCase() + status.slice(1)));

    $('.ops-heading h1').text(c.name || c.code || ('Clearance #' + c.id));
    document.title = (c.name || c.code) + ' · KasiEV';
    $('#recordCode').text(c.code || ('CLR-' + String(c.id).padStart(6, '0')));
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(statusTxt);
    $('#editBtn').prop('hidden', status !== 'review');

    $('#coreFacts').html([
      fact('Lease agreement', c.lease_code),
      fact('Vehicle', c.vehicle),
      fact('Driver', c.driver),
      fact('Date', c.date ? KV.formatDate(String(c.date).slice(0, 10)) : ''),
      fact('Transfer date', c.transfer_date ? KV.formatDate(String(c.transfer_date).slice(0, 10)) : '')
    ].join(''));

    $('#extraFacts').html([
      fact('Amount (TZS)', c.amount != null ? ('TZS ' + Number(c.amount).toLocaleString()) : ''),
      fact('Issuing authority', c.authority),
      fact('Certificate reference', c.certificate),
      fact('Checklist', c.checklist, true)
    ].join(''));

    if (c.notes) {
      $('#notesSection').removeAttr('hidden');
      $('#notesText').text(c.notes);
    } else {
      $('#notesSection').attr('hidden', true);
    }

    if (c.attachment && c.attachment.available) {
      $('#attachmentList').html('<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(c.attachment.name || 'Attachment') + ' <span>⇩</span></a>');
      $('#downloadAttachmentBtn').on('click', function (e) {
        e.preventDefault();
        fetch(c.attachment.download_url, { headers: { Authorization: 'Bearer ' + token } })
          .then(function (r) { return r.blob(); })
          .then(function (blob) {
            const objUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = objUrl;
            a.download = c.attachment.name || 'clearance-attachment';
            a.click();
            URL.revokeObjectURL(objUrl);
          });
      });
    } else {
      $('#attachmentList').html('<p class="muted">No attachments</p>');
    }

    const flow = ['review', 'approved', 'complete'];
    const labels = { review: 'In review', approved: 'Approved', complete: 'Completed' };
    const idx = flow.indexOf(status);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = status === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
    }).join(''));

    let btns = '';
    if (status === 'review') btns = '<button type="button" class="light-action decision-primary" data-action="approved">Approve</button>';
    else if (status === 'approved') btns = '<button type="button" class="light-action decision-primary" data-action="complete">Mark completed</button>';
    $('#decisionActions').html(btns);

    const audit = c.audit || [];
    $('#auditBody').html(audit.length
      ? audit.map(function (ev) {
          return '<tr>'
            + '<td class="audit-cell">' + esc(KV.formatDateTime(ev.date) || '—') + '</td>'
            + '<td class="audit-cell">' + esc(ev.actor || '—') + '</td>'
            + '<td class="audit-cell">' + esc(KV.humanizeEvent(ev.action) || '—') + '</td>'
            + '<td class="audit-cell">' + esc(ev.before || '—') + '</td>'
            + '<td class="audit-cell">' + esc(ev.after || '—') + '</td>'
            + '<td class="audit-cell">' + esc(ev.notes || '—') + '</td>'
            + '</tr>';
        }).join('')
      : '<tr><td colspan="6" class="muted">No audit events.</td></tr>');
  }

  function loadRecord() {
    if (!clearanceId) return;
    $.ajax({
      url: apiBase + '/workspace/clearance/' + clearanceId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && res.data) renderRecord(res.data);
    }).fail(function (xhr) {
      $('#recordStatusBadge').text('Error');
      KV.notify(KV.errorMessage(xhr, 'Failed to load clearance record.'), 'warning');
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
      url: apiBase + '/workspace/clearance/' + clearanceId + '/status',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ action: action })
    }).done(function (res) {
      KV.notify(res?.message || 'Clearance status updated.', 'success');
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update clearance status.'));
    });
  });

  loadRecord();
});
</script>
</body>
</html>
