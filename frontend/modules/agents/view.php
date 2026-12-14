<?php
$base       = '../../';
$id         = isset($_GET['id']) ? (int) $_GET['id'] : 2;
$kind       = $_GET['kind'] ?? 'agency';
$activePage = 'agents';
$crumb      = 'Agent #' . $id;

/* Static record lookup (aligned with kasiev.agencies & kasiev.applications) */
$records = [
    2 => [
        'id'              => 2,
        'kind'            => 'agency',
        'name'            => 'Example Agency',
        'region'          => 'Dar es Salaam',
        'business_id'     => 'BUS-001',
        'tax_id'          => 'TIN-001',
        'license_number'  => 'LIC-001',
        'contact_name'    => 'Agency Owner',
        'email'           => 'agent@gmail.com',
        'phone'           => '+255700000000',
        'address'         => 'Dar es Salaam, Tanzania',
        'onboarding_date' => '2026-12-10',
        'risk_level'      => 'Low',
        'rating'          => '4.5',
        'status'          => 'active',
        'notes'           => 'Postman test',
    ],
    101 => [
        'id'              => 101,
        'kind'            => 'application',
        'name'            => 'Kilimanjaro EV Partners',
        'region'          => 'Kilimanjaro',
        'business_id'     => 'BUS-204',
        'tax_id'          => 'TIN-889',
        'license_number'  => 'LIC-442',
        'contact_name'    => 'Amina Joseph',
        'email'           => 'amina@kilev.co.tz',
        'phone'           => '+255712345678',
        'address'         => 'Moshi Urban, Kilimanjaro',
        'onboarding_date' => '2026-12-14',
        'risk_level'      => '—',
        'rating'          => '—',
        'status'          => 'review',
        'notes'           => 'Submitted online for verification.',
    ],
];

$record = $records[$id] ?? $records[2];
$title  = $record['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($record['kind'] === 'agency' ? '<a class="primary" href="new.php?id=' . (int) $record['id'] . '">Edit</a>' : '');

$guideHtml = '
  <div class="eyebrow">Workflow</div>
  <h3>Agent lifecycle</h3>
  <p>Applications move from review to approved, creating an active agency and owner account.</p>
  <ol>
    <li>Review</li>
    <li>Approved / Active</li>
    <li>Suspended</li>
  </ol>
';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <h2>Business &amp; Registration</h2>
    <span class="badge <?= $record['status'] === 'review' ? 'warn' : ($record['status'] === 'suspended' ? 'fail' : '') ?>" id="recordStatusBadge">
      <?= htmlspecialchars($record['status']) ?>
    </span>
  </div>
  <div class="recordgrid">
    <div><small>Name</small><strong><?= htmlspecialchars($record['name']) ?></strong></div>
    <div><small>Business ID</small><strong><?= htmlspecialchars($record['business_id']) ?></strong></div>
    <div><small>Tax ID</small><strong><?= htmlspecialchars($record['tax_id']) ?></strong></div>
    <div><small>Licence number</small><strong><?= htmlspecialchars($record['license_number']) ?></strong></div>
    <div><small>Contact person</small><strong><?= htmlspecialchars($record['contact_name']) ?></strong></div>
    <div><small>Onboarding date</small><strong><?= htmlspecialchars($record['onboarding_date']) ?></strong></div>
  </div>
</section>

<section class="panel">
  <div class="ops-card-head">
    <h2>Contact &amp; Scope</h2>
  </div>
  <div class="recordgrid">
    <div><small>Region</small><strong><?= htmlspecialchars($record['region']) ?></strong></div>
    <div><small>Phone</small><strong><?= htmlspecialchars($record['phone']) ?></strong></div>
    <div><small>Email</small><strong><?= htmlspecialchars($record['email']) ?></strong></div>
    <div><small>Address</small><strong><?= htmlspecialchars($record['address']) ?></strong></div>
    <div><small>Risk level</small><strong><?= htmlspecialchars($record['risk_level']) ?></strong></div>
    <div><small>Rating</small><strong><?= htmlspecialchars($record['rating']) ?></strong></div>
    <div style="grid-column:1/-1;"><small>Notes</small><strong><?= htmlspecialchars($record['notes']) ?></strong></div>
  </div>
</section>

<section class="panel" id="workflowPanel">
  <div class="ops-card-head">
    <h2>Approval &amp; Status Actions</h2>
    <span><?= $record['kind'] === 'application' ? 'POST /api/v1/agent-applications/{id}/approve|reject' : 'PATCH /api/v1/agencies/{id}/status' ?></span>
  </div>

  <form id="transitionForm" novalidate>
    <div class="fields" style="margin-bottom:14px;">
      <label class="span">Review / Status note (required when rejecting)
        <textarea name="review_note" id="reviewNote" rows="2" maxlength="700" placeholder="Enter verification note or rejection reason..."></textarea>
      </label>
    </div>
    <p id="transitionMessage" role="alert"></p>
    <div class="row">
      <?php if ($record['status'] === 'review'): ?>
        <button type="button" class="primary" data-action="approve">Approve application</button>
        <button type="button" class="light-action" data-action="reject">Reject application</button>
      <?php elseif ($record['status'] === 'active'): ?>
        <button type="button" class="light-action" data-action="suspend">Suspend agency</button>
      <?php else: ?>
        <button type="button" class="primary" data-action="activate">Activate agency</button>
      <?php endif; ?>
    </div>
  </form>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const recordId = <?= (int) $record['id'] ?>;
  const kind = <?= json_encode($record['kind']) ?>;
  const $msg = $('#transitionMessage');

  $('[data-action]').on('click', function () {
    const action = this.dataset.action;
    const note = $('#reviewNote').val().trim();

    if (action === 'reject' && note.length < 3) {
      $msg.attr('class', 'notice danger').text('Please enter a rejection reason (minimum 3 characters).');
      $('#reviewNote').focus();
      return;
    }

    let endpoint = '';
    let payload = {};

    if (kind === 'application') {
      endpoint = '/api/v1/agent-applications/' + recordId + '/' + action;
      payload = note ? { review_note: note } : {};
    } else {
      endpoint = '/api/v1/agencies/' + recordId + '/status';
      payload = { status: action === 'suspend' ? 'suspended' : 'active', notes: note || null };
    }

    console.log('Transition payload ->', endpoint, payload);
    const nextStatus = action === 'approve' || action === 'activate' ? 'active' : (action === 'suspend' ? 'suspended' : 'rejected');
    $('#recordStatusBadge')
      .attr('class', 'badge ' + (nextStatus === 'active' ? '' : 'fail'))
      .text(nextStatus);
    $msg.attr('class', 'notice success').text('Status updated to "' + nextStatus + '" (static demo mode).');
    $('#toast').text('Action "' + action + '" prepared.');
  });
});
</script>
</body>
</html>

