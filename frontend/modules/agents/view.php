<?php
$base       = '../../';
$id         = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$recordType = $_GET['recordType'] ?? 'agency';
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'agents';
$crumb      = 'Commercial';
$title      = 'Agent details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($recordType === 'agency' && $id > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $id . '&recordType=agency">Edit</a>' : '');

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

  <!-- Tab 1: Overview -->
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

      <div id="decision-inline">
        <div class="fields" style="margin-top:12px;">
          <label class="span">Notes / Reason (required when rejecting)
            <textarea id="reviewNote" rows="2" maxlength="700" placeholder="Enter verification note or rejection reason..."></textarea>
          </label>
        </div>
        <p id="transitionMessage" role="alert"></p>
      </div>
    </section>
  </div>

  <!-- Tab 4: Audit history -->
  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Actor</th>
            <th>Action</th>
            <th>Before</th>
            <th>After</th>
            <th>Notes</th>
          </tr>
        </thead>
        <tbody id="auditBody">
          <tr><td colspan="6" class="muted">Audit events are recorded on transitions.</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const recordId = <?= (int) $id ?>;
  const recordType = <?= json_encode($recordType) ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#transitionMessage');

  function fact(label, val, isLong) {
    return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function renderRecord(raw) {
    const isApp = recordType === 'application';
    const d = isApp ? (raw.details || {}) : raw;

    const code = (isApp ? 'APP-' : 'AGT-') + String(raw.id).padStart(3, '0');
    const name = d.name || 'Agent #' + raw.id;
    const status = raw.status || 'active';

    $('.ops-heading h1').text(name);
    document.title = name + ' · KasiEV';
    $('#recordCode').text(code);

    const badgeCls = (status === 'review' || status === 'draft') ? 'warn' : ((status === 'suspended' || status === 'rejected') ? 'fail' : '');
    const statusTxt = status === 'review' ? 'In review' : (status.charAt(0).toUpperCase() + status.slice(1));
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(statusTxt);

    $('#coreFacts').html([
      fact('Name', d.name),
      fact('Business structure', isApp ? d.businessType : d.business_type),
      fact('Business registry', isApp ? d.registrationAuthority : d.registration_authority),
      fact('Business registration', isApp ? d.businessId : d.business_id),
      fact('Tax ID', isApp ? d.taxId : d.tax_id),
      fact('Business permit reference', isApp ? d.permitRef : d.permit_reference),
      fact('Permit expiry', KV.formatDate(isApp ? d.permitExpiry : d.permit_expiry)),
      fact('Contact person', isApp ? d.contactName : d.contact_name),
      fact('Licence / ID', isApp ? d.license : d.license_number)
    ].join(''));

    $('#extraFacts').html([
      fact('Region', isApp ? d.region : (d.region ? d.region.name : '')),
      fact('District', d.district),
      fact('Ward', d.ward),
      fact('Address', d.address, true),
      fact('Contact', isApp ? d.contact : d.phone),
      fact('Email', d.email),
      fact('Onboarding date', KV.formatDate(isApp ? d.onboardingDate : d.onboarding_date)),
      fact('Risk', isApp ? d.risk : d.risk_level),
      fact('Rating', d.rating != null ? String(d.rating) : '')
    ].join(''));

    if (d.notes) {
      $('#notesSection').removeAttr('hidden');
      $('#notesText').text(d.notes);
    } else {
      $('#notesSection').attr('hidden', true);
    }

    if (raw.attachment && raw.attachment.available) {
      $('#attachmentList').html(
        '<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(raw.attachment.name || 'Attachment') + ' <span>⇩</span></a>'
      );
      $('#downloadAttachmentBtn').on('click', function (e) {
        e.preventDefault();
        fetch(raw.attachment.download_url, { headers: { Authorization: 'Bearer ' + KV.getToken() } })
          .then(function (r) { return r.blob(); })
          .then(function (blob) {
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = raw.attachment.name || 'attachment';
            a.click();
            URL.revokeObjectURL(url);
          });
      });
    }

    const flow = ['draft', 'review', 'active'];
    const labels = { draft: 'Draft', review: 'In review', active: 'Active' };
    const normStatus = status === 'approved' ? 'active' : status;
    const idx = flow.indexOf(normStatus);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = normStatus === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
    }).join(''));

    let btns = '';
    if (isApp && status === 'review') {
      btns = '<button type="button" class="light-action decision-primary" data-action="approve">Approve</button>'
           + '<button type="button" class="light-action" data-action="reject">Reject</button>';
    } else if (!isApp && status === 'active') {
      btns = '<button type="button" class="light-action" data-action="suspended">Suspend</button>';
    } else if (!isApp && status !== 'active') {
      btns = '<button type="button" class="light-action decision-primary" data-action="active">Activate</button>';
    }
    $('#decisionActions').html(btns);
  }

  function loadRecord() {
    if (!recordId) return;
    const url = apiBase + (recordType === 'application' ? '/agent-applications/' : '/agencies/') + recordId;
    $.ajax({
      url: url,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && res.data) {
        renderRecord(res.data);
        loadAuditHistory();
      }
    }).fail(function (xhr) {
      KV.notify(KV.errorMessage(xhr, 'Failed to load agent record.'), 'warning');
    });
  }

  function loadAuditHistory() {
    $('#auditBody').html('<tr><td colspan="6" class="muted">Loading audit history...</td></tr>');
    $.ajax({
      url: apiBase + (recordType === 'application'
        ? '/agent-applications/' + recordId + '/audit'
        : '/agencies/' + recordId + '/audit'),
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const events = res?.data || [];
      if (!events.length) {
        $('#auditBody').html('<tr><td colspan="6" class="muted">No audit events have been recorded yet.</td></tr>');
        return;
      }

      $('#auditBody').html(events.map(function (event) {
        const eventDate = event.date ? new Date(event.date) : null;
        const formattedDate = eventDate && !Number.isNaN(eventDate.getTime()) ? eventDate.toLocaleString() : '—';
        return '<tr>'
          + '<td>' + esc(formattedDate) + '</td>'
          + '<td>' + esc(event.actor || '—') + '</td>'
          + '<td>' + esc(event.action || '—') + '</td>'
          + '<td>' + esc(event.before || '—') + '</td>'
          + '<td>' + esc(event.after || '—') + '</td>'
          + '<td>' + esc(event.notes || '—') + '</td>'
          + '</tr>';
      }).join(''));
    }).fail(function () {
      $('#auditBody').html('<tr><td colspan="6" class="muted">Could not load audit history.</td></tr>');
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
      $msg.attr('class', 'notice danger').text('Rejection reason is required (minimum 3 characters).');
      $('#reviewNote').focus();
      return;
    }

    let ajaxOpts;
    if (recordType === 'application') {
      ajaxOpts = {
        url: apiBase + '/agent-applications/' + recordId + '/' + action,
        method: 'POST',
        contentType: 'application/json',
        dataType: 'json',
        headers: authHeaders,
        data: JSON.stringify(action === 'reject' ? { review_note: note } : {})
      };
    } else {
      ajaxOpts = {
        url: apiBase + '/agencies/' + recordId + '/status',
        method: 'PATCH',
        contentType: 'application/json',
        dataType: 'json',
        headers: authHeaders,
        data: JSON.stringify({ status: action })
      };
    }

    $.ajax(ajaxOpts).done(function (res) {
      KV.notify(res?.message || 'Status updated successfully.', 'success');
      if (recordType === 'application' && action === 'approve' && res?.data?.agency_id) {
        location.href = 'view.php?id=' + res.data.agency_id + '&recordType=agency';
      } else {
        loadRecord();
      }
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update status.'));
    });
  });

  loadRecord();
});
</script>
</body>
</html>
