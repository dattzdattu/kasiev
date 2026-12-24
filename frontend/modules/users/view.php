<?php
$base = '../../';
$userId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab = $_GET['tab'] ?? 'overview';
$activePage = 'users';
$crumb = 'Administration';
$title = 'User details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
  . ($userId > 0 ? '<a class="primary" href="new.php?id=' . (int) $userId . '">Edit</a>' : '');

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

  <!-- Tab 2: Approval workflow -->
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

  <!-- Tab 3: Audit history -->
  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Actor</th>
            <th>Action</th>
            <th>Notes</th>
          </tr>
        </thead>
        <tbody id="auditBody">
          <tr>
            <td colspan="4" class="muted">Loading...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
  $(function () {
    const userId = <?= (int) $userId ?>;
    const apiBase = KV.apiBase;
    const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + KV.getToken() };
    const esc = KV.escapeHtml;
    const $msg = $('#transitionMessage');
    let roleLabels = {};

    function fact(label, val, isLong) {
      return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
    }

    function badgeClassFor(status) {
      if (status === 'draft') return 'warn';
      if (status === 'disabled') return 'fail';
      return '';
    }

    function cap(s) { return s ? s.charAt(0).toUpperCase() + s.slice(1) : ''; }

    function renderRecord(u) {
      const status = u.status || 'draft';
      const roleText = roleLabels[u.role] || KV.cleanLabel(u.role);

      $('.ops-heading h1').text(u.name || u.code);
      document.title = (u.name || u.code) + ' · KasiEV';
      $('#recordCode').text('Employee ID: ' + (u.employeeId || '—'));
      $('#recordStatusBadge').attr('class', 'badge ' + badgeClassFor(status)).text(cap(status));

      $('#coreFacts').html([
        fact('Name', u.name),
        fact('Email', u.email),
        fact('Role', roleText),
        fact('Region', u.region),
        fact('Contact', u.contact)
      ].join(''));

      $('#extraFacts').html([
        fact('First name', u.firstName),
        fact('Last name', u.lastName),
        fact('Employee ID', u.employeeId),
        fact('Organisation', u.agency || u.organization),
        fact('Department', u.department),
        fact('Job title', u.jobTitle),
        fact('Branch', u.branch),
        fact('Manager', u.manager),
        fact('Time zone', u.timezone),
        fact('Preferred language', u.preferredLanguage),
        fact('Two-factor status', u.mfa),
        fact('Last sign-in', u.lastLogin ? KV.formatDate(u.lastLogin) : ''),
        fact('Account locked', u.locked),
        fact('Start date', u.startDate ? KV.formatDate(u.startDate) : '')
      ].join(''));

      if (u.notes) {
        $('#notesSection').removeAttr('hidden');
        $('#notesText').text(u.notes);
      } else {
        $('#notesSection').attr('hidden', true);
      }

      // Status flow
      const flow = ['draft', 'active', 'disabled'];
      const idx = flow.indexOf(status);
      $('#recordProgress').html(flow.map(function (s, i) {
        const cls = status === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
        return '<li class="' + cls + '">' + esc(cap(s)) + '</li>';
      }).join(''));

      $('#decisionActions').html(status === 'active'
        ? '<button type="button" class="light-action" data-action="disabled">Disable account</button>'
        : '<button type="button" class="light-action decision-primary" data-action="active">Activate account</button>');

      const audit = u.audit || [];
      $('#auditBody').html(audit.length
        ? audit.map(function (ev) {
          const when = KV.formatDateTime(ev.date);
          return '<tr>'
            + '<td class="audit-cell">' + esc(when || '—') + '</td>'
            + '<td class="audit-cell">' + esc(ev.actor || '—') + '</td>'
            + '<td class="audit-cell">' + esc(KV.humanizeEvent(ev.action) || '—') + '</td>'
            + '<td class="audit-cell">' + esc(ev.notes || '—') + '</td>'
            + '</tr>';
        }).join('')
        : '<tr><td colspan="4" class="muted">No audit events.</td></tr>');
    }

    function loadRecord() {
      if (!userId) {
        $('#recordStatusBadge').text('Not found');
        return;
      }
      $.ajax({
        url: apiBase + '/workspace/users/' + userId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) renderRecord(res.data);
      }).fail(function (xhr) {
        $('#recordStatusBadge').text('Error');
        KV.notify(KV.errorMessage(xhr, 'Failed to load user record.'), 'warning');
      });
    }

    function postStatus(action, note) {
      $msg.attr('class', '').text('');
      $.ajax({
        url: apiBase + '/workspace/users/' + userId + '/status',
        method: 'POST',
        contentType: 'application/json',
        dataType: 'json',
        headers: authHeaders,
        data: JSON.stringify({ action: action, note: note || null })
      }).done(function (res) {
        KV.notify(res?.message || 'User status updated.', 'success');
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
      if (!window.Swal) { postStatus(action, ''); return; }
      Swal.fire({
        title: action === 'active' ? 'Activate this account?' : 'Disable this account?',
        input: 'text',
        inputPlaceholder: 'Note (optional)',
        inputAttributes: { maxlength: 700 },
        showCancelButton: true,
        confirmButtonColor: '#244e77'
      }).then(function (r) {
        if (r.isConfirmed) postStatus(action, r.value);
      });
    });

    // Load role labels, then the record
    $.ajax({
      url: apiBase + '/workspace/users/options',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      ((res && res.data && res.data.roles) || []).forEach(function (r) { roleLabels[r.slug] = KV.cleanLabel(r.name); });
    }).always(loadRecord);
  });
</script>
</body>

</html>
