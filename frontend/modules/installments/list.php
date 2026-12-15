<?php
$base        = '../../';
$title       = 'Instalment schedule';
$activePage  = 'installments';
$crumb       = 'Finance';
$isListing   = true;
$bannerImage = $base . 'assets/images/person2.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data (aligned with reference fields + kasiev.installments) */
$installments = [
    [
        'id'           => 1,
        'code'         => 'DUE-001',
        'name'         => 'Dattaraj · 1/10',
        'leaseCode'    => 'LEASE-TEST-001',
        'driverName'   => 'Dattaraj',
        'region'       => 'Dar es Salaam',
        'sequence'     => 1,
        'amount'       => 1000,
        'due'          => '2026-12-08',
        'expectedDate' => '2026-12-08',
        'status'       => 'paid',
    ],
    [
        'id'           => 2,
        'code'         => 'DUE-002',
        'name'         => 'Dattaraj · 2/10',
        'leaseCode'    => 'LEASE-TEST-001',
        'driverName'   => 'Dattaraj',
        'region'       => 'Dar es Salaam',
        'sequence'     => 2,
        'amount'       => 1000,
        'due'          => '2026-12-09',
        'expectedDate' => '2026-12-09',
        'status'       => 'paid',
    ],
    [
        'id'           => 4,
        'code'         => 'DUE-004',
        'name'         => 'Dattaraj · 4/10',
        'leaseCode'    => 'LEASE-TEST-001',
        'driverName'   => 'Dattaraj',
        'region'       => 'Dar es Salaam',
        'sequence'     => 4,
        'amount'       => 1000,
        'due'          => '2026-12-11',
        'expectedDate' => '2026-12-11',
        'status'       => 'overdue',
    ],
    [
        'id'           => 7,
        'code'         => 'DUE-007',
        'name'         => 'Dattaraj · 7/10',
        'leaseCode'    => 'LEASE-TEST-001',
        'driverName'   => 'Dattaraj',
        'region'       => 'Dar es Salaam',
        'sequence'     => 7,
        'amount'       => 1000,
        'due'          => '2026-12-14',
        'expectedDate' => '2026-12-14',
        'status'       => 'open',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="installments-count"><?= count($installments) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="installmentFilterForm" onsubmit="return false;">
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
            <option value="open" <?= $initialStatus === 'open' ? 'selected' : '' ?>>Open</option>
            <option value="overdue" <?= $initialStatus === 'overdue' ? 'selected' : '' ?>>Overdue</option>
            <option value="paid" <?= $initialStatus === 'paid' ? 'selected' : '' ?>>Paid</option>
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
    <table id="installmentsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Lease agreement</th>
          <th class="number-cell">Instalment #</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Due date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($installments as $inst):
          $badgeClass = in_array($inst['status'], ['open', 'overdue'], true) ? 'warn' : '';
        ?>
          <tr
            data-status="<?= htmlspecialchars($inst['status']) ?>"
            data-region="<?= htmlspecialchars($inst['region']) ?>"
            data-date="<?= htmlspecialchars($inst['due']) ?>"
            data-search="<?= htmlspecialchars(strtolower($inst['code'] . ' ' . $inst['name'] . ' ' . $inst['leaseCode'] . ' ' . $inst['driverName'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($inst['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($inst['name']) ?></strong></td>
            <td class="ref-cell"><?= htmlspecialchars($inst['leaseCode']) ?></td>
            <td class="number-cell"><?= (int) $inst['sequence'] ?></td>
            <td class="number-cell">TZS <?= number_format((float) $inst['amount']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($inst['due']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars(ucfirst($inst['status'])) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $inst['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $inst['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $inst['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $inst['id'] ?>&tab=audit" title="More">⋯</a>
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
    $('#installmentsTable tbody tr').each(function () {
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
    $('#installments-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#installmentFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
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

