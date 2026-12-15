<?php
$base        = '../../';
$title       = 'Vehicle inventory';
$activePage  = 'vehicles';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike-detail.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data (aligned with reference fields + kasiev.vehicles) */
$vehicles = [
    [
        'id'        => 1,
        'code'      => 'EV-001',
        'name'      => 'MM City E2',
        'model'     => 'MM City E2',
        'plate'     => 'T123ABC',
        'vin'       => 'VIN-TEST-001',
        'region'    => 'Dar es Salaam',
        'condition' => 'New',
        'battery'   => 95,
        'odometer'  => 562,
        'date'      => '2026-12-10',
        'status'    => 'reserved',
    ],
    [
        'id'        => 2,
        'code'      => 'EV-002',
        'name'      => 'MM Cargo E3',
        'model'     => 'MM Cargo E3',
        'plate'     => 'T3233ABC',
        'vin'       => 'VIN456434',
        'region'    => 'Dar es Salaam',
        'condition' => 'Good',
        'battery'   => 84,
        'odometer'  => 773,
        'date'      => '2026-12-10',
        'status'    => 'ready',
    ],
    [
        'id'        => 3,
        'code'      => 'EV-003',
        'name'      => 'MM City E2',
        'model'     => 'MM City E2',
        'plate'     => 'T 462 EVC',
        'vin'       => 'MMDEMO26TZ102402',
        'region'    => 'Arusha',
        'condition' => 'New',
        'battery'   => 100,
        'odometer'  => 120,
        'date'      => '2026-12-12',
        'status'    => 'complete',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="vehicles-count"><?= count($vehicles) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="vehicleFilterForm" onsubmit="return false;">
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
            <option value="ready" <?= $initialStatus === 'ready' ? 'selected' : '' ?>>Ready</option>
            <option value="reserved" <?= $initialStatus === 'reserved' ? 'selected' : '' ?>>Reserved</option>
            <option value="complete" <?= $initialStatus === 'complete' ? 'selected' : '' ?>>Completed</option>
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
          <select id="filterCategory">
            <option value="">All types</option>
            <option value="MM City E2">MM City E2</option>
            <option value="MM Cargo E3">MM Cargo E3</option>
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
    <table id="vehiclesTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Registration plate</th>
          <th>Chassis / VIN</th>
          <th>Region</th>
          <th class="number-cell">Battery (%)</th>
          <th class="number-cell">Odometer (km)</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($vehicles as $vehicle):
          $badgeClass = $vehicle['status'] === 'reserved' ? 'warn' : '';
          $statusLabel = $vehicle['status'] === 'complete' ? 'Completed' : ucfirst($vehicle['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($vehicle['status']) ?>"
            data-region="<?= htmlspecialchars($vehicle['region']) ?>"
            data-category="<?= htmlspecialchars($vehicle['model']) ?>"
            data-date="<?= htmlspecialchars($vehicle['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($vehicle['code'] . ' ' . $vehicle['name'] . ' ' . $vehicle['plate'] . ' ' . $vehicle['vin'] . ' ' . $vehicle['region'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($vehicle['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($vehicle['name']) ?></strong></td>
            <td class="ref-cell"><?= htmlspecialchars($vehicle['plate']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($vehicle['vin']) ?></td>
            <td><?= htmlspecialchars($vehicle['region']) ?></td>
            <td class="number-cell"><?= (int) $vehicle['battery'] ?>%</td>
            <td class="number-cell"><?= number_format((int) $vehicle['odometer']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $vehicle['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $vehicle['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $vehicle['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $vehicle['id'] ?>&tab=audit" title="More">⋯</a>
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
    const cat = $('#filterCategory').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#vehiclesTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!cat || $tr.data('category') === cat)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, rg, cat, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#vehicles-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterCategory, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#vehicleFilterForm').on('submit', function (e) {
    e.preventDefault();
    applyFilters();
  });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterCategory, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

