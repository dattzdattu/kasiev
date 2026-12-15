<?php
$base        = '../../';
$title       = 'Reports';
$activePage  = 'reports';
$crumb       = 'Reports';
$isListing   = true;
$bannerImage = $base . 'assets/images/person3.webp';
$actionsHtml = '';

$reportTypes = [
    'collections' => 'Collections',
    'arrears'     => 'Arrears',
    'agreements'  => 'Lease agreements',
    'agents'      => 'Agent applications',
    'vehicles'    => 'Vehicle inventory',
    'drivers'     => 'Drivers and verification',
];

$selectedReport = isset($_GET['type']) && array_key_exists($_GET['type'], $reportTypes) ? $_GET['type'] : 'collections';

$reportRows = [
    ['type' => 'collections', 'code' => 'PAY-001', 'name' => 'Dattaraj · Lease Collection',      'region' => 'Dar es Salaam', 'amount' => 3000,   'date' => '2026-12-10', 'status' => 'paid'],
    ['type' => 'collections', 'code' => 'PAY-002', 'name' => 'Dattaraj · Agent Collection',      'region' => 'Dar es Salaam', 'amount' => 2000,   'date' => '2026-12-10', 'status' => 'paid'],
    ['type' => 'collections', 'code' => 'PAY-003', 'name' => 'Hassan Mwinyi · Pending Receipt',  'region' => 'Arusha',        'amount' => 240000, 'date' => '2026-12-14', 'status' => 'received'],
    ['type' => 'arrears',     'code' => 'ARR-001', 'name' => 'Dattaraj · Overdue Instalments',   'region' => 'Dar es Salaam', 'amount' => 2000,   'date' => '2026-12-11', 'status' => 'assigned'],
    ['type' => 'arrears',     'code' => 'ARR-002', 'name' => 'Hassan Mwinyi · Follow-up',        'region' => 'Arusha',        'amount' => 240000, 'date' => '2026-12-13', 'status' => 'open'],
    ['type' => 'agreements',  'code' => 'LEASE-TEST-001', 'name' => 'Dattaraj · MM City E2 Lease','region' => 'Dar es Salaam', 'amount' => 10000,  'date' => '2026-12-08', 'status' => 'active'],
    ['type' => 'agents',      'code' => 'AGT-002', 'name' => 'Example Agency',                   'region' => 'Dar es Salaam', 'amount' => 0,      'date' => '2026-12-10', 'status' => 'approved'],
    ['type' => 'vehicles',    'code' => 'EV-001',  'name' => 'MM City E2 · T123ABC',             'region' => 'Dar es Salaam', 'amount' => 6200000,'date' => '2026-12-10', 'status' => 'reserved'],
    ['type' => 'drivers',     'code' => 'DRV-WN6AEGEKCS', 'name' => 'Dattaraj',                  'region' => 'Dar es Salaam', 'amount' => 0,      'date' => '2026-12-10', 'status' => 'approved'],
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <h3 id="reportTitle" style="margin-bottom:12px;"><?= htmlspecialchars($reportTypes[$selectedReport]) ?></h3>

  <form class="filterform compact-filter" id="reportFilterForm" onsubmit="return false;">
    <div class="filter-search" style="align-items:center;">
      <select id="reportType" name="module" aria-label="Report type" style="width:auto; min-width:210px; height:32px; min-height:0; padding:4px 8px; margin:0; font-size:.82rem;">
        <?php foreach ($reportTypes as $key => $label): ?>
          <option value="<?= htmlspecialchars($key) ?>" <?= $selectedReport === $key ? 'selected' : '' ?>>
            <?= htmlspecialchars($label) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <label>Search name, ID or reference
        <input type="search" id="filterSearch" placeholder="Search name, ID or reference">
      </label>
      <button type="submit" class="light-action" id="filterApplySearch">Search</button>
      <button type="button" class="light-action" id="filterClearTop" hidden>Clear filters</button>
    </div>

    <details class="more-filters">
      <summary id="filterSummary" style="position:absolute; inset:0 0 auto auto; margin-top:0;">Filters</summary>
      <div class="filtergrid">
        <label>Status
          <select id="filterStatus">
            <option value="">All statuses</option>
            <option value="paid">Paid</option>
            <option value="received">Received</option>
            <option value="open">Open</option>
            <option value="assigned">Assigned</option>
            <option value="active">Active</option>
            <option value="approved">Approved</option>
            <option value="reserved">Reserved</option>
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
</section>

<section class="panel listing-panel">
  <div class="heading">
    <div>
      <h3>Preview before export</h3>
      <span class="muted" id="reportPreviewMeta">0 Records</span>
    </div>
    <div class="row">
      <button type="button" class="light-action" id="exportCsvBtn">⇩ CSV</button>
      <button type="button" class="light-action" id="exportPdfBtn">⇩ PDF</button>
    </div>
  </div>

  <div class="tablebox aligned-table">
    <table id="reportsTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Region</th>
          <th class="number-cell">Amount (TZS)</th>
          <th>Date</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($reportRows as $row):
          $badgeClass = in_array($row['status'], ['received', 'open', 'assigned', 'reserved'], true) ? 'warn' : '';
        ?>
          <tr
            data-type="<?= htmlspecialchars($row['type']) ?>"
            data-status="<?= htmlspecialchars($row['status']) ?>"
            data-region="<?= htmlspecialchars($row['region']) ?>"
            data-date="<?= htmlspecialchars($row['date']) ?>"
            data-amount="<?= (float) $row['amount'] ?>"
            data-search="<?= htmlspecialchars(strtolower($row['code'] . ' ' . $row['name'] . ' ' . $row['region'] . ' ' . $row['status'])) ?>"
          >
            <td class="ref-cell"><?= htmlspecialchars($row['code']) ?></td>
            <td><strong class="record-name"><?= htmlspecialchars($row['name']) ?></strong></td>
            <td><?= htmlspecialchars($row['region']) ?></td>
            <td class="number-cell">TZS <?= number_format((float) $row['amount']) ?></td>
            <td class="date-cell"><?= htmlspecialchars($row['date']) ?></td>
            <td class="row-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  function fmtTzs(n) {
    return 'TZS ' + new Intl.NumberFormat('en-TZ').format(Math.round(n));
  }

  function applyReportFilters() {
    const type = $('#reportType').val();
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
    $('#reportTitle').text($('#reportType option:selected').text());

    let visible = 0;
    let totalAmount = 0;

    $('#reportsTable tbody tr').each(function () {
      const $tr = $(this);
      const d = $tr.data('date') || '';
      const show = ($tr.data('type') === type)
        && (!q || ($tr.data('search') || '').indexOf(q) !== -1)
        && (!st || $tr.data('status') === st)
        && (!rg || $tr.data('region') === rg)
        && (!from || d >= from)
        && (!to || d <= to);
      $tr.toggle(show);
      if (show) {
        visible++;
        totalAmount += Number($tr.data('amount')) || 0;
      }
    });

    const activeCount = [st, rg, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
    $('#reportPreviewMeta').text(visible + ' Records' + (totalAmount > 0 ? ' · ' + fmtTzs(totalAmount) : ''));
  }

  $('#reportType').on('change', applyReportFilters);
  $('#reportFilterForm').on('submit', function (e) { e.preventDefault(); applyReportFilters(); });
  $('#filterSearch').on('input', applyReportFilters);
  $('#filterStatus, #filterRegion, #filterFrom, #filterTo').on('change', applyReportFilters);
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterFrom, #filterTo').val('');
    applyReportFilters();
  });

  $('#exportCsvBtn').on('click', function () {
    const rows = [['Code', 'Name', 'Region', 'Amount', 'Date', 'Status']];
    $('#reportsTable tbody tr:visible').each(function () {
      const cells = $(this).find('td').map(function () {
        return '"' + $(this).text().trim().replace(/"/g, '""') + '"';
      }).get();
      rows.push(cells.join(','));
    });
    const blob = new Blob([rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'kasiev-' + $('#reportType').val() + '-report.csv';
    a.click();
    URL.revokeObjectURL(url);
  });

  $('#exportPdfBtn').on('click', function () {
    window.print();
  });

  applyReportFilters();
});
</script>
</body>
</html>

