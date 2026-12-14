<?php
$base       = '../../';
$id         = isset($_GET['id']) ? (int) $_GET['id'] : 2;
$recordType = $_GET['recordType'] ?? 'agency';
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'agents';
$crumb      = 'Commercial';

/* Static record lookup (aligned with reference fields + kasiev.agencies / applications) */
$records = [
    2 => [
        'id'                    => 2,
        'code'                  => 'AGT-002',
        'recordType'            => 'agency',
        'name'                  => 'Example Agency',
        'businessType'          => 'Company',
        'registrationAuthority' => 'BRELA',
        'businessId'            => 'BUS-001',
        'taxId'                 => 'TIN-001',
        'permitRef'             => 'PRM-2026-01',
        'permitExpiry'          => '2027-12-31',
        'contactName'           => 'Agency Owner',
        'license'               => 'LIC-001',
        'region'                => 'Dar es Salaam',
        'district'              => 'Ilala',
        'ward'                  => 'Kivukoni',
        'address'               => 'Dar es Salaam, Tanzania',
        'contact'               => '+255700000000',
        'email'                 => 'agent@gmail.com',
        'onboardingDate'        => '2026-12-10',
        'risk'                  => 'Low',
        'rating'                => '4.5',
        'status'                => 'approved',
        'notes'                 => 'Postman test',
        'photo'                 => 'person1.webp',
        'attachments'           => [
            ['name' => 'BRELA Certificate.pdf', 'file' => '#'],
            ['name' => 'Business Permit.pdf', 'file' => '#'],
        ],
        'audit'                 => [
            ['date' => '2026-12-10 02:12', 'actor' => 'Enersci', 'action' => 'agent_application.approved', 'before' => 'In review', 'after' => 'Approved', 'notes' => 'KYC verified'],
            ['date' => '2026-12-10 02:11', 'actor' => 'Agency Owner', 'action' => 'agent_application.submitted', 'before' => 'Draft', 'after' => 'In review', 'notes' => 'Initial submission'],
        ],
    ],
    1 => [
        'id'                    => 1,
        'code'                  => 'AGT-001',
        'recordType'            => 'agency',
        'name'                  => 'Example Agency (Old)',
        'businessType'          => 'Company',
        'registrationAuthority' => 'BRELA',
        'businessId'            => 'BUS-001',
        'taxId'                 => 'TIN-001',
        'permitRef'             => 'PRM-2026-00',
        'permitExpiry'          => '2027-06-30',
        'contactName'           => 'Agency Owner',
        'license'               => 'LIC-001',
        'region'                => 'Dar es Salaam',
        'district'              => 'Kinondoni',
        'ward'                  => 'Msasani',
        'address'               => 'Dar es Salaam, Tanzania',
        'contact'               => '+255700000000',
        'email'                 => 'agent@agent.com',
        'onboardingDate'        => '2026-12-10',
        'risk'                  => 'Medium',
        'rating'                => '3.8',
        'status'                => 'suspended',
        'notes'                 => 'Postman test',
        'photo'                 => 'person0.webp',
        'attachments'           => [],
        'audit'                 => [
            ['date' => '2026-12-10 05:41', 'actor' => 'Enersci', 'action' => 'agency.status_changed', 'before' => 'Approved', 'after' => 'Suspended', 'notes' => 'Account suspended'],
        ],
    ],
    101 => [
        'id'                    => 101,
        'code'                  => 'AGT-101',
        'recordType'            => 'application',
        'name'                  => 'Kilimanjaro EV Partners',
        'businessType'          => 'Partnership',
        'registrationAuthority' => 'BRELA',
        'businessId'            => 'BUS-204',
        'taxId'                 => 'TIN-889',
        'permitRef'             => 'PRM-2026-88',
        'permitExpiry'          => '2027-11-30',
        'contactName'           => 'Amina Joseph',
        'license'               => 'LIC-442',
        'region'                => 'Kilimanjaro',
        'district'              => 'Moshi Urban',
        'ward'                  => 'Mawenzi',
        'address'               => 'Moshi Urban, Kilimanjaro',
        'contact'               => '+255712345678',
        'email'                 => 'amina@kilev.co.tz',
        'onboardingDate'        => '2026-12-14',
        'risk'                  => 'Low',
        'rating'                => '—',
        'status'                => 'review',
        'notes'                 => 'Submitted online for verification.',
        'photo'                 => 'person2.webp',
        'attachments'           => [
            ['name' => 'Application Form.pdf', 'file' => '#'],
        ],
        'audit'                 => [
            ['date' => '2026-12-14 09:00', 'actor' => 'Amina Joseph', 'action' => 'agent_application.submitted', 'before' => 'Draft', 'after' => 'In review', 'notes' => 'Pending reviewer check'],
        ],
    ],
];

