<?php
$base        = '../../';
$title       = 'Master data';
$activePage  = 'masters';
$crumb       = 'Administration';
$isListing   = true;
$bannerImage = $base . 'assets/images/person3.webp';

$masterTypes = [
    'regions'            => 'Regions',
    'districts'          => 'District',
    'vehicle_models'     => 'Vehicle model',
    'support_categories' => 'Support category',
    'roles'              => 'Role',
    'terms'              => 'Terms and condition',
];

$selectedType = isset($_GET['type']) && array_key_exists($_GET['type'], $masterTypes) ? $_GET['type'] : 'regions';
$actionsHtml  = '<a class="light-action" id="addMasterBtn" href="new.php?type=' . urlencode($selectedType) . '">＋ Add record</a>';

$masterSchemas = [
    'regions' => [
        'columns' => ['Code', 'Name', 'Country', 'Status', 'Actions'],
        'filterLabel' => 'Country',
        'filterOptions' => ['TZ'],
        'rows' => [
            ['id' => 1, 'code' => 'REG-DSM', 'name' => 'Dar es Salaam', 'extra1' => 'TZ', 'extra2' => '', 'filterVal' => 'TZ', 'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 2, 'code' => 'REG-DOD', 'name' => 'Dodoma',        'extra1' => 'TZ', 'extra2' => '', 'filterVal' => 'TZ', 'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 3, 'code' => 'REG-ARS', 'name' => 'Arusha',        'extra1' => 'TZ', 'extra2' => '', 'filterVal' => 'TZ', 'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 4, 'code' => 'REG-MWZ', 'name' => 'Mwanza',        'extra1' => 'TZ', 'extra2' => '', 'filterVal' => 'TZ', 'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 8, 'code' => 'REG-KLM', 'name' => 'Kilimanjaro',   'extra1' => 'TZ', 'extra2' => '', 'filterVal' => 'TZ', 'date' => '2026-12-10', 'status' => 'active'],
        ],
    ],
    'districts' => [
        'columns' => ['Code', 'Name', 'Region', 'Status', 'Actions'],
        'filterLabel' => 'Region',
        'filterOptions' => ['Dar es Salaam', 'Arusha', 'Kilimanjaro'],
        'rows' => [
            ['id' => 11, 'code' => 'DST-ILA', 'name' => 'Ilala',        'extra1' => 'Dar es Salaam', 'extra2' => '', 'filterVal' => 'Dar es Salaam', 'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 12, 'code' => 'DST-KIN', 'name' => 'Kinondoni',    'extra1' => 'Dar es Salaam', 'extra2' => '', 'filterVal' => 'Dar es Salaam', 'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 13, 'code' => 'DST-ARU', 'name' => 'Arusha Urban', 'extra1' => 'Arusha',        'extra2' => '', 'filterVal' => 'Arusha',        'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 14, 'code' => 'DST-MSH', 'name' => 'Moshi Urban',  'extra1' => 'Kilimanjaro',   'extra2' => '', 'filterVal' => 'Kilimanjaro',   'date' => '2026-12-11', 'status' => 'active'],
        ],
    ],
    'vehicle_models' => [
        'columns' => ['Code', 'Model name', 'Manufacturer', 'Default price (TZS)', 'Status', 'Actions'],
        'filterLabel' => 'Manufacturer',
        'filterOptions' => ['ENERSCI Motors', 'Toyota'],
        'rows' => [
            ['id' => 21, 'code' => 'MOD-E2',  'name' => 'MM City E2',  'extra1' => 'ENERSCI Motors', 'extra2' => 'TZS 6,200,000', 'filterVal' => 'ENERSCI Motors', 'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 22, 'code' => 'MOD-E3',  'name' => 'MM Cargo E3', 'extra1' => 'ENERSCI Motors', 'extra2' => 'TZS 7,500,000', 'filterVal' => 'ENERSCI Motors', 'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 23, 'code' => 'MOD-VTZ', 'name' => 'Vitz',        'extra1' => 'Toyota',         'extra2' => 'TZS 6,200,000', 'filterVal' => 'Toyota',         'date' => '2026-12-10', 'status' => 'active'],
        ],
    ],
    'support_categories' => [
        'columns' => ['Code', 'Category name', 'Ticket type', 'Default priority', 'Status', 'Actions'],
        'filterLabel' => 'Ticket type',
        'filterOptions' => ['Support', 'Incident'],
        'rows' => [
            ['id' => 31, 'code' => 'SUP-PAY', 'name' => 'Payments',  'extra1' => 'Support',  'extra2' => 'Medium',   'filterVal' => 'Support',  'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 32, 'code' => 'SUP-LSE', 'name' => 'Lease',     'extra1' => 'Support',  'extra2' => 'Medium',   'filterVal' => 'Support',  'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 33, 'code' => 'INC-BRK', 'name' => 'Breakdown', 'extra1' => 'Incident', 'extra2' => 'Critical', 'filterVal' => 'Incident', 'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 34, 'code' => 'INC-ACC', 'name' => 'Accident',  'extra1' => 'Incident', 'extra2' => 'Critical', 'filterVal' => 'Incident', 'date' => '2026-12-10', 'status' => 'active'],
        ],
    ],
    'roles' => [
        'columns' => ['Code', 'Role name', 'Scope', 'Status', 'Actions'],
        'filterLabel' => 'Scope',
        'filterOptions' => ['Organisation', 'Agency', 'Driver'],
        'rows' => [
            ['id' => 41, 'code' => 'superadmin',        'name' => 'Superadmin / Organisation Management', 'extra1' => 'Organisation', 'extra2' => '', 'filterVal' => 'Organisation', 'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 42, 'code' => 'agent-admin-owner', 'name' => 'Agent Admin / Owner',                'extra1' => 'Agency',       'extra2' => '', 'filterVal' => 'Agency',       'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 43, 'code' => 'collection-agent',  'name' => 'Collection Agent',                   'extra1' => 'Agency',       'extra2' => '', 'filterVal' => 'Agency',       'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 44, 'code' => 'driver',            'name' => 'Driver',                             'extra1' => 'Driver',       'extra2' => '', 'filterVal' => 'Driver',       'date' => '2026-12-10', 'status' => 'active'],
        ],
    ],
    'terms' => [
        'columns' => ['Code', 'Title', 'Module', 'Status', 'Actions'],
        'filterLabel' => 'Module',
        'filterOptions' => ['Quotations', 'Lease agreements', 'Contracts'],
        'rows' => [
            ['id' => 51, 'code' => 'TRM-DEL14', 'name' => 'Vehicle delivery within 14 days of cleared payment',       'extra1' => 'Quotations',       'extra2' => '', 'filterVal' => 'Quotations',       'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 52, 'code' => 'TRM-WAR12', 'name' => '12-month manufacturer warranty on battery and drivetrain', 'extra1' => 'Quotations',       'extra2' => '', 'filterVal' => 'Quotations',       'date' => '2026-12-10', 'status' => 'active'],
            ['id' => 53, 'code' => 'TRM-OWN',   'name' => 'Title transfers upon full settlement of scheduled dues',   'extra1' => 'Lease agreements', 'extra2' => '', 'filterVal' => 'Lease agreements', 'date' => '2026-12-10', 'status' => 'active'],
        ],
    ],
];

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3 id="masterHeading"><?= htmlspecialchars($masterTypes[$selectedType]) ?> <small class="muted" id="masters-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="masterFilterForm" onsubmit="return false;">
    <div class="filter-search" style="align-items:center;">
      <select id="masterType" name="type" aria-label="Master type" style="width:auto; min-width:210px; height:32px; min-height:0; padding:4px 8px; margin:0; font-size:.82rem;">
        <?php foreach ($masterTypes as $key => $label): ?>
          <option value="<?= htmlspecialchars($key) ?>" <?= $selectedType === $key ? 'selected' : '' ?>>
            <?= htmlspecialchars($label) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <label>Search name or code
        <input type="search" id="filterSearch" placeholder="Search name or code">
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
            <option value="active">Active</option>
            <option value="draft">Draft</option>
            <option value="disabled">Inactive</option>
          </select>
        </label>
        <label><span id="dynamicFilterLabel">Category</span>
          <select id="filterDynamic">
            <option value="">All</option>
          </select>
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
    <table id="mastersTable">
      <thead id="mastersHead"></thead>
      <tbody id="mastersBody"></tbody>
    </table>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const schemas = <?= json_encode($masterSchemas) ?>;
  const masterLabels = <?= json_encode($masterTypes) ?>;

  function renderMaster() {
    const type = $('#masterType').val();
    const schema = schemas[type];
    const q = $('#filterSearch').val().trim().toLowerCase();
    const st = $('#filterStatus').val();
    const dyn = $('#filterDynamic').val();

    $('#masterHeading').html(masterLabels[type] + ' <small class="muted" id="masters-count">0</small>');
    $('#addMasterBtn').attr('href', 'new.php?type=' + encodeURIComponent(type));
    $('#dynamicFilterLabel').text(schema.filterLabel);

    const $dyn = $('#filterDynamic');
    if ($dyn.data('loaded-type') !== type) {
      const opts = ['<option value="">All</option>'].concat(schema.filterOptions.map(function (o) {
        return '<option value="' + o + '">' + o + '</option>';
      }));
      $dyn.html(opts.join('')).data('loaded-type', type).val('').trigger('change.select2');
    }

    $('#mastersHead').html('<tr>' + schema.columns.map(function (col) {
      return '<th>' + col + '</th>';
    }).join('') + '</tr>');

    const hasExtra2 = schema.columns.length === 6;
    const filtered = schema.rows.filter(function (row) {
      const text = (row.code + ' ' + row.name + ' ' + row.extra1 + ' ' + row.extra2).toLowerCase();
      return (!q || text.indexOf(q) !== -1)
        && (!st || row.status === st)
        && (!dyn || row.filterVal === dyn);
    });

    const html = filtered.map(function (row) {
      const badgeCls = row.status === 'draft' ? 'warn' : (row.status === 'disabled' ? 'fail' : '');
      const statusTxt = row.status === 'disabled' ? 'Inactive' : (row.status.charAt(0).toUpperCase() + row.status.slice(1));
      return '<tr>'
        + '<td class="ref-cell">' + row.code + '</td>'
        + '<td><strong class="record-name">' + row.name + '</strong></td>'
        + '<td>' + (row.extra1 || '—') + '</td>'
        + (hasExtra2 ? '<td>' + (row.extra2 || '—') + '</td>' : '')
        + '<td class="row-status"><span class="badge ' + badgeCls + '">' + statusTxt + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="view.php?type=' + encodeURIComponent(type) + '&id=' + row.id + '">Open</a> '
        +   '<a class="row-open row-action-icon" href="new.php?type=' + encodeURIComponent(type) + '&id=' + row.id + '" title="Edit">✎</a>'
        + '</td>'
        + '</tr>';
    }).join('');

    $('#mastersBody').html(html || '<tr><td colspan="' + schema.columns.length + '" class="muted">No records found.</td></tr>');
    $('#masters-count').text(filtered.length);

    const activeCount = [st, $('#filterDynamic').val()].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);
  }

  $('#masterType').on('change', function () {
    $('#filterSearch, #filterStatus').val('').trigger('change.select2');
    renderMaster();
  });
  $('#masterFilterForm').on('submit', function (e) { e.preventDefault(); renderMaster(); });
  $('#filterSearch').on('input', renderMaster);
  $('#filterStatus, #filterDynamic').on('change', renderMaster);
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterDynamic').val('').trigger('change.select2');
    renderMaster();
  });

  renderMaster();
});
</script>
</body>
</html>

