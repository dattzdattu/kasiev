<?php
$base       = '../../';
$userId     = isset($_GET['id']) ? (int) $_GET['id'] : 4;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'users';
$crumb      = 'Administration';

$users = [
    4 => [
        'id'                => 4,
        'code'              => 'USR-004',
        'name'              => 'Test Collection Agent',
        'email'             => 'collector@gmail.com',
        'role'              => 'Collection Agent',
        'region'            => 'Dar es Salaam',
        'contact'           => '+255712345678',
        'firstName'         => 'Test',
        'lastName'          => 'Collector',
        'employeeId'        => 'EMP-004',
        'organization'      => 'Example Agency',
        'department'        => 'Collections',
        'jobTitle'          => 'Collection Agent',
        'branch'            => 'Ilala Branch',
        'manager'           => 'Test Agent Manager',
        'timezone'          => 'Africa/Dar_es_Salaam',
        'preferredLanguage' => 'Kiswahili',
        'mfa'               => 'Pending',
        'lastLogin'         => '2026-12-10',
        'locked'            => 'No',
        'startDate'         => '2026-12-10',
        'status'            => 'active',
        'notes'             => 'Assigned to Example Agency collections.',
        'photo'             => 'person3.webp',
        'audit'             => [
            ['date' => '2026-12-10 05:02', 'actor' => 'Agency Owner', 'action' => 'agency.staff_created', 'before' => 'Draft', 'after' => 'Active', 'notes' => 'Role: collection-agent'],
        ],
    ],
];

$userRecord = $users[$userId] ?? $users[4];
$title      = $userRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $userRecord['id'] . '">Edit</a>';

$flow = ['draft', 'active'];
$flowLabels = ['draft' => 'Draft', 'active' => 'Active'];
$currentIdx = array_search($userRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($userRecord['code']) ?></strong> ·
      <span class="badge <?= $userRecord['status'] === 'draft' ? 'warn' : ($userRecord['status'] === 'disabled' ? 'fail' : '') ?>" id="recordStatusBadge">
        <?= htmlspecialchars(ucfirst($userRecord['status'])) ?>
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
        <div><dt>Name</dt><dd><?= htmlspecialchars($userRecord['name']) ?></dd></div>
        <div><dt>Email</dt><dd><?= htmlspecialchars($userRecord['email']) ?></dd></div>
        <div><dt>Role</dt><dd><?= htmlspecialchars($userRecord['role']) ?></dd></div>
        <div><dt>Region</dt><dd><?= htmlspecialchars($userRecord['region']) ?></dd></div>
        <div><dt>Contact</dt><dd><?= htmlspecialchars($userRecord['contact']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>First name</dt><dd><?= htmlspecialchars($userRecord['firstName']) ?></dd></div>
        <div><dt>Last name</dt><dd><?= htmlspecialchars($userRecord['lastName']) ?></dd></div>
        <div><dt>Employee ID</dt><dd><?= htmlspecialchars($userRecord['employeeId']) ?></dd></div>
        <div><dt>Organisation</dt><dd><?= htmlspecialchars($userRecord['organization']) ?></dd></div>
        <div><dt>Department</dt><dd><?= htmlspecialchars($userRecord['department']) ?></dd></div>
        <div><dt>Job title</dt><dd><?= htmlspecialchars($userRecord['jobTitle']) ?></dd></div>
        <div><dt>Branch</dt><dd><?= htmlspecialchars($userRecord['branch']) ?></dd></div>
        <div><dt>Manager</dt><dd><?= htmlspecialchars($userRecord['manager']) ?></dd></div>
        <div><dt>Time zone</dt><dd><?= htmlspecialchars($userRecord['timezone']) ?></dd></div>
        <div><dt>Preferred language</dt><dd><?= htmlspecialchars($userRecord['preferredLanguage']) ?></dd></div>
        <div><dt>Two-factor status</dt><dd><?= htmlspecialchars($userRecord['mfa']) ?></dd></div>
        <div><dt>Last sign-in</dt><dd><?= htmlspecialchars($userRecord['lastLogin']) ?></dd></div>
        <div><dt>Account locked</dt><dd><?= htmlspecialchars($userRecord['locked']) ?></dd></div>
        <div><dt>Start date</dt><dd><?= htmlspecialchars($userRecord['startDate']) ?></dd></div>
      </dl>
    </section>

    <?php if (!empty($userRecord['notes'])): ?>
      <section class="record-section" style="margin-top:18px;">
        <h2>Notes / Reason</h2>
        <p class="record-notes"><?= htmlspecialchars($userRecord['notes']) ?></p>
      </section>
    <?php endif; ?>
  </div>

  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <div class="evidence-grid">
      <figure><img src="<?= $base ?>assets/images/<?= htmlspecialchars($userRecord['photo']) ?>" alt="Primary image"><figcaption>Primary image</figcaption></figure>
    </div>
    <h3>Attachment</h3>
    <div class="doc-list"><p class="muted">No attachments</p></div>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions">
          <?php if ($userRecord['status'] === 'active'): ?>
            <button type="button" class="light-action" data-action="disabled">Disable account</button>
          <?php else: ?>
            <button type="button" class="light-action decision-primary" data-action="active">Activate account</button>
          <?php endif; ?>
        </div>
      </div>
      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $userRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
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
          <?php foreach ($userRecord['audit'] as $ev): ?>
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
    $('#recordStatusBadge')
      .attr('class', 'badge ' + (nextState === 'disabled' ? 'fail' : ''))
      .text(nextState === 'active' ? 'Active' : 'Disabled');
    $('#transitionMessage').attr('class', 'notice success').text('User status updated (static demo mode).');
  });
});
</script>
</body>
</html>

