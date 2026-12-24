<?php
$base             = '../../';
$reconciliationId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab        = $_GET['tab'] ?? 'overview';
$activePage       = 'reconciliation';
$crumb            = 'Finance';
$title            = 'Reconciliation details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($reconciliationId > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $reconciliationId . '" hidden>Edit</a>' : '');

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
          <label class="span">Notes / Reason (optional for matched, recommended for exception)
            <textarea id="reviewNote" rows="2" maxlength="2000" placeholder="Enter reconciliation note..."></textarea>
          </label>
        </div>
        <p id="transitionMessage" role="alert"></p>
      </div>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Before</th><th>After</th><th>Notes</th></tr></thead>
        <tbody id="auditBody">
          <tr><td colspan="6" class="muted">Loading audit history...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const recId = <?= (int) $reconciliationId ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#transitionMessage');

  function fact(label, val, isLong) {
    return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function renderRecord(r) {
    const st = String(r.status || 'review').toLowerCase();
    const badgeCls = st === 'review' ? 'warn' : (st === 'exception' ? 'fail' : '');
    const stLabel = st === 'review' ? 'In review' : (st.charAt(0).toUpperCase() + st.slice(1));
    const code = r.code || ('REC-' + String(r.id).padStart(6, '0'));

    $('.ops-heading h1').text(r.name || code);
    document.title = (r.name || code) + ' · KasiEV';
    $('#recordCode').text(code);
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(stLabel);
    $('#editBtn').prop('hidden', st === 'matched');

    $('#coreFacts').html([
      fact('Name', r.name),
      fact('Payment', r.pay_code || (r.payment_id ? ('PAY-' + String(r.payment_id).padStart(6, '0')) : '')),
      fact('Statement reference', r.statement_reference || r.statement),
      fact('Settlement date', (r.settlementDate || r.settlement_date) ? KV.formatDate(String(r.settlementDate || r.settlement_date).slice(0, 10)) : ''),
      fact('Payment channel', r.channel || r.payment_channel),
      fact('Method', r.method || r.payment_method),
      fact('External reference', r.reference || r.external_reference),
      fact('Date', r.date ? KV.formatDate(String(r.date).slice(0, 10)) : '')
    ].join(''));

    $('#extraFacts').html([
      fact('Amount (TZS)', r.amount != null ? ('TZS ' + Number(r.amount).toLocaleString()) : ''),
      fact('Fee (TZS)', r.fee != null ? ('TZS ' + Number(r.fee).toLocaleString()) : ''),
      fact('Variance (TZS)', r.variance != null ? ('TZS ' + Number(r.variance).toLocaleString()) : ''),
      fact('Region', r.region)
    ].join(''));

    if (r.notes) {
      $('#notesSection').removeAttr('hidden');
      $('#notesText').text(r.notes);
    } else {
      $('#notesSection').attr('hidden', true);
    }

    if (r.attachment && r.attachment.available) {
      $('#attachmentList').html('<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(r.attachment.name || 'Attachment') + ' <span>⇩</span></a>');
      $('#downloadAttachmentBtn').on('click', function (e) {
        e.preventDefault();
        fetch(r.attachment.download_url, { headers: { Authorization: 'Bearer ' + token } })
          .then(function (resp) { return resp.blob(); })
          .then(function (blob) {
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = r.attachment.name || 'reconciliation-attachment';
            a.click();
            URL.revokeObjectURL(url);
          });
      });
    } else {
      $('#attachmentList').html('<p class="muted">No attachments</p>');
    }

    const flow = st === 'exception' ? ['review', 'exception'] : ['review', 'matched'];
    const labels = { review: 'In review', matched: 'Matched', exception: 'Exception' };
    const idx = flow.indexOf(st);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = st === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
    }).join(''));

    let btns = '';
    if (st !== 'matched') {
      btns = '<button type="button" class="light-action decision-primary" data-action="matched">Mark matched</button>';
      if (st !== 'exception') {
        btns += '<button type="button" class="light-action" data-action="exception">Flag exception</button>';
      }
      $('#decision-inline').removeAttr('hidden');
    } else {
      $('#decision-inline').attr('hidden', true);
    }
    $('#decisionActions').html(btns);

    const audit = r.audit || [];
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
      : '<tr><td colspan="6" class="muted">No audit events recorded.</td></tr>');
  }

  function loadRecord() {
    if (!recId) return;
    $.ajax({
      url: apiBase + '/workspace/reconciliation/' + recId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && res.data) renderRecord(res.data);
    }).fail(function (xhr) {
      $('#recordStatusBadge').text('Error');
      KV.notify(KV.errorMessage(xhr, 'Failed to load reconciliation record.'), 'warning');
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

    $.ajax({
      url: apiBase + '/workspace/reconciliation/' + recId + '/status',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify(note ? { action: action, note: note } : { action: action })
    }).done(function (res) {
      KV.notify(res?.message || 'Reconciliation status updated.', 'success');
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update reconciliation status.'));
    });
  });

  loadRecord();
});
</script>
</body>
</html>
