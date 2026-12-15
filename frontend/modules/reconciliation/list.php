<?php
$base        = '../../';
$title       = 'Reconciliation';
$activePage  = 'reconciliation';
$crumb       = 'Finance';
$isListing   = true;
$bannerImage = $base . 'assets/images/person3.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Start reconciliation</a>';

$reconciliations = [
    [
        'id'        => 1,
        'code'      => 'REC-001',
        'name'      => 'PAY-001 · M-Pesa Settlement',
        'payCode'   => 'PAY-001',
        'statement' => 'MPESA-STMT-20261210',
        'channel'   => 'M-Pesa',
        'region'    => 'Dar es Salaam',
        'amount'    => 3000,
        'variance'  => 0,
        'date'      => '2026-12-10',
        'status'    => 'matched',
    ],
    [
        'id'        => 2,
        'code'      => 'REC-002',
        'name'      => 'PAY-003 · Airtel Variance Check',
        'payCode'   => 'PAY-003',
        'statement' => 'AIR-STMT-20261214',
        'channel'   => 'Airtel Money',
        'region'    => 'Arusha',
        'amount'    => 240000,
        'variance'  => -2000,
        'date'      => '2026-12-14',
        'status'    => 'exception',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="reconciliation-count"><?= count($reconciliations) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="recFilterForm" onsubmit="return false;">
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
            <option value="exception" <?= $initialStatus === 'exception' ? 'selected' : '' ?>>Exception</option>
            <option value="matched" <?= $initialStatus === 'matched' ? 'selected' : '' ?>>Matched</option>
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
    <table id="recTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Payment</th>
          <th>Statement reference</th>
          <th>Payment channel</th>
          <th class="number-cell">Amount (TZS)</th>
          <th class="number-cell">Variance (TZS)</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($reconciliations as $rec):
          $badgeClass = in_array($rec['status'], ['review', 'exception'], true) ? 'warn' : '';
          $statusLabel = $rec['status'] === 'review' ? 'In review' : ucfirst($rec['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($rec['status']) ?>"
            data-region="<?= htmlspecialchars($rec['region']) ?>"
            data-channel="<?= htmlspecialchars($rec['channel']) ?>"
            data-date="<?= htmlspecialchars($rec['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($rec['code'] . ' ' . $rec['name'] . ' ' . $rec['payCode'] . ' ' . $rec['statement'] . ' ' . $rec['channel'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($rec['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($rec['name']) ?></strong></td>
            <td class="ref-cell"><?= htmlspecialchars($rec['payCode']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($rec['statement']) ?></td>
            <td><?= htmlspecialchars($rec['channel']) ?></td>
            <td class="number-cell">TZS <?= number_format((float) $rec['amount']) ?></td>
            <td class="number-cell">TZS <?= number_format((float) $rec['variance']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($rec['date']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $rec['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $rec['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $rec['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $rec['id'] ?>&tab=audit" title="More">⋯</a>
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
    $('#recTable tbody tr').each(function () {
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
    $('#reconciliation-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterChannel, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#recFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterChannel, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

