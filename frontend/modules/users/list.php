<?php
$base        = '../../';
$title       = 'Users';
$activePage  = 'users';
$crumb       = 'Administration';
$isListing   = true;
$bannerImage = $base . 'assets/images/person3.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';

/* Static demo data (aligned with kasiev.users & reference fields) */
$users = [
    [
        'id'      => 1,
        'code'    => 'USR-001',
        'name'    => 'Enersci',
        'email'   => 'superadmin@gmail.com',
        'role'    => 'Superadmin',
        'region'  => 'Dar es Salaam',
        'contact' => '+255700000001',
        'mfa'     => 'Enrolled',
        'date'    => '2026-12-10',
        'status'  => 'active',
    ],
    [
        'id'      => 2,
        'code'    => 'USR-002',
        'name'    => 'Agency Owner',
        'email'   => 'agent@gmail.com',
        'role'    => 'Agent Admin / Owner',
        'region'  => 'Dar es Salaam',
        'contact' => '+255700000000',
        'mfa'     => 'Enrolled',
        'date'    => '2026-12-10',
        'status'  => 'active',
    ],
    [
        'id'      => 4,
        'code'    => 'USR-004',
        'name'    => 'Test Collection Agent',
        'email'   => 'collector@gmail.com',
        'role'    => 'Collection Agent',
        'region'  => 'Dar es Salaam',
        'contact' => '+255712345678',
        'mfa'     => 'Pending',
        'date'    => '2026-12-10',
        'status'  => 'active',
    ],
    [
        'id'      => 5,
        'code'    => 'USR-005',
        'name'    => 'Test Agent Manager',
        'email'   => 'manager@gmail.com',
        'role'    => 'Manager',
        'region'  => 'Dar es Salaam',
        'contact' => '+255712345678',
        'mfa'     => 'Pending',
        'date'    => '2026-12-10',
        'status'  => 'draft',
    ],
];

$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="users-count"><?= count($users) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="userFilterForm" onsubmit="return false;">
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
            <option value="active" <?= $initialStatus === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="disabled" <?= $initialStatus === 'disabled' ? 'selected' : '' ?>>Disabled</option>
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
          <select id="filterRole">
            <option value="">All types</option>
            <option value="Superadmin">Superadmin</option>
            <option value="Agent Admin / Owner">Agent Admin / Owner</option>
            <option value="Manager">Manager</option>
            <option value="Collection Agent">Collection Agent</option>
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
    <table id="usersTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Region</th>
          <th>Contact</th>
          <th>Two-factor</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $usr):
          $badgeClass = $usr['status'] === 'draft' ? 'warn' : ($usr['status'] === 'disabled' ? 'fail' : '');
        ?>
          <tr
            data-status="<?= htmlspecialchars($usr['status']) ?>"
            data-region="<?= htmlspecialchars($usr['region']) ?>"
            data-role="<?= htmlspecialchars($usr['role']) ?>"
            data-date="<?= htmlspecialchars($usr['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($usr['code'] . ' ' . $usr['name'] . ' ' . $usr['email'] . ' ' . $usr['role'] . ' ' . $usr['contact'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($usr['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($usr['name']) ?></strong></td>
            <td><?= htmlspecialchars($usr['email']) ?></td>
            <td><?= htmlspecialchars($usr['role']) ?></td>
            <td><?= htmlspecialchars($usr['region']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($usr['contact']) ?></td>
            <td><?= htmlspecialchars($usr['mfa']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars(ucfirst($usr['status'])) ?></span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $usr['id'] ?>">Open</a>
              <a class="row-open row-action-icon" href="new.php?id=<?= (int) $usr['id'] ?>" title="Edit" aria-label="Edit">✎</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $usr['id'] ?>" title="Download PDF">PDF</button>
              <a class="row-open" href="view.php?id=<?= (int) $usr['id'] ?>&tab=audit" title="More">⋯</a>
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
    const rl = $('#filterRole').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#usersTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!rl || $tr.data('role') === rl)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [st, rg, rl, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#users-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterStatus, #filterRegion, #filterRole, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#userFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterStatus, #filterRegion, #filterRole, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

