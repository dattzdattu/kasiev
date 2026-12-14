<?php
$base       = '../../';
$driverId   = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$recordType = $_GET['recordType'] ?? 'driver';
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'drivers';
$crumb      = 'Leasing';

$drivers = [
    1 => [
        'id'                      => 1,
        'code'                    => 'DRV-WN6AEGEKCS',
        'recordType'              => 'driver',
        'name'                    => 'Dattaraj',
        'agentName'               => 'Example Agency (AGT-002)',
        'identityType'            => 'National ID',
        'license_number'          => 'DL-123456',
        'licenceClass'            => 'Class A / C1',
        'license_expires_at'      => '2028-04-12',
        'verification'            => 'Verified',
        'operatingUse'            => 'Commercial passenger hire',
        'operatorPermit'          => 'OP-2026-014',
        'permitExpiry'            => '2027-12-31',
        'region'                  => 'Dar es Salaam',
        'district'                => 'Ilala',
        'ward'                    => 'Kivukoni',
        'address'                 => 'Dar es Salaam, Tanzania',
        'contact'                 => '+255700123456',
        'email'                   => 'driver@gmail.com',
        'date_of_birth'           => '1995-04-12',
        'gender'                  => 'Male',
        'emergency_contact_name'  => 'Joseph Amina',
        'emergency_contact_phone' => '+255700654321',
        'driving_since'           => '2018-01-01',
        'risk'                    => 'Low',
        'status'                  => 'approved',
        'notes'                   => 'Self-registration',
        'photo'                   => 'person2.webp',
        'attachments'             => [
            ['name' => 'Driving Licence.pdf', 'file' => '#'],
        ],
        'audit'                   => [
            ['date' => '2026-12-10 03:07', 'actor' => 'Dattaraj', 'action' => 'driver.enrolled', 'before' => 'In review', 'after' => 'Approved', 'notes' => 'Driver enrolled'],
            ['date' => '2026-12-10 03:05', 'actor' => 'Agency Owner', 'action' => 'driver.application_approved', 'before' => 'In review', 'after' => 'Approved', 'notes' => 'KYC verified'],
        ],
    ],
    102 => [
        'id'                      => 102,
        'code'                    => 'DRV-APP-102',
        'recordType'              => 'application',
        'name'                    => 'Hassan Mwinyi',
        'agentName'               => 'Example Agency (AGT-002)',
        'identityType'            => 'National ID',
        'license_number'          => 'DL-882109',
        'licenceClass'            => 'Class C1',
        'license_expires_at'      => '2029-01-15',
        'verification'            => 'Pending',
        'operatingUse'            => 'Commercial passenger hire',
        'operatorPermit'          => '—',
        'permitExpiry'            => '—',
        'region'                  => 'Arusha',
        'district'                => 'Arusha Urban',
        'ward'                    => 'Sekei',
        'address'                 => 'Arusha, Tanzania',
        'contact'                 => '+255713456789',
        'email'                   => 'hassan@example.tz',
        'date_of_birth'           => '1993-08-20',
        'gender'                  => 'Male',
        'emergency_contact_name'  => 'Salma Mwinyi',
        'emergency_contact_phone' => '+255713000111',
        'driving_since'           => '2016-05-01',
        'risk'                    => 'Low',
        'status'                  => 'review',
        'notes'                   => 'Awaiting licence verification.',
        'photo'                   => 'person0.webp',
        'attachments'             => [
            ['name' => 'National ID.pdf', 'file' => '#'],
        ],
        'audit'                   => [
            ['date' => '2026-12-13 10:15', 'actor' => 'Hassan Mwinyi', 'action' => 'driver.application_submitted', 'before' => 'Draft', 'after' => 'In review', 'notes' => 'Self-registration'],
        ],
    ],
];

$driverRecord = $drivers[$driverId] ?? $drivers[1];
$title        = $driverRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $driverRecord['id'] . '&recordType=' . urlencode($driverRecord['recordType']) . '">Edit</a>';

