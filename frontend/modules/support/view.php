<?php
$base       = '../../';
$ticketId   = isset($_GET['id']) ? (int) $_GET['id'] : 2;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'support';
$crumb      = 'Administration';

$tickets = [
    2 => [
        'id'           => 2,
        'code'         => 'SUP-002',
        'name'         => 'Dattaraj · Vehicle breakdown incident',
        'category'     => 'Breakdown',
        'contact'      => '+255700123456',
        'due'          => '2026-12-15',
        'priority'     => 'Critical',
        'source'       => 'Driver app',
        'assignee'     => 'Fleet Supervisor',
        'response'     => 'Dispatching nearest workshop technician.',
        'resolvedDate' => '—',
        'status'       => 'open',
        'notes'        => 'The vehicle stopped while I was driving in Dar es Salaam.',
        'audit'        => [
            ['date' => '2026-12-10 04:25', 'actor' => 'Dattaraj', 'action' => 'support.incident_opened', 'before' => '—', 'after' => 'Open', 'notes' => 'Submitted via Driver App'],
        ],
    ],
];

$ticketRecord = $tickets[$ticketId] ?? $tickets[2];
$title        = $ticketRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $ticketRecord['id'] . '">Edit</a>';

$flow = ['open', 'assigned', 'complete'];
$flowLabels = ['open' => 'Open', 'assigned' => 'Assigned', 'complete' => 'Completed'];
$currentIdx = array_search($ticketRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($ticketRecord['code']) ?></strong> ·
      <span class="badge <?= in_array($ticketRecord['status'], ['open', 'assigned'], true) ? 'warn' : '' ?>" id="recordStatusBadge">
        <?= htmlspecialchars($flowLabels[$ticketRecord['status']] ?? ucfirst($ticketRecord['status'])) ?>
      </span>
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
      <dl class="record-facts">
        <div><dt>Category</dt><dd><?= htmlspecialchars($ticketRecord['category']) ?></dd></div>
        <div><dt>Contact</dt><dd><?= htmlspecialchars($ticketRecord['contact']) ?></dd></div>
        <div><dt>Due date</dt><dd><?= htmlspecialchars($ticketRecord['due']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>Priority</dt><dd><?= htmlspecialchars($ticketRecord['priority']) ?></dd></div>
        <div><dt>Source</dt><dd><?= htmlspecialchars($ticketRecord['source']) ?></dd></div>
        <div><dt>Assigned to</dt><dd><?= htmlspecialchars($ticketRecord['assignee']) ?></dd></div>
        <div><dt>Resolved date</dt><dd><?= htmlspecialchars($ticketRecord['resolvedDate']) ?></dd></div>
        <div class="long-fact"><dt>Response</dt><dd><?= htmlspecialchars($ticketRecord['response']) ?></dd></div>
      </dl>
    </section>

    <?php if (!empty($ticketRecord['notes'])): ?>
      <section class="record-section" style="margin-top:18px;">
        <h2>Notes / Reason</h2>
        <p class="record-notes"><?= htmlspecialchars($ticketRecord['notes']) ?></p>
      </section>
    <?php endif; ?>
  </div>

  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <h3>Attachment</h3>
    <div class="doc-list"><p class="muted">No attachments</p></div>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions">
          <?php if ($ticketRecord['status'] === 'open'): ?>
            <button type="button" class="light-action decision-primary" data-action="assigned">Assign ticket</button>
          <?php endif; ?>
          <?php if ($ticketRecord['status'] !== 'complete'): ?>
            <button type="button" class="light-action decision-primary" data-action="complete">Close / Resolve</button>
          <?php endif; ?>
        </div>
      </div>
      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $ticketRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
        ?>
          <li class="<?= $cls ?>"><?= htmlspecialchars($flowLabels[$stepKey]) ?></li>
        <?php endforeach; ?>
      </ol>
      <p id="transitionMessage" role="alert"></p>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Before</th><th>After</th><th>Notes</th></tr></thead>
        <tbody>
          <?php foreach ($ticketRecord['audit'] as $ev): ?>
            <tr>
              <td class="audit-cell"><?= htmlspecialchars($ev['date']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['actor']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['action']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['before']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['after']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['notes']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const ticketId = <?= (int) $ticketRecord['id'] ?>;
  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  $('[data-action]').on('click', function () {
    const nextState = this.dataset.action;
    console.log('POST /api/v1/agency/driver-support-requests/' + ticketId + '/close', { status: nextState });
    $('#recordStatusBadge')
      .attr('class', 'badge ' + (nextState === 'assigned' ? 'warn' : ''))
      .text(nextState === 'complete' ? 'Completed' : 'Assigned');
    $('#transitionMessage').attr('class', 'notice success').text('Ticket status updated (static demo mode).');
  });
});
</script>
</body>
</html>

