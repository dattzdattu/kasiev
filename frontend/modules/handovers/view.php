<?php
$base       = '../../';
$handoverId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'handovers';
$crumb      = 'Leasing';
$title      = 'Handover details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($handoverId > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $handoverId . '" hidden>Edit</a>' : '');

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
    <div class="evidence-grid" id="galleryGrid">
      <p class="muted">No photos uploaded</p>
    </div>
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
  const handoverId = <?= (int) $handoverId ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#transitionMessage');

  function fact(label, val, isLong) {
    return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function downloadProtected(url, filename) {
    const apiOrigin = new URL(apiBase, window.location.href);
    const downloadUrl = new URL(url, apiOrigin);
    if (window.location.protocol === 'https:' && downloadUrl.protocol === 'http:' && downloadUrl.host === apiOrigin.host) {
      downloadUrl.protocol = 'https:';
    }

    fetch(downloadUrl.href, { headers: { Authorization: 'Bearer ' + token } })
      .then(function (response) {
        if (!response.ok) throw new Error('The attachment could not be downloaded.');
        return response.blob();
      })
      .then(function (blob) {
        const objUrl = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = objUrl;
        a.download = filename || 'file';
        a.click();
        URL.revokeObjectURL(objUrl);
      })
      .catch(function () {
        $msg.text('The attachment could not be downloaded. Please try again.');
      });
  }

  function renderRecord(h) {
    const status = h.status || 'draft';
    const badgeCls = (status === 'draft' || status === 'ready') ? 'warn' : '';
    const statusTxt = status === 'complete' ? 'Completed' : (status.charAt(0).toUpperCase() + status.slice(1));

    $('.ops-heading h1').text(h.name || h.code || ('Handover #' + h.id));
    document.title = (h.name || h.code) + ' · KasiEV';
    $('#recordCode').text(h.code || ('HD-' + String(h.id).padStart(6, '0')));
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(statusTxt);
    $('#editBtn').prop('hidden', status === 'complete');

    $('#coreFacts').html([
      fact('Lease agreement', h.lease_code),
      fact('Vehicle', h.vehicle),
      fact('Driver', h.driver),
      fact('Date', h.date ? KV.formatDate(String(h.date).slice(0, 10)) : ''),
      fact('Site', h.site),
      fact('Recipient', h.receiver)
    ].join(''));

    $('#extraFacts').html([
      fact('Vehicle condition', h.condition),
      fact('Odometer (km)', h.odometer != null ? Number(h.odometer).toLocaleString() : ''),
      fact('Battery (%)', h.battery != null ? (h.battery + '%') : ''),
      fact('Keys issued', h.keys != null ? String(h.keys) : ''),
      fact('Charger serial', h.charger),
      fact('Checklist', h.checklist, true)
    ].join(''));

    if (h.notes) {
      $('#notesSection').removeAttr('hidden');
      $('#notesText').text(h.notes);
    } else {
      $('#notesSection').attr('hidden', true);
    }

    if (h.attachment && h.attachment.available) {
      $('#attachmentList').html('<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(h.attachment.name || 'Attachment') + ' <span>⇩</span></a>');
      $('#downloadAttachmentBtn').on('click', function (e) {
        e.preventDefault();
        downloadProtected(h.attachment.download_url, h.attachment.name);
      });
    } else {
      $('#attachmentList').html('<p class="muted">No attachments</p>');
    }

    const gallery = h.gallery || [];
    if (gallery.length) {
      $('#galleryGrid').html(gallery.map(function (g, i) {
        return '<figure><figcaption><a href="#" class="gallery-dl" data-url="' + esc(g.download_url) + '" data-name="' + esc(g.name) + '">Photo ' + (i + 1) + ': ' + esc(g.name || 'photo') + ' ⇩</a></figcaption></figure>';
      }).join(''));
      $('.gallery-dl').on('click', function (e) {
        e.preventDefault();
        downloadProtected(this.dataset.url, this.dataset.name);
      });
    } else {
      $('#galleryGrid').html('<p class="muted">No photos uploaded</p>');
    }

    const flow = ['draft', 'ready', 'complete'];
    const labels = { draft: 'Draft', ready: 'Ready', complete: 'Completed' };
    const idx = flow.indexOf(status);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = status === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
    }).join(''));

    let btns = '';
    if (status === 'draft') btns = '<button type="button" class="light-action decision-primary" data-action="ready">Mark ready</button>';
    else if (status === 'ready') btns = '<button type="button" class="light-action decision-primary" data-action="complete">Mark complete</button>';
    $('#decisionActions').html(btns);

    const audit = h.audit || [];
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
    if (!handoverId) return;
    $.ajax({
      url: apiBase + '/workspace/handovers/' + handoverId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && res.data) renderRecord(res.data);
    }).fail(function (xhr) {
      $('#recordStatusBadge').text('Error');
      KV.notify(KV.errorMessage(xhr, 'Failed to load handover record.'), 'warning');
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
      url: apiBase + '/workspace/handovers/' + handoverId + '/status',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ action: action })
    }).done(function (res) {
      KV.notify(res?.message || 'Handover status updated.', 'success');
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update handover status.'));
    });
  });

  loadRecord();
});
</script>
</body>
</html>
