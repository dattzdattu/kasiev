<?php
$base        = '../../';
$title       = 'Payments and receipts';
$activePage  = 'payments';
$crumb       = 'Finance';
$isListing   = true;
$bannerImage = $base . 'assets/images/person2.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Record payment</a>';

/* Static demo data (aligned with reference fields + kasiev.payments) */
$payments = [
    [
        'id'        => 1,
        'code'      => 'PAY-001',
        'name'      => 'Dattaraj · Lease Collection',
        'leaseCode' => 'LEASE-TEST-001',
        'saleCode'  => '',
        'channel'   => 'M-Pesa',
        'reference' => 'TEST-PAY-001',
        'region'    => 'Dar es Salaam',
        'amount'    => 3000,
        'date'      => '2026-12-10',
        'status'    => 'paid',
    ],
    [
        'id'        => 2,
        'code'      => 'PAY-002',
        'name'      => 'Dattaraj · Agent Collection',
        'leaseCode' => 'LEASE-TEST-001',
        'saleCode'  => '',
        'channel'   => 'M-Pesa',
        'reference' => 'TEST-PAY-002',
        'region'    => 'Dar es Salaam',
        'amount'    => 2000,
        'date'      => '2026-12-10',
        'status'    => 'paid',
    ],
    [
        'id'        => 3,
        'code'      => 'PAY-003',
        'name'      => 'Hassan Mwinyi · Pending Receipt',
        'leaseCode' => 'LSE-2026-002',
        'saleCode'  => '',
        'channel'   => 'Airtel Money',
        'reference' => 'AIR-2026-991',
        'region'    => 'Arusha',
        'amount'    => 240000,
        'date'      => '2026-12-14',
        'status'    => 'received',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="payments-count"><?= count($payments) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="paymentFilterForm" onsubmit="return false;">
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
            <option value="received" <?= $initialStatus === 'received' ? 'selected' : '' ?>>Received</option>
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
        <label>Category
          <select id="filterChannel">
            <option value="">All types</option>
            <option value="M-Pesa">M-Pesa</option>
            <option value="Airtel Money">Airtel Money</option>
            <option value="Mixx by Yas">Mixx by Yas</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="Cash">Cash</option>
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
    <table id="paymentsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Lease / Invoice</th>
          <th>Payment channel</th>
          <th>External reference</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $pay):
          $badgeClass = $pay['status'] === 'received' ? 'warn' : '';
          $linkedRef = $pay['leaseCode'] ?: $pay['saleCode'];
        ?>
          <tr
            data-status="<?= htmlspecialchars($pay['status']) ?>"
            data-region="<?= htmlspecialchars($pay['region']) ?>"
            data-channel="<?= htmlspecialchars($pay['channel']) ?>"
            data-date="<?= htmlspecialchars($pay['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($pay['code'] . ' ' . $pay['name'] . ' ' . $linkedRef . ' ' . $pay['reference'] . ' ' . $pay['channel'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($pay['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($pay['name']) ?></strong></td>
            <td class="ref-cell"><?= htmlspecialchars($linkedRef) ?></td>
            <td><?= htmlspecialchars($pay['channel']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($pay['reference']) ?></td>
            <td class="number-cell">TZS <?= number_format((float) $pay['amount']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($pay['date']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars(ucfirst($pay['status'])) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $pay['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $pay['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $pay['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $pay['id'] ?>&tab=audit" title="More">⋯</a>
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
    const ch = $('#filterChannel').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#paymentsTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!ch || $tr.data('channel') === ch)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, rg, ch, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#payments-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterChannel, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#paymentFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterChannel, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('Receipt PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

