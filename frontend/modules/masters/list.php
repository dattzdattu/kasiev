<?php
$base        = '../../';
$title       = 'Master data';
$activePage  = 'masters';
$crumb       = 'Administration';
$isListing   = true;
$bannerImage = $base . 'assets/images/person3.webp';

$masterTypes = [
    'regions'               => 'Regions',
    'districts'             => 'Districts',
    'support-categories'    => 'Support categories',
    'vehicle-manufacturers' => 'Vehicle manufacturers',
    'vehicle-models'        => 'Vehicle models',
    'vehicle-categories'    => 'Vehicle categories',
];

$rawType      = str_replace('_', '-', $_GET['type'] ?? 'regions');
$selectedType = array_key_exists($rawType, $masterTypes) ? $rawType : 'regions';
$actionsHtml  = '<a class="light-action" id="addMasterBtn" href="new.php?type=' . urlencode($selectedType) . '">＋ Add record</a>';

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
      <label>Search name or ID
        <input type="search" id="filterSearch" placeholder="Search name or ID">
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
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </label>
        <label id="dynamicFilterWrap" hidden>Manufacturer
          <select id="filterDynamic">
            <option value="">All manufacturers</option>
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
      <tbody id="mastersBody">
        <tr><td colspan="5" class="muted">Loading records...</td></tr>
      </tbody>
    </table>
  </div>
  <div class="table-pagination" id="pagination"></div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const masterLabels = <?= json_encode($masterTypes) ?>;
  const codePrefixes = {
    'regions': 'REG-',
    'districts': 'DST-',
    'support-categories': 'SUP-',
    'vehicle-manufacturers': 'MFR-',
    'vehicle-models': 'MOD-'
  };
  let manufacturerMap = {};
  let manufacturersLoaded = false;
  let currentPage = 1;

  function formatCode(type, id) {
    return (codePrefixes[type] || 'MST-') + String(id).padStart(6, '0');
  }

  function loadManufacturers() {
    if (manufacturersLoaded) return $.Deferred().resolve().promise();
    return $.ajax({
      url: apiBase + '/admin/masters/vehicle-manufacturers',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const list = (res && res.data) || [];
      manufacturerMap = {};
      const opts = ['<option value="">All manufacturers</option>'].concat(list.map(function (m) {
        manufacturerMap[m.id] = m.name;
        return '<option value="' + esc(m.id) + '">' + esc(m.name) + '</option>';
      }));
      $('#filterDynamic').html(opts.join('')).trigger('change.select2');
      manufacturersLoaded = true;
    });
  }

  function renderTableHead(type) {
    const cols = type === 'vehicle-models'
      ? ['Code', 'Model name', 'Manufacturer', 'Updated', 'Status', 'Actions']
      : ['Code', 'Name', 'Updated', 'Status', 'Actions'];
    $('#mastersHead').html('<tr>' + cols.map(function (col) {
      return '<th>' + esc(col) + '</th>';
    }).join('') + '</tr>');
    return cols.length;
  }

  function loadMasters() {
    const type = $('#masterType').val();
    const q = $('#filterSearch').val().trim().toLowerCase();
    const st = $('#filterStatus').val();
    const mfrId = type === 'vehicle-models' ? $('#filterDynamic').val() : '';

    $('#masterHeading').html(esc(masterLabels[type] || type) + ' <small class="muted" id="masters-count">0</small>');
    $('#addMasterBtn').attr('href', 'new.php?type=' + encodeURIComponent(type));
    $('#dynamicFilterWrap').prop('hidden', type !== 'vehicle-models');

    const activeCount = [st, mfrId].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    const colSpan = renderTableHead(type);
    $('#mastersBody').html('<tr><td colspan="' + colSpan + '" class="muted">Loading records...</td></tr>');

    const reqMfr = type === 'vehicle-models' ? loadManufacturers() : $.Deferred().resolve().promise();
    const params = mfrId ? { manufacturer_id: mfrId } : {};

    reqMfr.then(function () {
      return $.ajax({
        url: apiBase + '/admin/masters/' + encodeURIComponent(type),
        method: 'GET',
        dataType: 'json',
        headers: authHeaders,
        data: params
      });
    }).done(function (res) {
      const rows = (res && res.data) || [];
      const filtered = rows.filter(function (row) {
        const code = formatCode(type, row.id);
        const mfrName = type === 'vehicle-models' ? (manufacturerMap[row.manufacturer_id] || '') : '';
        const text = (code + ' ' + (row.name || '') + ' ' + mfrName).toLowerCase();
        const matchQ = !q || text.indexOf(q) !== -1;
        const matchSt = st === '' || (st === '1' ? !!row.active : !row.active);
        return matchQ && matchSt;
      });

      if (!filtered.length) {
        $('#mastersBody').html('<tr><td colspan="' + colSpan + '" class="muted">No records found.</td></tr>');
        $('#masters-count').text('0');
        KV.renderPagination('#pagination', { total: 0 });
        return;
      }

      const paged = KV.paginateArray(filtered, currentPage, 10);
      currentPage = paged.meta.current_page;

      const html = paged.items.map(function (row) {
        const code = formatCode(type, row.id);
        const isActive = !!row.active;
        const badgeCls = isActive ? '' : 'fail';
        const statusTxt = isActive ? 'Active' : 'Inactive';
        const updated = row.updated_at ? KV.formatDate(String(row.updated_at).slice(0, 10)) : '—';
        const viewUrl = 'view.php?type=' + encodeURIComponent(type) + '&id=' + encodeURIComponent(row.id);
        const editUrl = 'new.php?type=' + encodeURIComponent(type) + '&id=' + encodeURIComponent(row.id);

        return '<tr>'
          + '<td class="ref-cell">' + esc(code) + '</td>'
          + '<td><strong class="record-name">' + esc(row.name || '—') + '</strong></td>'
          + (type === 'vehicle-models' ? '<td>' + esc(manufacturerMap[row.manufacturer_id] || ('#' + row.manufacturer_id)) + '</td>' : '')
          + '<td class="date-cell">' + esc(updated) + '</td>'
          + '<td class="row-status"><span class="badge ' + badgeCls + '">' + esc(statusTxt) + '</span></td>'
          + '<td class="actions">'
          +   '<a class="row-open" href="' + viewUrl + '">Open</a> '
          +   '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>'
          + '</td>'
          + '</tr>';
      }).join('');

      $('#mastersBody').html(html);
      $('#masters-count').text(filtered.length);
      KV.renderPagination('#pagination', paged.meta, function (p) {
        currentPage = p;
        loadMasters();
      });
    }).fail(function (xhr) {
      $('#mastersBody').html('<tr><td colspan="' + colSpan + '" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load master records.')) + '</td></tr>');
    });
  }

  $('#masterType').on('change', function () {
    $('#filterSearch, #filterStatus, #filterDynamic').val('').trigger('change.select2');
    currentPage = 1;
    loadMasters();
  });
  $('#masterFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadMasters(); });
  $('#filterSearch').on('input', function () { currentPage = 1; loadMasters(); });
  $('#filterStatus, #filterDynamic').on('change', function () { currentPage = 1; loadMasters(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterDynamic').val('').trigger('change.select2');
    currentPage = 1;
    loadMasters();
  });

  loadMasters();
});
</script>
</body>
</html>
