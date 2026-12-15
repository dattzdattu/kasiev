<?php
$base        = '../../';
$title       = 'Arrears and recovery';
$activePage  = 'arrears';
$crumb       = 'Finance';
$isListing   = true;
$bannerImage = $base . 'assets/images/person1.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

$arrears = [
    [
        'id'          => 1,
        'code'        => 'ARR-001',
        'name'        => 'Dattaraj · Overdue Instalments',
        'leaseCode'   => 'LEASE-TEST-001',
        'contact'     => '+255700123456',
        'region'      => 'Dar es Salaam',
        'priority'    => 'High',
        'amount'      => 2000,
        'due'         => '2026-12-11',
        'nextContact' => '2026-12-15',
        'status'      => 'assigned',
    ],
    [
        'id'          => 2,
        'code'        => 'ARR-002',
        'name'        => 'Hassan Mwinyi · Follow-up',
        'leaseCode'   => 'LSE-2026-002',
        'contact'     => '+255713456789',
        'region'      => 'Arusha',
        'priority'    => 'Medium',
        'amount'      => 240000,
        'due'         => '2026-12-13',
        'nextContact' => '2026-12-16',
        'status'      => 'open',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="arrears-count"><?= count($arrears) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="arrearsFilterForm" onsubmit="return false;">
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
            <option value="assigned" <?= $initialStatus === 'assigned' ? 'selected' : '' ?>>Assigned</option>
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
          <select id="filterPriority">
            <option value="">All types</option>
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>
            <option value="Critical">Critical</option>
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
    <table id="arrearsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Lease agreement</th>
          <th>Contact</th>
          <th>Priority</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Due date</th>
          <th>Next contact</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($arrears as $arr):
          $badgeClass = in_array($arr['status'], ['open', 'assigned'], true) ? 'warn' : '';
          $statusLabel = $arr['status'] === 'complete' ? 'Completed' : ucfirst($arr['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($arr['status']) ?>"
            data-region="<?= htmlspecialchars($arr['region']) ?>"
            data-priority="<?= htmlspecialchars($arr['priority']) ?>"
            data-date="<?= htmlspecialchars($arr['due']) ?>"
            data-search="<?= htmlspecialchars(strtolower($arr['code'] . ' ' . $arr['name'] . ' ' . $arr['leaseCode'] . ' ' . $arr['contact'] . ' ' . $arr['priority'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($arr['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($arr['name']) ?></strong></td>
            <td class="ref-cell"><?= htmlspecialchars($arr['leaseCode']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($arr['contact']) ?></td>
            <td><?= htmlspecialchars($arr['priority']) ?></td>
            <td class="number-cell">TZS <?= number_format((float) $arr['amount']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($arr['due']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($arr['nextContact']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $arr['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $arr['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $arr['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $arr['id'] ?>&tab=audit" title="More">⋯</a>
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
    const pr = $('#filterPriority').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#arrearsTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!pr || $tr.data('priority') === pr)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, rg, pr, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#arrears-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterPriority, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#arrearsFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterPriority, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

