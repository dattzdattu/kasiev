<?php
$base = '../../';
$ticketId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$requestSource = $_GET['source'] ?? '';
$activeTab = $_GET['tab'] ?? 'overview';
$activePage = 'support';
$crumb = 'Administration';
$title = 'Support ticket';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
  . ($ticketId > 0 ? '<a class="primary" id="editBtn" href="new.php?id=' . (int) $ticketId . '">Edit</a>' : '');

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
    <button type="button" role="tab" data-tab="overview"
      class="<?= $activeTab === 'overview' ? 'current' : '' ?>">Overview</button>
    <button type="button" role="tab" data-tab="documents"
      class="<?= $activeTab === 'documents' ? 'current' : '' ?>">Documents and photos</button>
    <button type="button" role="tab" data-tab="workflow"
      class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Approval workflow</button>
    <button type="button" role="tab" data-tab="audit" class="<?= $activeTab === 'audit' ? 'current' : '' ?>">Audit
      history</button>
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
      <p id="transitionMessage" role="alert"></p>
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
          <tr>
            <td colspan="6" class="muted">Loading...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
  $(function () {
    const ticketId = <?= (int) $ticketId ?>;
    const isDriverRequest = <?= json_encode($requestSource === 'driver') ?>;
    const token = KV.getToken();
    const apiBase = KV.apiBase;
    const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
    const esc = KV.escapeHtml;
    const $msg = $('#transitionMessage');
    const labels = { open: 'Open', assigned: 'Assigned', complete: 'Completed' };
    const isDriver = ((KV.getUser() || {}).roleSlug || '') === 'driver';
    const currentUser = KV.getUser() || {};
    const currentRoleSlugs = (currentUser.memberships || []).flatMap(function (membership) {
      return (membership.roles || []).map(function (role) { return role.slug; });
    });
    const supportCanClose = ['superadmin', 'support-officer'].includes(currentUser.roleSlug) || currentRoleSlugs.some(function (slug) {
      return slug === 'superadmin' || slug === 'support-officer';
    });
    let currentTicket = null;
    let assigneeOptions = [];

    function fact(label, val, isLong) {
      return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
    }

    function downloadProtected(url, filename) {
      fetch(url, { headers: { Authorization: 'Bearer ' + token } })
        .then(function (r) {
          if (!r.ok) throw new Error('Download failed');
          return r.blob();
        })
        .then(function (blob) {
          const objUrl = URL.createObjectURL(blob);
          const a = document.createElement('a');
          a.href = objUrl;
          a.download = filename || 'file';
          a.click();
          URL.revokeObjectURL(objUrl);
        })
        .catch(function () { KV.notify('Could not download attachment.', 'warning'); });
    }

    function renderRecord(t) {
      currentTicket = t;
      const status = t.status || 'open';

      $('.ops-heading h1').text(t.name || t.code);
      document.title = (t.name || t.code) + ' · KasiEV';
      $('#recordCode').text(t.code || '—');
      $('#recordStatusBadge')
        .attr('class', 'badge ' + (status === 'complete' ? '' : 'warn'))
        .text(labels[status] || status);
      $('#editBtn').toggle(!isDriver && status !== 'complete');

      $('#coreFacts').html([
        fact('Agency', t.agency || (t.agency_id ? '#' + t.agency_id : '')),
        fact('Category', KV.cleanLabel(t.category)),
        fact('Contact', t.contact),
        fact('Due date', t.due ? KV.formatDate(String(t.due).slice(0, 10)) : '')
      ].join(''));

      $('#extraFacts').html([
        fact('Priority', t.priority),
        fact('Source', t.source),
        fact('Assigned to', t.assignee),
        fact('Resolved date', t.resolvedDate ? KV.formatDate(String(t.resolvedDate).slice(0, 10)) : ''),
        fact('Response', t.response, true)
      ].join(''));

      if (t.notes) {
        $('#notesSection').removeAttr('hidden');
        $('#notesText').text(t.notes);
      } else {
        $('#notesSection').attr('hidden', true);
      }

      if (t.attachment && t.attachment.available) {
        $('#attachmentList').html('<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(t.attachment.name || 'Attachment') + ' <span>⇩</span></a>');
        $('#downloadAttachmentBtn').on('click', function (e) {
          e.preventDefault();
          downloadProtected(t.attachment.download_url, t.attachment.name);
        });
      } else {
        $('#attachmentList').html('<p class="muted">No attachments</p>');
      }

      const flow = ['open', 'assigned', 'complete'];
      const idx = flow.indexOf(status);
      $('#recordProgress').html(flow.map(function (s, i) {
        const cls = status === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
        return '<li class="' + cls + '">' + esc(labels[s]) + '</li>';
      }).join(''));

      let btns = '';
      if (!isDriver) {
        if (status === 'open') {
          btns += '<button type="button" class="light-action decision-primary" data-action="assigned">Assign ticket</button>';
        }
        if (status !== 'complete' && supportCanClose) {
          btns += '<button type="button" class="light-action decision-primary" data-action="complete">Close / Resolve</button>';
        }
      }
      $('#decisionActions').html(btns);

      const audit = t.audit || [];
      $('#auditBody').html(audit.length
        ? audit.map(function (ev) {
          return '<tr>'
            + '<td class="audit-cell">' + esc(KV.formatDateTime(ev.date) || '—') + '</td>'
            + '<td class="audit-cell">' + esc(ev.actor || '—') + '</td>'
            + '<td class="audit-cell">' + esc(KV.humanizeEvent(ev.action) || '—') + '</td>'
            + '<td class="audit-cell">' + esc(KV.cleanLabel(ev.before) || '—') + '</td>'
            + '<td class="audit-cell">' + esc(KV.cleanLabel(ev.after) || '—') + '</td>'
            + '<td class="audit-cell">' + esc(ev.notes || '—') + '</td>'
            + '</tr>';
        }).join('')
        : '<tr><td colspan="6" class="muted">No audit events.</td></tr>');
    }

    function renderDriverRecord(r) {
      const code = r.code || ('SRQ-' + String(r.id).padStart(6, '0'));
      const status = r.status || 'open';
      $('.ops-heading h1').text((r.topic ? r.topic.charAt(0).toUpperCase() + r.topic.slice(1) : 'Support request') + ' · ' + code);
      document.title = code + ' · KasiEV';
      $('#recordCode').text(code);
      $('#recordStatusBadge')
        .attr('class', 'badge ' + (status === 'complete' || status === 'resolved' ? '' : 'warn'))
        .text(status.charAt(0).toUpperCase() + status.slice(1));
      $('#editBtn').hide();

      $('#coreFacts').html([
        fact('Submitted by', r.driver_name),
        fact('Agency', r.agency),
        fact('Type', r.type ? r.type.charAt(0).toUpperCase() + r.type.slice(1) : ''),
        fact('Topic', r.topic ? r.topic.charAt(0).toUpperCase() + r.topic.slice(1) : ''),
        fact('Created', r.created_at ? KV.formatDate(String(r.created_at).slice(0, 10)) : '')
      ].join(''));

      $('#extraFacts').html([
        fact('Location', r.location),
        fact('Incident date & time', r.incident_at ? KV.formatDate(String(r.incident_at).slice(0, 10)) : ''),
        fact('Message', r.message, true)
      ].join(''));

      if (r.has_photo && r.photo_url) {
        $('#attachmentList').html('<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; Photo evidence <span>⇩</span></a>');
        $('#downloadAttachmentBtn').on('click', function (e) {
          e.preventDefault();
          downloadProtected(r.photo_url, code + '-photo');
        });
      } else {
        $('#attachmentList').html('<p class="muted">No attachments</p>');
      }
      $('#decisionActions').html(!isDriver && supportCanClose && status === 'open'
        ? '<button type="button" class="light-action decision-primary" data-action="close-driver">Close request</button>'
        : '');
      $('#recordProgress').html('<li class="current">' + esc(status.charAt(0).toUpperCase() + status.slice(1)) + '</li>');
      $('#auditBody').html('<tr><td colspan="6" class="muted">No audit events.</td></tr>');
    }

    function loadRecord() {
      if (!ticketId) {
        $('#recordStatusBadge').text('Not found');
        return;
      }
      if (isDriver || isDriverRequest) {
        if (isDriverRequest) {
          $.ajax({ url: apiBase + '/workspace/driver-support-requests/' + ticketId, method: 'GET', dataType: 'json', headers: authHeaders })
            .done(function (res) { if (res && res.data) renderDriverRecord(res.data); })
            .fail(function (xhr) { $('#recordStatusBadge').text('Error'); KV.notify(KV.errorMessage(xhr, 'Failed to load support request.'), 'warning'); });
          return;
        }
        $.ajax({
          url: apiBase + '/driver/support-requests',
          method: 'GET',
          dataType: 'json',
          headers: authHeaders
        }).done(function (res) {
          const list = (res && res.data) || [];
          const rec = list.find(function (item) { return Number(item.id) === ticketId; });
          if (rec) renderDriverRecord(rec);
          else $('#recordStatusBadge').text('Not found');
        }).fail(function (xhr) {
          $('#recordStatusBadge').text('Error');
          KV.notify(KV.errorMessage(xhr, 'Failed to load support request.'), 'warning');
        });
        return;
      }
      $.ajax({
        url: apiBase + '/workspace/support/' + ticketId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) renderRecord(res.data);
      }).fail(function (xhr) {
        $('#recordStatusBadge').text('Error');
        KV.notify(KV.errorMessage(xhr, 'Failed to load support ticket.'), 'warning');
      });
    }

    function loadAssignees() {
      if (isDriver) return;
      $.ajax({
        url: apiBase + '/workspace/options',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders,
        data: { only: 'assignees' }
      }).done(function (res) {
        const d = (res && res.data) || {};
        if (Array.isArray(d.assignees)) {
          assigneeOptions = d.assignees;
          return;
        }
      });
    }

    function updateTicketFields(overrides) {
      if (!currentTicket) return $.Deferred().resolve().promise();
      const payload = {
        name: currentTicket.name,
        category_id: Number(currentTicket.category_id),
        contact: currentTicket.contact,
        due: String(currentTicket.due || '').slice(0, 10),
        priority: currentTicket.priority || 'Medium',
        source: currentTicket.source || null,
        assignee: overrides.assignee !== undefined ? overrides.assignee : (currentTicket.assignee || null),
        response: overrides.response !== undefined ? overrides.response : (currentTicket.response || null),
        resolvedDate: currentTicket.resolvedDate ? String(currentTicket.resolvedDate).slice(0, 10) : null,
        notes: currentTicket.notes || null
      };
      return $.ajax({
        url: apiBase + '/workspace/support/' + ticketId,
        method: 'PATCH',
        contentType: 'application/json',
        dataType: 'json',
        headers: authHeaders,
        data: JSON.stringify(payload)
      });
    }

    function postStatus(action, extra) {
      $msg.attr('class', '').text('');
      const patchReq = (extra && (extra.assignee !== undefined || extra.response !== undefined))
        ? updateTicketFields(extra)
        : $.Deferred().resolve().promise();

      patchReq.then(function () {
        return $.ajax({
          url: apiBase + '/workspace/support/' + ticketId + '/status',
          method: 'POST',
          contentType: 'application/json',
          dataType: 'json',
          headers: authHeaders,
          data: JSON.stringify($.extend({ action: action, note: (extra && extra.note) || null }, extra || {}))
        });
      }).done(function (res) {
        KV.notify(res?.message || 'Support ticket status updated.', 'success');
        loadRecord();
      }).fail(function (xhr) {
        $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update status.'));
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
      if (action === 'close-driver') {
        $.ajax({ url: apiBase + '/workspace/driver-support-requests/' + ticketId + '/close', method: 'POST', dataType: 'json', headers: authHeaders })
          .done(function (res) { KV.notify(res?.message || 'Support request closed.', 'success'); loadRecord(); })
          .fail(function (xhr) { $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not close support request.')); });
        return;
      }
      if (!window.Swal) { postStatus(action, {}); return; }

      if (action === 'assigned') {
        const curAssignee = (currentTicket && currentTicket.assignee) || '';
        const opts = ['<option value="">Select assignee</option>'].concat(assigneeOptions.map(function (u) {
          const lbl = u.role ? (u.name + ' · ' + u.role) : u.name;
          const sel = u.name === curAssignee ? ' selected' : '';
          return '<option value="' + esc(u.name) + '"' + sel + '>' + esc(lbl) + '</option>';
        }));
        if (curAssignee && !assigneeOptions.some(function (u) { return u.name === curAssignee; })) {
          opts.push('<option value="' + esc(curAssignee) + '" selected>' + esc(curAssignee) + '</option>');
        }
        Swal.fire({
          title: 'Assign this ticket',
          html: '<div style="text-align:left;display:grid;gap:10px;">'
            + '<label style="font-size:.85rem;font-weight:600;">Assigned to <span style="color:#dc2626">*</span>'
            + '<select id="swalAssignee" class="swal2-select" style="width:100%;margin:4px 0 0;">' + opts.join('') + '</select></label>'
            + '<label style="font-size:.85rem;font-weight:600;">Note (optional)'
            + '<input id="swalNote" class="swal2-input" style="width:100%;margin:4px 0 0;" maxlength="2000" placeholder="Assignment note..."></label>'
            + '</div>',
          showCancelButton: true,
          confirmButtonColor: '#244e77',
          preConfirm: function () {
            const assignee = ($('#swalAssignee').val() || '').trim();
            if (!assignee) {
              Swal.showValidationMessage('Please select an assignee.');
              return false;
            }
            return { assignee: assignee, note: ($('#swalNote').val() || '').trim() };
          }
        }).then(function (r) {
          if (r.isConfirmed && r.value) postStatus(action, r.value);
        });
        return;
      }

      const curResponse = (currentTicket && currentTicket.response) || '';
      Swal.fire({
        title: 'Close and resolve this ticket',
        html: '<div style="text-align:left;display:grid;gap:10px;">'
          + '<label style="font-size:.85rem;font-weight:600;">Response (optional)'
          + '<textarea id="swalResponse" class="swal2-textarea" style="width:100%;margin:4px 0 0;" maxlength="700" placeholder="Resolution response...">' + esc(curResponse) + '</textarea></label>'
          + '<label style="font-size:.85rem;font-weight:600;">Note (optional)'
          + '<input id="swalNote" class="swal2-input" style="width:100%;margin:4px 0 0;" maxlength="2000" placeholder="Audit note..."></label>'
          + '</div>',
        showCancelButton: true,
        confirmButtonColor: '#244e77',
        preConfirm: function () {
          return {
            response: ($('#swalResponse').val() || '').trim(),
            note: ($('#swalNote').val() || '').trim()
          };
        }
      }).then(function (r) {
        if (r.isConfirmed && r.value) postStatus(action, r.value);
      });
    });

    loadAssignees();
    loadRecord();
  });
</script>
</body>

</html>
