<?php
$base        = '../../';
$title       = 'Agents';
$activePage  = 'agents';
$crumb       = 'Agents';
$isListing   = true;
$bannerImage = $base . 'assets/images/hero.webp';
$actionsHtml = '<a class="primary" href="new.php">＋ New · Agents</a>';

$guideHtml = '
  <div class="eyebrow">Quick guide</div>
  <h3>How it works</h3>
  <p>Search the list, open a record and follow its status. Available actions depend on your role.</p>
  <ol>
    <li>Draft</li>
    <li>Review</li>
    <li>Active / Approved</li>
    <li>Suspended</li>
  </ol>
';

/* Static demo data (aligned with kasiev DB; replace with GET /api/v1/agencies & /api/v1/agent-applications) */
$agents = [
    [
        'id'           => 2,
        'kind'         => 'agency',
        'name'         => 'Example Agency',
        'region'       => 'Dar es Salaam',
        'contact_name' => 'Agency Owner',
        'phone'        => '+255700000000',
        'email'        => 'agent@gmail.com',
        'business_id'  => 'BUS-001',
        'tax_id'       => 'TIN-001',
        'license'      => 'LIC-001',
        'risk_level'   => 'Low',
        'date'         => '2026-12-10',
        'status'       => 'active',
    ],
    [
        'id'           => 1,
        'kind'         => 'agency',
        'name'         => 'Example Agency (Old)',
        'region'       => 'Dar es Salaam',
        'contact_name' => 'Agency Owner',
        'phone'        => '+255700000000',
        'email'        => 'agent@agent.com',
        'business_id'  => 'BUS-001',
        'tax_id'       => 'TIN-001',
        'license'      => 'LIC-001',
        'risk_level'   => 'Medium',
        'date'         => '2026-12-10',
        'status'       => 'suspended',
    ],
    [
        'id'           => 101,
        'kind'         => 'application',
        'name'         => 'Kilimanjaro EV Partners',
        'region'       => 'Kilimanjaro',
        'contact_name' => 'Amina Joseph',
        'phone'        => '+255712345678',
        'email'        => 'amina@kilev.co.tz',
        'business_id'  => 'BUS-204',
        'tax_id'       => 'TIN-889',
        'license'      => 'LIC-442',
        'risk_level'   => 'Low',
        'date'         => '2026-12-14',
        'status'       => 'review',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Agents <small id="agents-count">(<?= count($agents) ?>)</small></h3>
  </div>

  <form class="filterform compact-filter" id="agentFilterForm" onsubmit="return false;">
    <div class="filter-search">
      <label>Search
        <input type="search" id="filterSearch" placeholder="Search name, email, license, region...">
      </label>
      <button type="button" class="light-action" id="filterReset">Reset</button>
    </div>
    <details class="more-filters" <?= $initialStatus ? 'open' : '' ?>>
      <summary>Filters</summary>
      <div class="filtergrid">
        <label>Status
          <select id="filterStatus">
            <option value="">All statuses</option>
            <option value="review" <?= $initialStatus === 'review' ? 'selected' : '' ?>>Review</option>
            <option value="active" <?= $initialStatus === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="suspended" <?= $initialStatus === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            <option value="rejected" <?= $initialStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
            <option value="Dar es Salaam">Dar es Salaam</option>
            <option value="Dodoma">Dodoma</option>
            <option value="Arusha">Arusha</option>
            <option value="Mwanza">Mwanza</option>
            <option value="Morogoro">Morogoro</option>
            <option value="Tanga">Tanga</option>
            <option value="Mbeya">Mbeya</option>
            <option value="Kilimanjaro">Kilimanjaro</option>
          </select>
        </label>
      </div>
    </details>
  </form>

  <div class="tablebox aligned-table">
    <table id="agentsTable">
      <thead>
        <tr>
          <th>Name</th>
          <th>Region</th>
          <th>Contact</th>
          <th>Email</th>
          <th>Licence / ID</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($agents as $row):
          $badgeClass = $row['status'] === 'review' ? 'warn' : ($row['status'] === 'suspended' || $row['status'] === 'rejected' ? 'fail' : '');
        ?>
          <tr
            data-status="<?= htmlspecialchars($row['status']) ?>"
            data-region="<?= htmlspecialchars($row['region']) ?>"
            data-search="<?= htmlspecialchars(strtolower($row['name'] . ' ' . $row['email'] . ' ' . $row['license'] . ' ' . $row['region'] . ' ' . $row['phone'])) ?>"
          >
            <td><strong class="record-name"><?= htmlspecialchars($row['name']) ?></strong></td>
            <td><?= htmlspecialchars($row['region']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($row['phone']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($row['license']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($row['date']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($row['status']) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $row['id'] ?>&kind=<?= urlencode($row['kind']) ?>">Open</a>
              <?php if ($row['kind'] === 'agency'): ?>
                <a class="light-action" href="new.php?id=<?= (int) $row['id'] ?>">Edit</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  function applyFilters() {
    const q = $('#filterSearch').val().trim().toLowerCase();
    const st = $('#filterStatus').val();
    const rg = $('#filterRegion').val();
    let visible = 0;

    $('#agentsTable tbody tr').each(function () {
      const $tr = $(this);
      const matchQ = !q || ($tr.data('search') || '').indexOf(q) !== -1;
      const matchS = !st || $tr.data('status') === st;
      const matchR = !rg || $tr.data('region') === rg;
      const show = matchQ && matchS && matchR;
      $tr.toggle(show);
      if (show) visible++;
    });

    $('#agents-count').text('(' + visible + ')');
  }

  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion').on('change', applyFilters);
  $('#filterReset').on('click', function () {
    $('#filterSearch').val('');
    $('#filterStatus').val('');
    $('#filterRegion').val('');
    applyFilters();
  });

  applyFilters();
});
</script>
</body>
</html>

