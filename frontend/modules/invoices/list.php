<?php
$base        = '../../';
$title       = 'Invoices';
$activePage  = 'invoices';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data */
$invoices = [
    [
        'id'         => 1,
        'code'       => 'INV-00000001',
        'name'       => 'Fleet Supply Invoice Q1',
        'orderCode'  => 'SO-00000001',
        'agentName'  => 'Example Agency',
        'region'     => 'Dar es Salaam',
        'method'     => 'Bank Transfer',
        'amount'     => 13700000,
        'date'       => '2026-12-10',
        'due'        => '2026-12-24',
        'status'     => 'paid',
    ],
    [
        'id'         => 2,
        'code'       => 'INV-00000002',
        'name'       => 'Four Vehicle Supply Invoice',
        'orderCode'  => 'SO-00000002',
        'agentName'  => 'Example Agency',
        'region'     => 'Dar es Salaam',
        'method'     => 'M-Pesa',
        'amount'     => 6200000,
        'date'       => '2026-12-12',
        'due'        => '2026-12-26',
        'status'     => 'sent',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="invoices-count"><?= count($invoices) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="invoiceFilterForm" onsubmit="return false;">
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
            <option value="paid" <?= $initialStatus === 'paid' ? 'selected' : '' ?>>Paid</option>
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
          <select id="filterMethod">
            <option value="">All types</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="M-Pesa">M-Pesa</option>
            <option value="Airtel Money">Airtel Money</option>
            <option value="Mixx by Yas">Mixx by Yas</option>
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
    <table id="invoicesTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Sales order</th>
          <th>Agent application</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Date</th>
          <th>Due date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($invoices as $inv):
          $badgeClass = $inv['status'] === 'draft' ? 'warn' : '';
          $statusLabel = $inv['status'] === 'complete' ? 'Completed' : ucfirst($inv['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($inv['status']) ?>"
            data-region="<?= htmlspecialchars($inv['region']) ?>"
            data-method="<?= htmlspecialchars($inv['method']) ?>"
            data-date="<?= htmlspecialchars($inv['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($inv['code'] . ' ' . $inv['name'] . ' ' . $inv['orderCode'] . ' ' . $inv['agentName'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($inv['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($inv['name']) ?></strong></td>
            <td class="ref-cell"><?= htmlspecialchars($inv['orderCode']) ?></td>
            <td><?= htmlspecialchars($inv['agentName']) ?></td>
            <td class="number-cell">TZS <?= number_format((float) $inv['amount']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($inv['date']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($inv['due']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $inv['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $inv['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $inv['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $inv['id'] ?>&tab=audit" title="More">⋯</a>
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
    const md = $('#filterMethod').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#invoicesTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!md || $tr.data('method') === md)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, rg, md, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#invoices-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterMethod, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#invoiceFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterMethod, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

