<?php
$base = '../../';
$auditId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activePage = 'audit';
$crumb = 'Administration';
$title = 'Audit event';
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong id="recordCode">—</strong> ·
      <span class="badge" id="recordStatusBadge">Loading...</span>
    </div>
  </div>

  <section class="record-section">
    <h2>Core details</h2>
    <dl class="record-facts" id="coreFacts"></dl>
  </section>

  <section class="record-section" style="margin-top:18px;" id="notesSection" hidden>
    <h2>Notes / Reason</h2>
    <p class="record-notes" id="notesText"></p>
  </section>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
  $(function () {
    const auditId = <?= (int) $auditId ?>;
    const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + KV.getToken() };
    const esc = KV.escapeHtml;

    function fact(label, val) {
      return '<div><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
    }

    function renderRecord(ev) {
      const status = ev.status || 'completed';

      $('.ops-heading h1').text(ev.name || ev.code);
      document.title = (ev.name || ev.code) + ' · KasiEV';
      $('#recordCode').text(ev.code || '—');
      $('#recordStatusBadge')
        .attr('class', 'badge ' + (status === 'rejected' ? 'fail' : ''))
        .text(status.charAt(0).toUpperCase() + status.slice(1));

      $('#coreFacts').html([
        fact('Name', ev.name),
        fact('Role', KV.cleanLabel(ev.role)),
        fact('External reference', ev.reference),
        fact('Date', KV.formatDateTime(ev.date)),
        fact('Action', KV.humanizeEvent(ev.action)),
        fact('Actor', ev.actor),
        fact('Actor email', ev.actor_email),
        fact('Agency', ev.agency),
        fact('Record type', KV.humanizeEvent(ev.entity)),
        fact('Record ID', ev.subject_id != null ? String(ev.subject_id) : ''),
        fact('Before', ev.before),
        fact('After', ev.after),
        fact('IP address', ev.ip_address)
      ].join(''));

      if (ev.notes) {
        $('#notesSection').removeAttr('hidden');
        $('#notesText').text(ev.notes);
      }
    }

    if (!auditId) {
      $('#recordStatusBadge').text('Not found');
      return;
    }

    $.ajax({
      url: KV.apiBase + '/admin/audit-events/' + auditId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && res.data) renderRecord(res.data);
    }).fail(function (xhr) {
      $('#recordStatusBadge').text('Error');
      KV.notify(KV.errorMessage(xhr, 'Failed to load audit event.'), 'warning');
    });
  });
</script>
</body>

</html>
