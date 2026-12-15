<?php
$base        = '../../';
$title       = 'Clearance and ownership';
$activePage  = 'clearance';
$crumb       = 'Leasing';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike-detail.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

$clearances = [
    [
        'id'           => 1,
        'code'         => 'OWN-001',
        'name'         => 'Dattaraj · Title Transfer',
        'leaseCode'    => 'LEASE-TEST-001',
        'vehicle'      => 'T123ABC · MM City E2',
        'driver'       => 'Dattaraj',
        'region'       => 'Dar es Salaam',
        'amount'       => 10000,
        'transferDate' => '2026-12-18',
        'date'         => '2026-12-14',
        'status'       => 'review',
    ],
    [
        'id'           => 2,
        'code'         => 'OWN-002',
        'name'         => 'Asha Mussa · Title Transfer',
        'leaseCode'    => 'LSE-2025-088',
        'vehicle'      => 'T 460 EVC · MM City E2',
        'driver'       => 'Asha Mussa',
        'region'       => 'Arusha',
        'amount'       => 5760000,
        'transferDate' => '2026-12-01',
        'date'         => '2026-11-28',
        'status'       => 'complete',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="clearance-count"><?= count($clearances) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="clearanceFilterForm" onsubmit="return false;">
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
            <option value="review" <?= $initialStatus === 'review' ? 'selected' : '' ?>>In review</option>
            <option value="approved" <?= $initialStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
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
    <table id="clearanceTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Lease agreement</th>
          <th>Vehicle</th>
          <th>Driver</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Transfer date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($clearances as $item):
          $badgeClass = $item['status'] === 'review' ? 'warn' : '';
          $statusLabel = $item['status'] === 'review' ? 'In review' : ($item['status'] === 'complete' ? 'Completed' : ucfirst($item['status']));
        ?>
          <tr
            data-status="<?= htmlspecialchars($item['status']) ?>"
            data-region="<?= htmlspecialchars($item['region']) ?>"
            data-date="<?= htmlspecialchars($item['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($item['code'] . ' ' . $item['name'] . ' ' . $item['leaseCode'] . ' ' . $item['vehicle'] . ' ' . $item['driver'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($item['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($item['name']) ?></strong></td>
            <td class="ref-cell"><?= htmlspecialchars($item['leaseCode']) ?></td>
            <td><?= htmlspecialchars($item['vehicle']) ?></td>
            <td><?= htmlspecialchars($item['driver']) ?></td>
            <td class="number-cell">TZS <?= number_format((float) $item['amount']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($item['transferDate']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $item['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $item['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $item['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $item['id'] ?>&tab=audit" title="More">⋯</a>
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
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#clearanceTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, rg, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#clearance-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#clearanceFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

