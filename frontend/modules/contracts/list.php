<?php
$base        = '../../';
$title       = 'ENERSCI–Agent contracts';
$activePage  = 'contracts';
$crumb       = 'Leasing';
$isListing   = true;
$bannerImage = $base . 'assets/images/hero.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

$contracts = [
    [
        'id'        => 1,
        'code'      => 'CTR-001',
        'name'      => 'Example Agency Master Contract',
        'agentName' => 'Example Agency',
        'region'    => 'Dar es Salaam',
        'version'   => 'v1.0',
        'date'      => '2026-12-10',
        'due'       => '2027-12-09',
        'status'    => 'approved',
    ],
    [
        'id'        => 2,
        'code'      => 'CTR-002',
        'name'      => 'Kilimanjaro EV Partners Agreement',
        'agentName' => 'Kilimanjaro EV Partners',
        'region'    => 'Kilimanjaro',
        'version'   => 'v1.0',
        'date'      => '2026-12-14',
        'due'       => '2027-12-13',
        'status'    => 'review',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="contracts-count"><?= count($contracts) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="contractFilterForm" onsubmit="return false;">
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
            <option value="review" <?= $initialStatus === 'review' ? 'selected' : '' ?>>In review</option>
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
    <table id="contractsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Agent application</th>
          <th>Version</th>
          <th>Date</th>
          <th>Due date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($contracts as $ctr):
          $badgeClass = in_array($ctr['status'], ['review', 'draft'], true) ? 'warn' : '';
          $statusLabel = $ctr['status'] === 'review' ? 'In review' : ucfirst($ctr['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($ctr['status']) ?>"
            data-region="<?= htmlspecialchars($ctr['region']) ?>"
            data-date="<?= htmlspecialchars($ctr['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($ctr['code'] . ' ' . $ctr['name'] . ' ' . $ctr['agentName'] . ' ' . $ctr['version'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($ctr['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($ctr['name']) ?></strong></td>
            <td><?= htmlspecialchars($ctr['agentName']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($ctr['version']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($ctr['date']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($ctr['due']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $ctr['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $ctr['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $ctr['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $ctr['id'] ?>&tab=audit" title="More">⋯</a>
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
    $('#contractsTable tbody tr').each(function () {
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
    $('#contracts-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#contractFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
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

