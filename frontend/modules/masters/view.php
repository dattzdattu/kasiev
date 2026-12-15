<?php
$base       = '../../';
$masterId   = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$masterType = $_GET['type'] ?? 'regions';
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'masters';
$crumb      = 'Administration';

$masterTypes = [
    'regions'            => 'Regions',
    'districts'          => 'District',
    'vehicle_models'     => 'Vehicle model',
    'support_categories' => 'Support category',
    'roles'              => 'Role',
    'terms'              => 'Terms and condition',
];

$typeLabel   = $masterTypes[$masterType] ?? 'Regions';
$title       = $typeLabel . ' #' . $masterId;
$actionsHtml = '<a class="light-action" href="list.php?type=' . urlencode($masterType) . '">← Back</a>'
    . '<a class="primary" href="new.php?type=' . urlencode($masterType) . '&id=' . (int) $masterId . '">Edit</a>';

$flow = ['draft', 'active'];
$flowLabels = ['draft' => 'Draft', 'active' => 'Active'];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong>MST-00<?= (int) $masterId ?></strong> ·
      <span class="badge" id="recordStatusBadge">Active</span>
    </div>
  </div>

  <div class="tabs" role="tablist" aria-label="Record sections">
    <button type="button" role="tab" data-tab="overview" class="<?= $activeTab === 'overview' ? 'current' : '' ?>">Overview</button>
    <button type="button" role="tab" data-tab="workflow" class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Approval workflow</button>
    <button type="button" role="tab" data-tab="audit" class="<?= $activeTab === 'audit' ? 'current' : '' ?>">Audit history</button>
  </div>

  <div class="tab-body" data-tab-panel="overview" <?= $activeTab !== 'overview' ? 'hidden' : '' ?>>
    <section class="record-section">
      <h2>Core details</h2>
      <dl class="record-facts">
        <div><dt>Master type</dt><dd><?= htmlspecialchars($typeLabel) ?></dd></div>
        <div><dt>Code</dt><dd>MST-00<?= (int) $masterId ?></dd></div>
        <div><dt>Name</dt><dd>Sample <?= htmlspecialchars($typeLabel) ?> Record</dd></div>
        <div><dt>Enabled</dt><dd>Yes</dd></div>
      </dl>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record progress</h2>
        <div class="decision-actions">
          <button type="button" class="light-action" data-action="disabled">Disable</button>
        </div>
      </div>
      <ol class="record-progress">
        <li class="passed">Draft</li>
        <li class="current">Active</li>
      </ol>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="audit" <?= $activeTab !== 'audit' ? 'hidden' : '' ?>>
    <div class="tablebox">
      <table>
        <thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Before</th><th>After</th><th>Notes</th></tr></thead>
        <tbody>
          <tr>
            <td class="audit-cell">2026-12-10 01:37</td>
            <td class="audit-cell">Enersci</td>
            <td class="audit-cell">master.activated</td>
            <td class="audit-cell">Draft</td>
            <td class="audit-cell">Active</td>
            <td class="audit-cell">Seeded master value</td>
          </tr>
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
    $('#recordStatusBadge').attr('class', 'badge fail').text('Inactive');
    KV.notify('Master status updated.', 'success');
  });
});
</script>
</body>
</html>

