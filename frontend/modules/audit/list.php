<?php
$base        = '../../';
$title       = 'Audit trail';
$activePage  = 'audit';
$crumb       = 'Administration';
$isListing   = true;
$bannerImage = $base . 'assets/images/person3.webp';
$actionsHtml = ''; /* Audit trail is GET-only */

/* Static demo data (aligned with kasiev.audit_events & reference fields) */
$auditEvents = [
    [
        'id'        => 21,
        'code'      => 'AUD-021',
        'name'      => 'driver.payment_collected',
        'role'      => 'Collection Agent',
        'reference' => 'PAY-002',
        'date'      => '2026-12-10',
        'action'    => 'driver.payment_collected',
        'actor'     => 'Test Collection Agent',
        'entity'    => 'Payment',
        'before'    => 'Received',
        'after'     => 'Paid',
        'notes'     => 'Collected TZS 2,000 via M-Pesa',
    ],
    [
        'id'        => 17,
        'code'      => 'AUD-017',
        'name'      => 'vehicle_quotation.approved_and_transferred',
        'role'      => 'Agent Admin / Owner',
        'reference' => 'QTE-534534234',
        'date'      => '2026-12-10',
        'action'    => 'vehicle_quotation.approved_and_transferred',
        'actor'     => 'Agency Owner',
        'entity'    => 'VehicleQuotation',
        'before'    => 'Sent',
        'after'     => 'Approved',
        'notes'     => 'Sales order SO-00000001 created',
    ],
    [
        'id'        => 9,
        'code'      => 'AUD-009',
        'name'      => 'driver.lease_assigned',
        'role'      => 'Agent Admin / Owner',
        'reference' => 'LEASE-TEST-001',
        'date'      => '2026-12-10',
        'action'    => 'driver.lease_assigned',
        'actor'     => 'Agency Owner',
        'entity'    => 'Lease',
        'before'    => 'Approved',
        'after'     => 'Active',
        'notes'     => 'Driver Dattaraj assigned to T123ABC',
    ],
];

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="audit-count"><?= count($auditEvents) ?></small></h3>
  </div>

  <form class="filterform compact-filter" id="auditFilterForm" onsubmit="return false;">
    <div class="filter-search">
      <label>Search name, ID or reference
        <input type="search" id="filterSearch" placeholder="Search name, ID or reference">
      </label>
      <button type="submit" class="light-action" id="filterApplySearch">Search</button>
      <button type="button" class="light-action" id="filterClearTop" hidden>Clear filters</button>
    </div>

    <details class="more-filters">
      <summary id="filterSummary">Filters</summary>
      <div class="filtergrid">
        <label>Category
          <select id="filterEntity">
            <option value="">All types</option>
            <option value="Payment">Payment</option>
            <option value="VehicleQuotation">VehicleQuotation</option>
            <option value="Lease">Lease</option>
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
    <table id="auditTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Date</th>
          <th>Actor</th>
          <th>Role</th>
          <th>Action</th>
          <th>Record type</th>
          <th>External reference</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($auditEvents as $ev): ?>
          <tr
            data-entity="<?= htmlspecialchars($ev['entity']) ?>"
            data-date="<?= htmlspecialchars($ev['date']) ?>"
            data-search="<?= htmlspecialchars(strtolower($ev['code'] . ' ' . $ev['actor'] . ' ' . $ev['action'] . ' ' . $ev['entity'] . ' ' . $ev['reference'] . ' ' . $ev['notes'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($ev['code']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($ev['date']) ?></td>
            <td><?= htmlspecialchars($ev['actor']) ?></td>
            <td><?= htmlspecialchars($ev['role']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($ev['action']) ?></strong></td>
            <td><?= htmlspecialchars($ev['entity']) ?></td>
            <td class="ref-cell"><?= htmlspecialchars($ev['reference']) ?></td>
            <td class="row-status"><span class="badge">Completed</span></td>
            <td class="actions">
              <a class="row-open" href="view.php?id=<?= (int) $ev['id'] ?>">Open</a>
              <button type="button" class="row-open" data-act="pdf" data-id="<?= (int) $ev['id'] ?>" title="Download PDF">PDF</button>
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
    const en = $('#filterEntity').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    let visible = 0;
    $('#auditTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!en || $tr.data('entity') === en)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) visible++;
    });

    const activeCount = [en, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#audit-count').text(visible);
  }

  function clearFilters() {
    $('#filterSearch, #filterEntity, #filterFrom, #filterTo').val('');
    applyFilters();
  }

  $('#auditFilterForm').on('submit', function (e) { e.preventDefault(); applyFilters(); });
  $('#filterSearch').on('input', applyFilters);
  $('#filterEntity, #filterFrom, #filterTo').on('change', applyFilters);
  $('#filterClear, #filterClearTop').on('click', clearFilters);
  $('[data-act="pdf"]').on('click', function () {
    $('#toast').text('PDF export is available after API integration.');
  });

  applyFilters();
});
</script>
</body>
</html>

