<?php
$base        = '../../';
$title       = 'Vehicle handovers';
$activePage  = 'handovers';
$crumb       = 'Leasing';
$isListing   = true;
$bannerImage = $base . 'assets/images/hero.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data (aligned with reference fields) */
$handovers = [
    [
        'id'        => 1,
        'code'      => 'HDO-001',
        'name'      => 'Dattaraj · MM City E2 Handover',
        'leaseCode' => 'LEASE-TEST-001',
        'vehicle'   => 'T123ABC · MM City E2',
        'driver'    => 'Dattaraj',
        'region'    => 'Dar es Salaam',
        'condition' => 'New',
        'odometer'  => 562,
        'battery'   => 95,
        'date'      => '2026-12-08',
        'status'    => 'complete',
    ],
    [
        'id'        => 2,
        'code'      => 'HDO-002',
        'name'      => 'Hassan Mwinyi · MM Cargo E3 Handover',
        'leaseCode' => 'LSE-2026-002',
        'vehicle'   => 'T3233ABC · MM Cargo E3',
        'driver'    => 'Hassan Mwinyi',
        'region'    => 'Arusha',
        'condition' => 'Good',
        'odometer'  => 773,
        'battery'   => 84,
        'date'      => '2026-12-13',
        'status'    => 'ready',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="handovers-count"><?= count($handovers) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="handoverFilterForm" onsubmit="return false;">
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
            <option value="ready" <?= $initialStatus === 'ready' ? 'selected' : '' ?>>Ready</option>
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
          <select id="filterCondition">
            <option value="">All types</option>
            <option value="New">New</option>
            <option value="Good">Good</option>
            <option value="Inspection required">Inspection required</option>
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
    <table id="handoversTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Lease agreement</th>
          <th>Vehicle</th>
          <th>Driver</th>
          <th class="number-cell">Odometer (km)</th>
          <th class="number-cell">Battery (%)</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($handovers as $hdo):
          $badgeClass = $hdo['status'] === 'draft' ? 'warn' : '';
          $statusLabel = $hdo['status'] === 'complete' ? 'Completed' : ucfirst($hdo['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($hdo['status']) ?>"
            data-region="<?= htmlspecialchars($hdo['region']) ?>"
            data-condition="<?= htmlspecialchars($hdo['condition']) ?>"
            data-date="<?= htmlspecialchars($hdo['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($hdo['code'] . ' ' . $hdo['name'] . ' ' . $hdo['leaseCode'] . ' ' . $hdo['vehicle'] . ' ' . $hdo['driver'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($hdo['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($hdo['name']) ?></strong></td>
            <td class="ref-cell"><?= htmlspecialchars($hdo['leaseCode']) ?></td>
            <td><?= htmlspecialchars($hdo['vehicle']) ?></td>
            <td><?= htmlspecialchars($hdo['driver']) ?></td>
            <td class="number-cell"><?= number_format((int) $hdo['odometer']) ?></td>
            <td class="number-cell"><?= (int) $hdo['battery'] ?>%</td>
            <td class="date-cell"><?= htmlspecialchars($hdo['date']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $hdo['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $hdo['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $hdo['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $hdo['id'] ?>&tab=audit" title="More">⋯</a>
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
    const cd = $('#filterCondition').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#handoversTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!cd || $tr.data('condition') === cd)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, rg, cd, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#handovers-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterCondition, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#handoverFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterCondition, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

