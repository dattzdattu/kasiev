<?php
$base        = '../../';
$title       = 'Agent applications';
$activePage  = 'agents';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/person1.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data (aligned with kasiev DB & reference fields) */
$agents = [
    [
        'id'         => 2,
        'code'       => 'AGT-002',
        'recordType' => 'agency',
        'name'    => 'Example Agency',
        'region'  => 'Dar es Salaam',
        'contact' => '+255700000000',
        'email'   => 'agent@gmail.com',
        'license' => 'LIC-001',
        'risk'    => 'Low',
        'date'    => '2026-12-10',
        'status'  => 'approved',
    ],
    [
        'id'         => 1,
        'code'       => 'AGT-001',
        'recordType' => 'agency',
        'name'    => 'Example Agency (Old)',
        'region'  => 'Dar es Salaam',
        'contact' => '+255700000000',
        'email'   => 'agent@agent.com',
        'license' => 'LIC-001',
        'risk'    => 'Medium',
        'date'    => '2026-12-10',
        'status'  => 'suspended',
    ],
    [
        'id'         => 101,
        'code'       => 'AGT-101',
        'recordType' => 'application',
        'name'    => 'Kilimanjaro EV Partners',
        'region'  => 'Kilimanjaro',
        'contact' => '+255712345678',
        'email'   => 'amina@kilev.co.tz',
        'license' => 'LIC-442',
        'risk'    => 'Low',
        'date'    => '2026-12-14',
        'status'  => 'review',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="agents-count"><?= count($agents) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="agentFilterForm" onsubmit="return false;">
    <div class="filter-search">
      <label>Search name, ID or reference
        <input type="search" id="filterSearch" placeholder="Search name, ID or reference">
      </label>
      <button type="submit" class="light-action" id="filterApplySearch">Search</button>
      <button type="button" class="light-action" id="filterClearTop" hidden>Clear filters</button>
    </div>

    <details class="more-filters" <?= $initialStatus ? 'open' : '' ?>>
      <summary id="filterSummary">Filters<?= $initialStatus ? ' · 1' : '' ?></summary>
      <div class="filtergrid">
        <label>Status
          <select id="filterStatus">
            <option value="">All statuses</option>
            <option value="draft" <?= $initialStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
            <option value="review" <?= $initialStatus === 'review' ? 'selected' : '' ?>>In review</option>
            <option value="approved" <?= $initialStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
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
        <label>Category
          <select id="filterRisk">
            <option value="">All types</option>
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>
          </select>
        </label>
        <label>From date
          <input type="date" id="filterFrom">
        </label>
        <label>To date
          <input type="date" id="filterTo">
        </label>
      </div>
      <div class="row">
        <button type="submit" class="light-action" id="filterApply">Apply filters</button>
        <button type="button" class="light-action" id="filterClear">Clear filters</button>
      </div>
    </details>
    <small class="filterError" role="alert" id="filterError"></small>
  </form>

  <div class="tablebox aligned-table">
    <table id="agentsTable">
      <thead>
        <tr>
          <th>Code</th>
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
          $badgeClass = in_array($row['status'], ['review', 'draft'], true) ? 'warn' : (in_array($row['status'], ['suspended', 'rejected'], true) ? 'fail' : '');
          $statusLabel = $row['status'] === 'review' ? 'In review' : ucfirst($row['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($row['status']) ?>"
            data-region="<?= htmlspecialchars($row['region']) ?>"
            data-risk="<?= htmlspecialchars($row['risk']) ?>"
            data-date="<?= htmlspecialchars($row['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($row['code'] . ' ' . $row['name'] . ' ' . $row['email'] . ' ' . $row['license'] . ' ' . $row['region'] . ' ' . $row['contact'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($row['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($row['name']) ?></strong></td>
            <td><?= htmlspecialchars($row['region']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($row['contact']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($row['license']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($row['date']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $row['id'] ?>&recordType=<?= urlencode($row['recordType']) ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $row['id'] ?>&recordType=<?= urlencode($row['recordType']) ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $row['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $row['id'] ?>&recordType=<?= urlencode($row['recordType']) ?>&tab=audit" title="More">⋯</a>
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
    const rk = $('#filterRisk').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#agentsTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!rk || $tr.data('risk') === rk)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, rg, rk, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#agents-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterRisk, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#agentFilterForm').on('submit', function (e) {
    e.preventDefault();
    applyFilters();
  });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterRisk, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>
