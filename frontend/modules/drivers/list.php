<?php
$base        = '../../';
$title       = 'Drivers and verification';
$activePage  = 'drivers';
$crumb       = 'Leasing';
$isListing   = true;
$bannerImage = $base . 'assets/images/person2.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data (aligned with reference fields + kasiev.drivers / applications) */
$drivers = [
    [
        'id'           => 1,
        'code'         => 'DRV-WN6AEGEKCS',
        'recordType'   => 'driver',
        'name'         => 'Dattaraj',
        'agentName'    => 'Example Agency',
        'region'       => 'Dar es Salaam',
        'contact'      => '+255700123456',
        'email'        => 'driver@gmail.com',
        'license'      => 'DL-123456',
        'verification' => 'Verified',
        'risk'         => 'Low',
        'date'         => '2026-12-10',
        'status'       => 'approved',
    ],
    [
        'id'           => 102,
        'code'         => 'DRV-APP-102',
        'recordType'   => 'application',
        'name'         => 'Hassan Mwinyi',
        'agentName'    => 'Example Agency',
        'region'       => 'Arusha',
        'contact'      => '+255713456789',
        'email'        => 'hassan@example.tz',
        'license'      => 'DL-882109',
        'verification' => 'Pending',
        'risk'         => 'Low',
        'date'         => '2026-12-13',
        'status'       => 'review',
    ],
    [
        'id'           => 103,
        'code'         => 'DRV-APP-103',
        'recordType'   => 'application',
        'name'         => 'Neema Juma',
        'agentName'    => 'Kilimanjaro EV Partners',
        'region'       => 'Kilimanjaro',
        'contact'      => '+255754321987',
        'email'        => 'neema@example.tz',
        'license'      => 'DL-554321',
        'verification' => 'Pending',
        'risk'         => 'Medium',
        'date'         => '2026-12-14',
        'status'       => 'draft',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="drivers-count"><?= count($drivers) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="driverFilterForm" onsubmit="return false;">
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
    <table id="driversTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Agent</th>
          <th>Region</th>
          <th>Contact</th>
          <th>Licence / ID</th>
          <th>Verification</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($drivers as $driver):
          $badgeClass = in_array($driver['status'], ['review', 'draft'], true) ? 'warn' : ($driver['status'] === 'rejected' ? 'fail' : '');
          $statusLabel = $driver['status'] === 'review' ? 'In review' : ucfirst($driver['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($driver['status']) ?>"
            data-region="<?= htmlspecialchars($driver['region']) ?>"
            data-risk="<?= htmlspecialchars($driver['risk']) ?>"
            data-date="<?= htmlspecialchars($driver['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($driver['code'] . ' ' . $driver['name'] . ' ' . $driver['agentName'] . ' ' . $driver['license'] . ' ' . $driver['contact'] . ' ' . $driver['region'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($driver['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($driver['name']) ?></strong></td>
            <td><?= htmlspecialchars($driver['agentName']) ?></td>
            <td><?= htmlspecialchars($driver['region']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($driver['contact']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($driver['license']) ?></td>
            <td><?= htmlspecialchars($driver['verification']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $driver['id'] ?>&recordType=<?= urlencode($driver['recordType']) ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $driver['id'] ?>&recordType=<?= urlencode($driver['recordType']) ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $driver['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $driver['id'] ?>&recordType=<?= urlencode($driver['recordType']) ?>&tab=audit" title="More">⋯</a>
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
    $('#driversTable tbody tr').each(function () {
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
    $('#drivers-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterRisk, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#driverFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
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

