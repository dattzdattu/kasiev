<?php
$base       = '../../';
$vehicleId  = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'vehicles';
$crumb      = 'Commercial';

/* Static record lookup (aligned with reference fields + kasiev.vehicles) */
$vehicles = [
    1 => [
        'id'                 => 1,
        'code'               => 'EV-001',
        'name'               => 'MM City E2',
        'model'              => 'MM City E2',
        'manufacturer'       => 'ENERSCI Motors',
        'year'               => '2026',
        'vin'                => 'VIN-TEST-001',
        'plate'              => 'T123ABC',
        'registrationState'  => 'Registered',
        'registrationDocRef' => 'REG-2026-001',
        'vehicleUse'         => 'Commercial passenger hire',
        'motor'              => '4.5',
        'serial'             => 'BAT-TZ-9001',
        'color'              => 'White',
        'payload'            => '350',
        'battery'            => '95',
        'odometer'           => '562',
        'condition'          => 'New',
        'region'             => 'Dar es Salaam',
        'supplier'           => 'ENERSCI Assembly TZ',
        'warranty'           => '2028-12-10',
        'amount'             => '6,200,000',
        'status'             => 'reserved',
        'notes'              => 'Assigned to Example Agency under active lease.',
        'photo'              => 'bike.webp',
        'closeup'            => 'bike-detail.webp',
        'attachments'        => [
            ['name' => 'Registration Certificate.pdf', 'file' => '#'],
        ],
        'audit'              => [
            ['date' => '2026-12-10 04:03', 'actor' => 'Agency Owner', 'action' => 'vehicle.assigned', 'before' => 'Ready', 'after' => 'Reserved', 'notes' => 'Linked to LEASE-TEST-001'],
        ],
    ],
    2 => [
        'id'                 => 2,
        'code'               => 'EV-002',
        'name'               => 'MM Cargo E3',
        'model'              => 'MM Cargo E3',
        'manufacturer'       => 'ENERSCI Motors',
        'year'               => '2026',
        'vin'                => 'VIN456434',
        'plate'              => 'T3233ABC',
        'registrationState'  => 'Registered',
        'registrationDocRef' => 'REG-2026-002',
        'vehicleUse'         => 'Commercial goods',
        'motor'              => '6.0',
        'serial'             => 'BAT-TZ-9002',
        'color'              => 'White',
        'payload'            => '550',
        'battery'            => '84',
        'odometer'           => '773',
        'condition'          => 'Good',
        'region'             => 'Dar es Salaam',
        'supplier'           => 'ENERSCI Assembly TZ',
        'warranty'           => '2028-12-10',
        'amount'             => '6,200,000',
        'status'             => 'ready',
        'notes'              => 'Available in stock.',
        'photo'              => 'trike.webp',
        'closeup'            => 'trike-detail.webp',
        'attachments'        => [],
        'audit'              => [
            ['date' => '2026-12-10 07:49', 'actor' => 'Enersci', 'action' => 'vehicle.inventory_created', 'before' => '—', 'after' => 'Ready', 'notes' => 'Added to central inventory'],
        ],
    ],
];

$vehicleRecord = $vehicles[$vehicleId] ?? $vehicles[1];
$title         = $vehicleRecord['name'];

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . '<a class="primary" href="new.php?id=' . (int) $vehicleRecord['id'] . '">Edit</a>';

