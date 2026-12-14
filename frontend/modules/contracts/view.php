<?php
$base       = '../../';
$contractId = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'contracts';
$crumb      = 'Leasing';

$contracts = [
    1 => [
        'id'        => 1,
        'code'      => 'CTR-001',
        'name'      => 'Example Agency Master Contract',
        'agentName' => 'Example Agency (AGT-002)',
        'version'   => 'v1.0',
        'date'      => '2026-12-10',
        'due'       => '2027-12-09',
        'status'    => 'approved',
        'notes'     => 'Signed master agency agreement.',
        'attachments' => [
            ['name' => 'Signed ENERSCI-Agent Contract v1.0.pdf', 'file' => '#'],
        ],
        'audit'     => [
            ['date' => '2026-12-10 02:15', 'actor' => 'Enersci', 'action' => 'contract.approved', 'before' => 'In review', 'after' => 'Approved', 'notes' => 'Signed PDF verified'],
        ],
    ],
];

$contractRecord = $contracts[$contractId] ?? $contracts[1];
$title          = $contractRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $contractRecord['id'] . '">Edit</a>';

$flow = ['draft', 'review', 'approved'];
$flowLabels = ['draft' => 'Draft', 'review' => 'In review', 'approved' => 'Approved'];
$currentIdx = array_search($contractRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($contractRecord['code']) ?></strong> ·
      <span class="badge <?= $contractRecord['status'] === 'review' ? 'warn' : '' ?>" id="recordStatusBadge">
        <?= htmlspecialchars($flowLabels[$contractRecord['status']] ?? ucfirst($contractRecord['status'])) ?>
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
        <div><dt>Name</dt><dd><?= htmlspecialchars($contractRecord['name']) ?></dd></div>
        <div><dt>Agent application</dt><dd><?= htmlspecialchars($contractRecord['agentName']) ?></dd></div>
        <div><dt>Version</dt><dd><?= htmlspecialchars($contractRecord['version']) ?></dd></div>
        <div><dt>Date</dt><dd><?= htmlspecialchars($contractRecord['date']) ?></dd></div>
        <div><dt>Due date</dt><dd><?= htmlspecialchars($contractRecord['due']) ?></dd></div>
      </dl>
    </section>

    <?php if (!empty($contractRecord['notes'])): ?>
      <section class="record-section" style="margin-top:18px;">
        <h2>Notes / Reason</h2>
        <p class="record-notes"><?= htmlspecialchars($contractRecord['notes']) ?></p>
      </section>
    <?php endif; ?>
  </div>

  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <h3>Attachment</h3>
    <div class="doc-list">
      <?php if (!empty($contractRecord['attachments'])): ?>
        <?php foreach ($contractRecord['attachments'] as $doc): ?>
          <a href="<?= htmlspecialchars($doc['file']) ?>" onclick="return false;">⌑ &nbsp; <?= htmlspecialchars($doc['name']) ?> <span>⇩</span></a>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="muted">No attachments</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions">
          <?php if ($contractRecord['status'] === 'draft'): ?>
            <button type="button" class="light-action decision-primary" data-action="review">Submit for review</button>
          <?php elseif ($contractRecord['status'] === 'review'): ?>
            <button type="button" class="light-action decision-primary" data-action="approved">Approve</button>
          <?php endif; ?>
        </div>
      </div>
      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $contractRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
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
          <?php foreach ($contractRecord['audit'] as $ev): ?>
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
  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  $('[data-action]').on('click', function () {
    const nextState = this.dataset.action;
    $('#recordStatusBadge').attr('class', 'badge').text(nextState === 'approved' ? 'Approved' : 'In review');
    $('#transitionMessage').attr('class', 'notice success').text('Contract status updated (static demo mode).');
  });
});
</script>
</body>
</html>