$record = $records[$id] ?? $records[2];
$title  = $record['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $record['id'] . '&recordType=' . urlencode($record['recordType']) . '">Edit</a>';

$flow = ['draft', 'review', 'approved'];
$flowLabels = ['draft' => 'Draft', 'review' => 'In review', 'approved' => 'Approved'];
$currentIdx = array_search($record['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($record['code']) ?></strong> ·
      <span class="badge <?= $record['status'] === 'review' ? 'warn' : (in_array($record['status'], ['suspended', 'rejected'], true) ? 'fail' : '') ?>" id="recordStatusBadge">
        <?= htmlspecialchars($record['status'] === 'review' ? 'In review' : ucfirst($record['status'])) ?>
      </span>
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
      <dl class="record-facts">
        <div><dt>Name</dt><dd><?= htmlspecialchars($record['name']) ?></dd></div>
        <div><dt>Business structure</dt><dd><?= htmlspecialchars($record['businessType']) ?></dd></div>
        <div><dt>Business registry</dt><dd><?= htmlspecialchars($record['registrationAuthority']) ?></dd></div>
        <div><dt>Business registration</dt><dd><?= htmlspecialchars($record['businessId']) ?></dd></div>
        <div><dt>Tax ID</dt><dd><?= htmlspecialchars($record['taxId']) ?></dd></div>
        <div><dt>Business permit reference</dt><dd><?= htmlspecialchars($record['permitRef']) ?></dd></div>
        <div><dt>Permit expiry</dt><dd><?= htmlspecialchars($record['permitExpiry']) ?></dd></div>
        <div><dt>Contact person</dt><dd><?= htmlspecialchars($record['contactName']) ?></dd></div>
        <div><dt>Licence / ID</dt><dd><?= htmlspecialchars($record['license']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>Region</dt><dd><?= htmlspecialchars($record['region']) ?></dd></div>
        <div><dt>District</dt><dd><?= htmlspecialchars($record['district']) ?></dd></div>
        <div><dt>Ward</dt><dd><?= htmlspecialchars($record['ward']) ?></dd></div>
        <div class="long-fact"><dt>Address</dt><dd><?= htmlspecialchars($record['address']) ?></dd></div>
        <div><dt>Contact</dt><dd><?= htmlspecialchars($record['contact']) ?></dd></div>
        <div><dt>Email</dt><dd><?= htmlspecialchars($record['email']) ?></dd></div>
        <div><dt>Onboarding date</dt><dd><?= htmlspecialchars($record['onboardingDate']) ?></dd></div>
        <div><dt>Risk</dt><dd><?= htmlspecialchars($record['risk']) ?></dd></div>
        <div><dt>Rating</dt><dd><?= htmlspecialchars($record['rating']) ?></dd></div>
      </dl>
    </section>

    <?php if (!empty($record['notes'])): ?>
      <section class="record-section" style="margin-top:18px;">
        <h2>Notes / Reason</h2>
        <p class="record-notes"><?= htmlspecialchars($record['notes']) ?></p>
      </section>
    <?php endif; ?>
  </div>

  <!-- Tab 2: Documents and photos -->
  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <div class="evidence-grid">
      <figure>
        <a href="<?= $base ?>assets/images/<?= htmlspecialchars($record['photo']) ?>" download="<?= htmlspecialchars($record['photo']) ?>">
          <img src="<?= $base ?>assets/images/<?= htmlspecialchars($record['photo']) ?>" alt="Primary image">
        </a>
        <figcaption>Primary image</figcaption>
      </figure>
    </div>
    <h3>Attachment</h3>
    <div class="doc-list">
      <?php if (!empty($record['attachments'])): ?>
        <?php foreach ($record['attachments'] as $doc): ?>
          <a href="<?= htmlspecialchars($doc['file']) ?>" onclick="return false;">⌑ &nbsp; <?= htmlspecialchars($doc['name']) ?> <span>⇩</span></a>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="muted">No attachments</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Tab 3: Approval workflow -->
  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions">
          <?php if ($record['status'] === 'review'): ?>
            <button type="button" class="light-action decision-primary" data-action="approve">Approve</button>
            <button type="button" class="light-action" data-action="reject">Reject</button>
          <?php elseif ($record['status'] === 'approved'): ?>
            <button type="button" class="light-action" data-action="suspend">Suspend</button>
          <?php else: ?>
            <button type="button" class="light-action decision-primary" data-action="activate">Activate</button>
          <?php endif; ?>
        </div>
      </div>

      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = '';
          if ($record['status'] === $stepKey) {
            $cls = 'current';
          } elseif ($currentIdx !== false && $idx < $currentIdx) {
            $cls = 'passed';
          }
        ?>
          <li class="<?= $cls ?>" <?= $cls === 'current' ? 'aria-current="step"' : '' ?>>
            <?= htmlspecialchars($flowLabels[$stepKey]) ?>
          </li>
        <?php endforeach; ?>
      </ol>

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
        <tbody>
          <?php foreach ($record['audit'] as $ev): ?>
            <tr>
              <td class="audit-cell"><?= htmlspecialchars($ev['date']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['actor']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['action']) ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['before'] ?: '—') ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['after'] ?: '—') ?></td>
              <td class="audit-cell"><?= htmlspecialchars($ev['notes'] ?: '—') ?></td>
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
  const recordId = <?= (int) $record['id'] ?>;
  const recordType = <?= json_encode($record['recordType']) ?>;
  const $msg = $('#transitionMessage');

  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  $('[data-action]').on('click', function () {
    const action = this.dataset.action;
    const note = $('#reviewNote').val().trim();

    if (action === 'reject' && note.length < 3) {
      $msg.attr('class', 'notice danger').text('Rejection reason is required (minimum 3 characters).');
      $('#reviewNote').focus();
      return;
    }

    let endpoint = '';
    let payload = {};

    if (recordType === 'application') {
      endpoint = '/api/v1/agent-applications/' + recordId + '/' + action;
      payload = note ? { review_note: note } : {};
    } else {
      endpoint = '/api/v1/agencies/' + recordId + '/status';
      payload = { status: action === 'suspend' ? 'suspended' : 'active', notes: note || null };
    }

    console.log('Transition payload ->', endpoint, payload);
    const nextStatus = (action === 'approve' || action === 'activate') ? 'Approved' : (action === 'suspend' ? 'Suspended' : 'Rejected');
    $('#recordStatusBadge')
      .attr('class', 'badge ' + (nextStatus === 'Approved' ? '' : 'fail'))
      .text(nextStatus);
    $msg.attr('class', 'notice success').text('Status updated to "' + nextStatus + '" (static demo mode).');
    $('#toast').text('Action "' + action + '" prepared.');
  });
});
</script>
</body>
</html>