$flow = ['ready', 'reserved', 'complete'];
$flowLabels = ['ready' => 'Ready', 'reserved' => 'Reserved', 'complete' => 'Completed'];
$currentIdx = array_search($vehicleRecord['status'], $flow, true);

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong><?= htmlspecialchars($vehicleRecord['code']) ?></strong> ·
      <span class="badge <?= $vehicleRecord['status'] === 'reserved' ? 'warn' : '' ?>" id="recordStatusBadge">
        <?= htmlspecialchars($flowLabels[$vehicleRecord['status']] ?? ucfirst($vehicleRecord['status'])) ?>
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
        <div><dt>Vehicle model</dt><dd><?= htmlspecialchars($vehicleRecord['model']) ?></dd></div>
        <div><dt>Manufacturer</dt><dd><?= htmlspecialchars($vehicleRecord['manufacturer']) ?></dd></div>
        <div><dt>Model year</dt><dd><?= htmlspecialchars($vehicleRecord['year']) ?></dd></div>
        <div><dt>Chassis / VIN</dt><dd><?= htmlspecialchars($vehicleRecord['vin']) ?></dd></div>
        <div><dt>Registration plate</dt><dd><?= htmlspecialchars($vehicleRecord['plate']) ?></dd></div>
        <div><dt>Registration stage</dt><dd><?= htmlspecialchars($vehicleRecord['registrationState']) ?></dd></div>
        <div><dt>Registration certificate reference</dt><dd><?= htmlspecialchars($vehicleRecord['registrationDocRef']) ?></dd></div>
        <div><dt>Intended vehicle use</dt><dd><?= htmlspecialchars($vehicleRecord['vehicleUse']) ?></dd></div>
        <div><dt>Motor (kW)</dt><dd><?= htmlspecialchars($vehicleRecord['motor']) ?></dd></div>
        <div><dt>Battery serial</dt><dd><?= htmlspecialchars($vehicleRecord['serial']) ?></dd></div>
        <div><dt>Colour</dt><dd><?= htmlspecialchars($vehicleRecord['color']) ?></dd></div>
        <div><dt>Payload (kg)</dt><dd><?= htmlspecialchars($vehicleRecord['payload']) ?></dd></div>
        <div><dt>Battery (%)</dt><dd><?= htmlspecialchars($vehicleRecord['battery']) ?>%</dd></div>
        <div><dt>Odometer (km)</dt><dd><?= htmlspecialchars($vehicleRecord['odometer']) ?></dd></div>
        <div><dt>Vehicle condition</dt><dd><?= htmlspecialchars($vehicleRecord['condition']) ?></dd></div>
      </dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts">
        <div><dt>Region</dt><dd><?= htmlspecialchars($vehicleRecord['region']) ?></dd></div>
        <div><dt>Supplier</dt><dd><?= htmlspecialchars($vehicleRecord['supplier']) ?></dd></div>
        <div><dt>Warranty expiry</dt><dd><?= htmlspecialchars($vehicleRecord['warranty']) ?></dd></div>
        <div><dt>Amount (TZS)</dt><dd>TZS <?= htmlspecialchars($vehicleRecord['amount']) ?></dd></div>
      </dl>
    </section>

    <?php if (!empty($vehicleRecord['notes'])): ?>
      <section class="record-section" style="margin-top:18px;">
        <h2>Notes / Reason</h2>
        <p class="record-notes"><?= htmlspecialchars($vehicleRecord['notes']) ?></p>
      </section>
    <?php endif; ?>
  </div>

  <!-- Tab 2: Documents and photos -->
  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <div class="evidence-grid">
      <figure>
        <a href="<?= $base ?>assets/images/<?= htmlspecialchars($vehicleRecord['photo']) ?>" download="<?= htmlspecialchars($vehicleRecord['photo']) ?>">
          <img src="<?= $base ?>assets/images/<?= htmlspecialchars($vehicleRecord['photo']) ?>" alt="Primary image">
        </a>
        <figcaption>Primary image</figcaption>
      </figure>
      <figure>
        <a href="<?= $base ?>assets/images/<?= htmlspecialchars($vehicleRecord['closeup']) ?>" download="<?= htmlspecialchars($vehicleRecord['closeup']) ?>">
          <img src="<?= $base ?>assets/images/<?= htmlspecialchars($vehicleRecord['closeup']) ?>" alt="Vehicle close-up">
        </a>
        <figcaption>Vehicle close-up</figcaption>
      </figure>
      <figure>
        <a href="<?= $base ?>assets/images/hero.webp" download="hero.webp">
          <img src="<?= $base ?>assets/images/hero.webp" alt="Fleet reference">
        </a>
        <figcaption>Fleet reference</figcaption>
      </figure>
    </div>
    <h3>Attachment</h3>
    <div class="doc-list">
      <?php if (!empty($vehicleRecord['attachments'])): ?>
        <?php foreach ($vehicleRecord['attachments'] as $doc): ?>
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
          <?php if ($vehicleRecord['status'] === 'ready'): ?>
            <button type="button" class="light-action decision-primary" data-action="reserved">Reserve</button>
          <?php elseif ($vehicleRecord['status'] === 'reserved'): ?>
            <button type="button" class="light-action decision-primary" data-action="complete">Mark completed</button>
            <button type="button" class="light-action" data-action="ready">Return to inventory</button>
          <?php endif; ?>
        </div>
      </div>

      <ol class="record-progress">
        <?php foreach ($flow as $idx => $stepKey):
          $cls = '';
          if ($vehicleRecord['status'] === $stepKey) {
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
          <label class="span">Notes / Reason
            <textarea id="transitionNote" rows="2" maxlength="700" placeholder="Enter reservation or return note..."></textarea>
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
          <?php foreach ($vehicleRecord['audit'] as $ev): ?>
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
  const vehicleId = <?= (int) $vehicleRecord['id'] ?>;
  const $msg = $('#transitionMessage');

  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  $('[data-action]').on('click', function () {
    const nextState = this.dataset.action;
    const note = $('#transitionNote').val().trim();
    const endpoint = nextState === 'ready'
      ? '/api/v1/admin/vehicles/' + vehicleId + '/return'
      : '/api/v1/admin/vehicles/' + vehicleId;

    console.log('Vehicle transition ->', endpoint, { status: nextState, notes: note || null });
    const label = nextState === 'complete' ? 'Completed' : (nextState === 'reserved' ? 'Reserved' : 'Ready');
    $('#recordStatusBadge')
      .attr('class', 'badge ' + (nextState === 'reserved' ? 'warn' : ''))
      .text(label);
    $msg.attr('class', 'notice success').text('Status updated to "' + label + '" (static demo mode).');
    $('#toast').text('Vehicle status updated.');
  });
});
</script>
</body>
</html>

