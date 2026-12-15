<?php
$base        = '../../';
$title       = 'Support tickets';
$activePage  = 'support';
$crumb       = 'Administration';
$isListing   = true;
$bannerImage = $base . 'assets/images/person2.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data (aligned with reference fields + kasiev.driver_support_requests) */
$tickets = [
    [
        'id'       => 1,
        'code'     => 'SUP-001',
        'name'     => 'Dattaraj · Payment balance inquiry',
        'category' => 'Payments',
        'contact'  => '+255700123456',
        'priority' => 'Medium',
        'source'   => 'Driver app',
        'assignee' => 'Support Officer',
        'due'      => '2026-12-10',
        'status'   => 'complete',
    ],
    [
        'id'       => 2,
        'code'     => 'SUP-002',
        'name'     => 'Dattaraj · Vehicle breakdown incident',
        'category' => 'Breakdown',
        'contact'  => '+255700123456',
        'priority' => 'Critical',
        'source'   => 'Driver app',
        'assignee' => 'Fleet Supervisor',
        'due'      => '2026-12-15',
        'status'   => 'open',
    ],
    [
        'id'       => 3,
        'code'     => 'SUP-003',
        'name'     => 'Example Agency · Staff access request',
        'category' => 'Account access',
        'contact'  => '+255700000000',
        'priority' => 'Low',
        'source'   => 'Web portal',
        'assignee' => 'Enersci',
        'due'      => '2026-12-16',
        'status'   => 'assigned',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="support-count"><?= count($tickets) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="supportFilterForm" onsubmit="return false;">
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
        <label>Category
          <select id="filterCategory">
            <option value="">All types</option>
            <option value="Payments">Payments</option>
            <option value="Breakdown">Breakdown</option>
            <option value="Account access">Account access</option>
            <option value="Lease">Lease</option>
            <option value="Other">Other</option>
          </select>
        </label>
        <label>Priority
          <select id="filterPriority">
            <option value="">All priorities</option>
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
    <table id="supportTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Category</th>
          <th>Contact</th>
          <th>Priority</th>
          <th>Assigned to</th>
          <th>Due date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tickets as $t):
          $badgeClass = in_array($t['status'], ['open', 'assigned'], true) ? 'warn' : '';
          $statusLabel = $t['status'] === 'complete' ? 'Completed' : ucfirst($t['status']);
        ?>
          <tr
            data-status="<?= htmlspecialchars($t['status']) ?>"
            data-category="<?= htmlspecialchars($t['category']) ?>"
            data-priority="<?= htmlspecialchars($t['priority']) ?>"
            data-date="<?= htmlspecialchars($t['due']) ?>"
            data-search="<?= htmlspecialchars(strtolower($t['code'] . ' ' . $t['name'] . ' ' . $t['category'] . ' ' . $t['contact'] . ' ' . $t['assignee'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($t['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($t['name']) ?></strong></td>
            <td><?= htmlspecialchars($t['category']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($t['contact']) ?></td>
            <td><?= htmlspecialchars($t['priority']) ?></td>
            <td><?= htmlspecialchars($t['assignee']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($t['due']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $t['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $t['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $t['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $t['id'] ?>&tab=audit" title="More">⋯</a>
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
    const ct = $('#filterCategory').val();
    const pr = $('#filterPriority').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#supportTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!ct || $tr.data('category') === ct)
        && (!pr || $tr.data('priority') === pr)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, ct, pr, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#support-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterCategory, #filterPriority, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#supportFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterCategory, #filterPriority, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

