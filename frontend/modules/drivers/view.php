<?php
$base       = '../../';
$driverId   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$recordType = $_GET['recordType'] ?? 'driver';
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'drivers';
$crumb      = 'Leasing';
$title      = 'Driver details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($recordType === 'driver' && $driverId > 0 ? '<a class="light-action" id="createLeaseBtn" href="../agreements/new.php?driver_id=' . (int) $driverId . '" hidden>＋ Create lease agreement</a>' : '')
    . ($recordType === 'driver' && $driverId > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $driverId . '&recordType=driver">Edit</a>' : '');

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

      <div id="decision-inline" hidden>
        <div class="fields" style="margin-top:12px;">
          <label class="span">Notes / Reason (required when rejecting)
            <textarea id="reviewNote" rows="2" maxlength="700" placeholder="Enter verification note or rejection reason..."></textarea>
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
  const driverId = <?= (int) $driverId ?>;
  const recordType = <?= json_encode($recordType) ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#transitionMessage');
  const regionsById = {};

  $.ajax({
    url: apiBase + '/regions',
    method: 'GET',
    dataType: 'json',
    headers: { Accept: 'application/json' }
  }).done(function (res) {
    (res?.data || []).forEach(function (r) { regionsById[String(r.id)] = r.name; });
  }).always(function () {
    loadRecord();
  });

  function fact(label, val, isLong) {
    return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function renderRecord(raw) {
    const isApp = recordType === 'application';
    const d = isApp ? (raw.details || {}) : raw;
    const code = raw.code || ((isApp ? 'DRA-' : 'DRV-') + String(raw.id).padStart(6, '0'));
    const status = raw.status || 'active';
    const normStatus = status === 'active' ? 'approved' : status;
    const badgeCls = (normStatus === 'review' || normStatus === 'draft' || normStatus === 'invited') ? 'warn' : (normStatus === 'rejected' ? 'fail' : '');
    const statusTxt = normStatus === 'review' ? 'In review' : (normStatus === 'invited' ? 'Invited' : (normStatus.charAt(0).toUpperCase() + normStatus.slice(1)));

    $('.ops-heading h1').text(d.name || code);
    document.title = (d.name || code) + ' · KasiEV';
    $('#recordCode').text(code);
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(statusTxt);
    $('#createLeaseBtn').prop('hidden', isApp || normStatus !== 'approved');

    $('#coreFacts').html([
      fact('Name', d.name),
      fact('Sponsor Agent', isApp ? raw.agency : (d.agency ? d.agency.name : '')),
      fact('Identity evidence reviewed', d.identity_type),
      fact('Licence / ID', d.license_number),
      fact('Driving licence class', d.licence_class),
      fact('Licence expiry', d.license_expires_at ? KV.formatDate(d.license_expires_at) : ''),
      fact('Verification result', d.verification_status ? (d.verification_status.charAt(0).toUpperCase() + d.verification_status.slice(1)) : ''),
      fact('Intended operating use', d.operating_use),
      fact('Operating permit reference', d.operator_permit),
      fact('Permit expiry', d.permit_expiry ? KV.formatDate(d.permit_expiry) : '')
    ].join(''));

    $('#extraFacts').html([
      fact('Region', isApp ? (d.region_id ? (regionsById[String(d.region_id)] || '') : '') : (d.region ? d.region.name : '')),
      fact('District', d.district),
      fact('Ward', d.ward),
      fact('Address', d.address, true),
      fact('Contact', d.contact),
      fact('Email', d.email),
      fact('Date of birth', d.date_of_birth ? KV.formatDate(d.date_of_birth) : ''),
      fact('Gender', d.gender ? (d.gender.charAt(0).toUpperCase() + d.gender.slice(1)) : ''),
      fact('Emergency contact name', d.emergency_contact_name),
      fact('Emergency contact phone', d.emergency_contact_phone),
      fact('Driving since', d.driving_since ? KV.formatDate(d.driving_since) : ''),
      fact('Risk', d.risk_level)
    ].join(''));

    if (d.notes) {
      $('#notesSection').removeAttr('hidden');
      $('#notesText').text(d.notes);
    } else {
      $('#notesSection').attr('hidden', true);
    }

    const doc = isApp ? raw.attachment : raw.license_document;
    if (doc && doc.available) {
      $('#attachmentList').html('<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(doc.name || 'Attachment') + ' <span>⇩</span></a>');
      $('#downloadAttachmentBtn').on('click', function (e) {
        e.preventDefault();
        fetch(doc.download_url, { headers: { Authorization: 'Bearer ' + token } })
          .then(function (r) { return r.blob(); })
          .then(function (blob) {
            const objUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = objUrl;
            a.download = doc.name || 'driver-document';
            a.click();
            URL.revokeObjectURL(objUrl);
          });
      });
    } else {
      $('#attachmentList').html('<p class="muted">No attachments</p>');
    }

    const flow = normStatus === 'invited' ? ['invited', 'approved'] : ['draft', 'review', 'approved'];
    const labels = { draft: 'Draft', invited: 'Invited (awaiting claim)', review: 'In review', approved: 'Approved' };
    const idx = flow.indexOf(normStatus);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = normStatus === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
    }).join(''));

    let btns = '';
    if (isApp && normStatus === 'review') {
      btns = '<button type="button" class="light-action decision-primary" data-action="approve">Approve</button>'
           + '<button type="button" class="light-action" data-action="reject">Reject</button>';
      $('#decision-inline').removeAttr('hidden');
    } else if (isApp && (normStatus === 'draft' || normStatus === 'rejected')) {
      btns = '<button type="button" class="light-action decision-primary" data-action="review">Submit for review</button>';
      $('#decision-inline').attr('hidden', true);
    } else {
      $('#decision-inline').attr('hidden', true);
    }
    $('#decisionActions').html(btns);
    if (isApp && normStatus === 'invited' && !$msg.text()) {
      $msg.attr('class', 'notice').text('Invitation sent. Waiting for the driver to claim their enrollment code.');
    }
  }

  function loadRecord() {
    if (!driverId) return;
    $.ajax({
      url: apiBase + '/workspace/drivers/' + driverId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: { record_type: recordType }
    }).done(function (res) {
      if (res && res.data) renderRecord(res.data);
    }).fail(function (xhr) {
      $('#recordStatusBadge').text('Error');
      KV.notify(KV.errorMessage(xhr, 'Failed to load driver record.'), 'warning');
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
    $('#reviewNote').prop('required', action === 'reject');
    $msg.attr('class', '').text('');

    if (action === 'reject' && note.length < 3) {
      $msg.attr('class', 'notice danger').text('Rejection reason is required (minimum 3 characters).');
      $('#reviewNote').focus();
      return;
    }

    $.ajax({
      url: apiBase + '/workspace/drivers/' + driverId + '/status',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify(note ? { action: action, note: note, review_note: note } : { action: action })
    }).done(function (res) {
      KV.notify(res?.message || 'Driver application updated.', 'success');
      if (action === 'approve' && res && res.enrollment_code) {
        const code = String(res.enrollment_code);
        const siteBase = (KV.config && KV.config.siteUrl) ? String(KV.config.siteUrl).replace(/\/+$/, '') : (location.origin + '/kasiev');
        const enrollUrl = siteBase + '/driver-enrollment.php?code=' + encodeURIComponent(code);
        const instructions = res.email_sent
          ? 'The approval email was sent. If the driver cannot find it, share this one-time enrollment code or link with them:'
          : 'The approval email could not be sent. Share this one-time enrollment code or link with the driver:';
        $msg.attr('class', 'notice').html(
          '<strong>Application approved.</strong> ' + instructions + '<br>'
          + '<code style="display:inline-block;margin:8px 8px 0 0;word-break:break-all;">' + esc(code) + '</code>'
          + '<button type="button" class="light-action" id="copyApprovalCodeBtn">Copy code</button> '
          + '<button type="button" class="light-action" id="copyEnrollmentLinkBtn">Copy enrollment link</button>'
        );
        $('#copyApprovalCodeBtn').on('click', function () {
          navigator.clipboard?.writeText(code);
          KV.notify('Enrollment code copied.', 'success');
        });
        $('#copyEnrollmentLinkBtn').on('click', function () {
          navigator.clipboard?.writeText(enrollUrl);
          KV.notify('Enrollment link copied.', 'success');
        });
      }
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update application.'));
    });
  });
});
</script>
</body>
</html>
