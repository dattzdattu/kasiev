<?php
$base        = '../../';
$title       = 'Quotations';
$activePage  = 'quotes';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data (aligned with reference fields + kasiev.vehicle_quotations) */
$quotations = [
    [
        'id'            => 1,
        'code'          => 'QTE-534534234',
        'name'          => 'Fleet Supply Quote Q1',
        'agentName'     => 'Example Agency',
        'region'        => 'Dar es Salaam',
        'vehicleCount'  => 2,
        'amount'        => 13700000,
        'date'          => '2026-12-11',
        'due'           => '2026-12-20',
        'status'        => 'approved',
    ],
    [
        'id'            => 2,
        'code'          => 'QTE-TEST-001',
        'name'          => 'Four Vehicle Supply Quote',
        'agentName'     => 'Example Agency',
        'region'        => 'Dar es Salaam',
        'vehicleCount'  => 1,
        'amount'        => 6200000,
        'date'          => '2026-12-15',
        'due'           => '2026-12-20',
        'status'        => 'sent',
    ],
    [
        'id'            => 3,
        'code'          => 'QTE-2026-003',
        'name'          => 'Kilimanjaro Fleet Batch',
        'agentName'     => 'Kilimanjaro EV Partners',
        'region'        => 'Kilimanjaro',
        'vehicleCount'  => 3,
        'amount'        => 18600000,
        'date'          => '2026-12-14',
        'due'           => '2026-12-28',
        'status'        => 'draft',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="quotes-count"><?= count($quotations) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="quoteFilterForm" onsubmit="return false;">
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
            <option value="sent" <?= $initialStatus === 'sent' ? 'selected' : '' ?>>Sent</option>
            <option value="approved" <?= $initialStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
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
            <option value="Kilimanjaro EV Partners">Kilimanjaro EV Partners</option>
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
    <table id="quotesTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Agent application</th>
          <th class="number-cell">Vehicles</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Date</th>
          <th>Due date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($quotations as $quote):
          $badgeClass = $quote['status'] === 'draft' ? 'warn' : '';
          $statusLabel = ucfirst($quote['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($quote['status']) ?>"
            data-region="<?= htmlspecialchars($quote['region']) ?>"
            data-agent="<?= htmlspecialchars($quote['agentName']) ?>"
            data-date="<?= htmlspecialchars($quote['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($quote['code'] . ' ' . $quote['name'] . ' ' . $quote['agentName'] . ' ' . $quote['region'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($quote['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($quote['name']) ?></strong></td>
            <td><?= htmlspecialchars($quote['agentName']) ?></td>
            <td class="number-cell"><?= (int) $quote['vehicleCount'] ?></td>
            <td class="number-cell">TZS <?= number_format((float) $quote['amount']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($quote['date']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($quote['due']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $quote['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $quote['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $quote['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $quote['id'] ?>&tab=audit" title="More">⋯</a>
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
    $('#quotesTable tbody tr').each(function () {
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
    $('#quotes-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterAgent, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#quoteFilterForm').on('submit', function (e) {
    e.preventDefault();
    applyFilters();
  });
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

