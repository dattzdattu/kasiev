<?php
$base        = '../../';
$title       = 'Sales orders';
$activePage  = 'sales';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike-detail.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data (aligned with kasiev.vehicle_sales_orders) */
$salesOrders = [
    [
        'id'           => 1,
        'code'         => 'SO-00000001',
        'name'         => 'Fleet Supply Order Q1',
        'quoteCode'    => 'QTE-534534234',
        'agentName'    => 'Example Agency',
        'region'       => 'Dar es Salaam',
        'vehicleCount' => 2,
        'amount'       => 13700000,
        'deliveryDate' => '2026-12-18',
        'date'         => '2026-12-10',
        'status'       => 'completed',
    ],
    [
        'id'           => 2,
        'code'         => 'SO-00000002',
        'name'         => 'Four Vehicle Supply Order',
        'quoteCode'    => 'QTE-TEST-001',
        'agentName'    => 'Example Agency',
        'region'       => 'Dar es Salaam',
        'vehicleCount' => 1,
        'amount'       => 6200000,
        'deliveryDate' => '2026-12-22',
        'date'         => '2026-12-10',
        'status'       => 'confirmed',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="sales-count"><?= count($salesOrders) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="salesFilterForm" onsubmit="return false;">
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
            <option value="confirmed" <?= $initialStatus === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
            <option value="completed" <?= $initialStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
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
          <select id="filterAgent">
            <option value="">All types</option>
            <option value="Example Agency">Example Agency</option>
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
    <table id="salesTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Quotation</th>
          <th>Agent application</th>
          <th class="number-cell">Vehicles</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Delivery date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($salesOrders as $order):
          $badgeClass = $order['status'] === 'draft' ? 'warn' : '';
        ?>
          <tr
            data-status="<?= htmlspecialchars($order['status']) ?>"
            data-region="<?= htmlspecialchars($order['region']) ?>"
            data-agent="<?= htmlspecialchars($order['agentName']) ?>"
            data-date="<?= htmlspecialchars($order['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($order['code'] . ' ' . $order['name'] . ' ' . $order['quoteCode'] . ' ' . $order['agentName'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($order['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($order['name']) ?></strong></td>
            <td class="ref-cell"><?= htmlspecialchars($order['quoteCode']) ?></td>
            <td><?= htmlspecialchars($order['agentName']) ?></td>
            <td class="number-cell"><?= (int) $order['vehicleCount'] ?></td>
            <td class="number-cell">TZS <?= number_format((float) $order['amount']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($order['deliveryDate']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars(ucfirst($order['status'])) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $order['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $order['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $order['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $order['id'] ?>&tab=audit" title="More">⋯</a>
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
    const ag = $('#filterAgent').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#salesTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!ag || $tr.data('agent') === ag)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, rg, ag, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#sales-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterAgent, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#salesFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterAgent, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