$flow = ['draft', 'review', 'approved'];
$flowLabels = ['draft' => 'Draft', 'review' => 'In review', 'approved' => 'Approved'];
$currentIdx = array_search($driverRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($driverRecord['code']) ?></strong> ·
      <span class="badge <?= in_array($driverRecord['status'], ['review', 'draft'], true) ? 'warn' : ($driverRecord['status'] === 'rejected' ? 'fail' : '') ?>" id="recordStatusBadge">
        <?= htmlspecialchars($driverRecord['status'] === 'review' ? 'In review' : ucfirst($driverRecord['status'])) ?>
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
        <div><dt>Name</dt><dd><?= htmlspecialchars($driverRecord['name']) ?></dd></div>
        <div><dt>Sponsor Agent</dt><dd><?= htmlspecialchars($driverRecord['agentName']) ?></dd></div>
        <div><dt>Identity evidence reviewed</dt><dd><?= htmlspecialchars($driverRecord['identityType']) ?></dd></div>
        <div><dt>Licence / ID</dt><dd><?= htmlspecialchars($driverRecord['license_number']) ?></dd></div>
        <div><dt>Driving licence class</dt><dd><?= htmlspecialchars($driverRecord['licenceClass']) ?></dd></div>
        <div><dt>Licence expiry</dt><dd><?= htmlspecialchars($driverRecord['license_expires_at']) ?></dd></div>
        <div><dt>Verification result</dt><dd><?= htmlspecialchars($driverRecord['verification']) ?></dd></div>
        <div><dt>Intended operating use</dt><dd><?= htmlspecialchars($driverRecord['operatingUse']) ?></dd></div>
        <div><dt>Operating permit reference</dt><dd><?= htmlspecialchars($driverRecord['operatorPermit']) ?></dd></div>
        <div><dt>Permit expiry</dt><dd><?= htmlspecialchars($driverRecord['permitExpiry']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>Region</dt><dd><?= htmlspecialchars($driverRecord['region']) ?></dd></div>
        <div><dt>District</dt><dd><?= htmlspecialchars($driverRecord['district']) ?></dd></div>
        <div><dt>Ward</dt><dd><?= htmlspecialchars($driverRecord['ward']) ?></dd></div>
        <div class="long-fact"><dt>Address</dt><dd><?= htmlspecialchars($driverRecord['address']) ?></dd></div>
        <div><dt>Contact</dt><dd><?= htmlspecialchars($driverRecord['contact']) ?></dd></div>
        <div><dt>Email</dt><dd><?= htmlspecialchars($driverRecord['email']) ?></dd></div>
        <div><dt>Date of birth</dt><dd><?= htmlspecialchars($driverRecord['date_of_birth']) ?></dd></div>
        <div><dt>Gender</dt><dd><?= htmlspecialchars($driverRecord['gender']) ?></dd></div>
        <div><dt>Emergency contact</dt><dd><?= htmlspecialchars($driverRecord['emergency_contact_name'] . ' · ' . $driverRecord['emergency_contact_phone']) ?></dd></div>
        <div><dt>Driving since</dt><dd><?= htmlspecialchars($driverRecord['driving_since']) ?></dd></div>
        <div><dt>Risk</dt><dd><?= htmlspecialchars($driverRecord['risk']) ?></dd></div>
      </dl>
    </section>

    <?php if (!empty($driverRecord['notes'])): ?>
      <section class="record-section" style="margin-top:18px;">
        <h2>Notes / Reason</h2>
        <p class="record-notes"><?= htmlspecialchars($driverRecord['notes']) ?></p>
      </section>
    <?php endif; ?>
  </div>

  <!-- Tab 2: Documents and photos -->
  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <div class="evidence-grid">
      <figure>
        <a href="<?= $base ?>assets/images/<?= htmlspecialchars($driverRecord['photo']) ?>" download="<?= htmlspecialchars($driverRecord['photo']) ?>">
          <img src="<?= $base ?>assets/images/<?= htmlspecialchars($driverRecord['photo']) ?>" alt="Primary image">
        </a>
        <figcaption>Primary image</figcaption>
      </figure>
    </div>
    <h3>Attachment</h3>
    <div class="doc-list">
      <?php if (!empty($driverRecord['attachments'])): ?>
        <?php foreach ($driverRecord['attachments'] as $doc): ?>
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
          <?php if ($driverRecord['status'] === 'review'): ?>
            <button type="button" class="light-action decision-primary" data-action="approve">Approve</button>
            <button type="button" class="light-action" data-action="reject">Reject</button>
          <?php elseif ($driverRecord['status'] === 'draft'): ?>
            <button type="button" class="light-action decision-primary" data-action="review">Submit for review</button>
          <?php endif; ?>
        </div>
      </div>

      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = $driverRecord['status'] === $stepKey ? 'current' : ($currentIdx !== false && $idx < $currentIdx ? 'passed' : '');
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
        <thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Before</th><th>After</th><th>Notes</th></tr></thead>
        <tbody>
          <?php foreach ($driverRecord['audit'] as $ev): ?>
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
  const driverId = <?= (int) $driverRecord['id'] ?>;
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

    const endpoint = '/api/v1/admin/driver-applications/' + driverId + '/' + action;
    console.log('Driver transition ->', endpoint, note ? { review_note: note } : {});

    const nextLabel = action === 'approve' ? 'Approved' : (action === 'review' ? 'In review' : 'Rejected');
    $('#recordStatusBadge')
      .attr('class', 'badge ' + (action === 'reject' ? 'fail' : (action === 'review' ? 'warn' : '')))
      .text(nextLabel);
    $msg.attr('class', 'notice success').text('Status updated to "' + nextLabel + '" (static demo mode).');
    $('#toast').text('Driver status updated.');
  });
});
</script>
</body>
</html>

