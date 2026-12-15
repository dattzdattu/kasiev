<?php
$base        = '../../';
$title       = 'Lease agreements';
$activePage  = 'agreements';
$crumb       = 'Leasing';
$isListing   = true;
$bannerImage = $base . 'assets/images/person1.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data (aligned with reference fields + kasiev.leases) */
$agreements = [
    [
        'id'          => 1,
        'code'        => 'LEASE-TEST-001',
        'name'        => 'Dattaraj · MM City E2 Lease',
        'driverName'  => 'Dattaraj',
        'agentName'   => 'Example Agency',
        'vehicleName' => 'T123ABC · MM City E2',
        'region'      => 'Dar es Salaam',
        'plan'        => 'Custom',
        'amount'      => 10000,
        'installment' => 1000,
        'date'        => '2026-12-08',
        'status'      => 'active',
    ],
    [
        'id'          => 2,
        'code'        => 'LSE-2026-002',
        'name'        => 'Hassan Mwinyi · MM Cargo E3',
        'driverName'  => 'Hassan Mwinyi',
        'agentName'   => 'Example Agency',
        'vehicleName' => 'T3233ABC · MM Cargo E3',
        'region'      => 'Arusha',
        'plan'        => '24 months',
        'amount'      => 5760000,
        'installment' => 240000,
        'date'        => '2026-12-12',
        'status'      => 'approved',
    ],
    [
        'id'          => 3,
        'code'        => 'LSE-2026-003',
        'name'        => 'Neema Juma · MM City E2',
        'driverName'  => 'Neema Juma',
        'agentName'   => 'Kilimanjaro EV Partners',
        'vehicleName' => 'T 462 EVC · MM City E2',
        'region'      => 'Kilimanjaro',
        'plan'        => '12 months',
        'amount'      => 3600000,
        'installment' => 300000,
        'date'        => '2026-12-14',
        'status'      => 'draft',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="agreements-count"><?= count($agreements) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="agreementFilterForm" onsubmit="return false;">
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
            <option value="approved" <?= $initialStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="active" <?= $initialStatus === 'active' ? 'selected' : '' ?>>Active</option>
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
          <select id="filterPlan">
            <option value="">All types</option>
            <option value="Lump-sum purchase">Lump-sum purchase</option>
            <option value="12 months">12 months</option>
            <option value="24 months">24 months</option>
            <option value="36 months">36 months</option>
            <option value="Custom">Custom</option>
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
    <table id="agreementsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Driver</th>
          <th>Agent</th>
          <th>Vehicle</th>
          <th class="number-cell">Amount (TZS)</th>
          <th class="number-cell">Instalment (TZS)</th>
          <th>Start date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($agreements as $agreement):
          $badgeClass = $agreement['status'] === 'draft' ? 'warn' : '';
          $statusLabel = $agreement['status'] === 'complete' ? 'Completed' : ucfirst($agreement['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($agreement['status']) ?>"
            data-region="<?= htmlspecialchars($agreement['region']) ?>"
            data-plan="<?= htmlspecialchars($agreement['plan']) ?>"
            data-date="<?= htmlspecialchars($agreement['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($agreement['code'] . ' ' . $agreement['name'] . ' ' . $agreement['driverName'] . ' ' . $agreement['agentName'] . ' ' . $agreement['vehicleName'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($agreement['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($agreement['name']) ?></strong></td>
            <td><?= htmlspecialchars($agreement['driverName']) ?></td>
            <td><?= htmlspecialchars($agreement['agentName']) ?></td>
            <td><?= htmlspecialchars($agreement['vehicleName']) ?></td>
            <td class="number-cell">TZS <?= number_format((float) $agreement['amount']) ?></td>
            <td class="number-cell">TZS <?= number_format((float) $agreement['installment']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($agreement['date']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $agreement['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $agreement['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $agreement['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $agreement['id'] ?>&tab=schedule" title="Schedule">⋯</a>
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
    const pl = $('#filterPlan').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#agreementsTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!pl || $tr.data('plan') === pl)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, rg, pl, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#agreements-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterPlan, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#agreementFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterPlan, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

