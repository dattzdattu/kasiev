<?php
$base        = '../../';
$title       = 'Vehicle inventory';
$activePage  = 'vehicles';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike-detail.webp';
$actionsHtml = '<button type="button" class="light-action" id="exportCsvBtn">⇩ Export CSV</button>'
    . '<a class="light-action" href="new.php">＋ Add record</a>';
$initialStatus = $_GET['status'] ?? '';

include '../../includes/workspace-start.php';
?>

<section class="panel listing-panel">
  <div class="heading">
    <h3>Records <small class="muted" id="vehicles-count">0</small></h3>
  </div>

  <form class="filterform compact-filter" id="vehicleFilterForm" onsubmit="return false;">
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
            <option value="available" <?= $initialStatus === 'available' ? 'selected' : '' ?>>Available</option>
            <option value="ready" <?= $initialStatus === 'ready' ? 'selected' : '' ?>>Ready</option>
            <option value="reserved" <?= $initialStatus === 'reserved' ? 'selected' : '' ?>>Reserved</option>
            <option value="assigned" <?= $initialStatus === 'assigned' ? 'selected' : '' ?>>Assigned</option>
            <option value="maintenance" <?= $initialStatus === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
            <option value="retired" <?= $initialStatus === 'retired' ? 'selected' : '' ?>>Retired</option>
          </select>
        </label>
        <label>Region
          <select id="filterRegion">
            <option value="">All regions</option>
          </select>
        </label>
        <label>Model
          <select id="filterCategory">
            <option value="">All models</option>
          </select>
        </label>
        <label>Category
          <select id="filterVehicleCategory">
            <option value="">All categories</option>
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
    <table id="vehiclesTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Category</th>
          <th>Model</th>
          <th>Plate</th>
          <th>VIN</th>
          <th>Region</th>
          <th>Condition</th>
          <th>Battery</th>
          <th>Odometer</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="vehiclesBody">
        <tr><td colspan="13" class="muted">Loading records...</td></tr>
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
  let currentPage = 1;

  function badgeClassFor(status) {
    if (status === 'reserved' || status === 'maintenance') return 'warn';
    if (status === 'retired') return 'fail';
    return '';
  }

  function statusLabelFor(vehicle) {
    if (vehicle.status === 'available') {
      return vehicle.agency ? 'Available for lease' : 'Available for quotation';
    }
    return vehicle.status ? vehicle.status.charAt(0).toUpperCase() + vehicle.status.slice(1) : '—';
  }

  function loadFilters() {
    $.ajax({
      url: apiBase + '/regions',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const list = (res && res.data) || [];
      const opts = ['<option value="">All regions</option>'].concat(list.map(function (r) {
        return '<option value="' + esc(r.id) + '">' + esc(r.name) + '</option>';
      }));
      $('#filterRegion').html(opts.join('')).trigger('change.select2');
    });

    $.ajax({
      url: apiBase + '/admin/masters/vehicle-models',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const list = (res && res.data) || [];
      const opts = ['<option value="">All models</option>'].concat(list.map(function (m) {
        return '<option value="' + esc(m.name) + '">' + esc(m.name) + '</option>';
      }));
      $('#filterCategory').html(opts.join('')).trigger('change.select2');
    });

    $.ajax({
      url: apiBase + '/admin/masters/vehicle-categories',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      const list = ((res && res.data) || []).filter(function (c) { return c.active; });
      const opts = ['<option value="">All categories</option>'].concat(list.map(function (c) {
        return '<option value="' + esc(c.id) + '">' + esc(c.name) + '</option>';
      }));
      $('#filterVehicleCategory').html(opts.join('')).trigger('change.select2');
    });
  }

  function renderRows(rows, meta) {
    if (!rows.length) {
      $('#vehiclesBody').html('<tr><td colspan="13" class="muted">No records found.</td></tr>');
      $('#vehicles-count').text('0');
      KV.renderPagination('#pagination', meta || { total: 0 });
      return;
    }

    const html = rows.map(function (v) {
      const code = 'VEH-' + String(v.id).padStart(6, '0');
      const dateStr = v.created_at ? KV.formatDate(String(v.created_at).slice(0, 10)) : '—';
      const battery = v.battery_percentage != null ? v.battery_percentage + '%' : '—';
      const odometer = v.odometer_km != null ? Number(v.odometer_km).toLocaleString() + ' km' : '—';
      const viewUrl = 'view.php?id=' + encodeURIComponent(v.id);
      const editUrl = 'new.php?id=' + encodeURIComponent(v.id);

      return '<tr>'
        + '<td class="ref-cell">' + esc(code) + '</td>'
        + '<td><strong class="record-name">' + esc(v.name || '—') + '</strong></td>'
        + '<td>' + esc(v.category || '—') + '</td>'
        + '<td>' + esc(v.model || '—') + '</td>'
        + '<td class="ref-cell">' + esc(v.registration_number || '—') + '</td>'
        + '<td class="ref-cell">' + esc(v.vin || '—') + '</td>'
        + '<td>' + esc(v.region ? v.region.name : '—') + '</td>'
        + '<td>' + esc(v.condition || '—') + '</td>'
        + '<td>' + esc(battery) + '</td>'
        + '<td>' + esc(odometer) + '</td>'
        + '<td class="date-cell">' + esc(dateStr) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(v.status) + '">' + esc(statusLabelFor(v)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   '<a class="row-open" href="' + editUrl + '" title="Edit" aria-label="Edit">Edit</a>'
        +   '<button type="button" class="row-open" data-act="pdf" data-id="' + esc(v.id) + '">PDF</button>'
        + '</td>'
        + '</tr>';
    }).join('');

    $('#vehiclesBody').html(html);
    $('#vehicles-count').text(meta && meta.total != null ? meta.total : rows.length);
    KV.renderPagination('#pagination', meta, function (p) {
      currentPage = p;
      loadVehicles();
    });
  }

  function currentFilterParams() {
    const q = $('#filterSearch').val().trim();
    const st = $('#filterStatus').val();
    const rg = $('#filterRegion').val();
    const md = $('#filterCategory').val();
    const cat = $('#filterVehicleCategory').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return null;
    }
    $('#filterError').text('');

    const activeCount = [st, rg, md, cat, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region_id = rg;
    if (md) params.model = md;
    if (cat) params.category_id = cat;
    if (from) params.date_from = from;
    if (to) params.date_to = to;
    return params;
  }

  function loadVehicles() {
    const params = currentFilterParams();
    if (!params) return;

    $('#vehiclesBody').html('<tr><td colspan="13" class="muted">Loading records...</td></tr>');

    $.ajax({
      url: apiBase + '/admin/vehicles',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      renderRows((res && res.data) || [], res && res.meta ? res.meta : null);
    }).fail(function (xhr) {
      $('#vehiclesBody').html('<tr><td colspan="13" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load vehicles.')) + '</td></tr>');
    });
  }

  $('#exportCsvBtn').on('click', function () {
    const params = currentFilterParams();
    if (!params) return;
    params.per_page = 100;
    params.page = 1;
    $.ajax({
      url: apiBase + '/admin/vehicles',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      const rows = (res && res.data) || [];
      const headers = ['Code', 'Name', 'Category', 'Manufacturer', 'Model', 'Plate', 'VIN', 'Region', 'Condition', 'Battery %', 'Odometer km', 'Amount (TZS)', 'Status', 'Date'];
      const csvCell = function (val) {
        const s = String(val == null ? '' : val).replace(/"/g, '""');
        return '"' + s + '"';
      };
      const lines = [headers.map(csvCell).join(',')];
      rows.forEach(function (v) {
        lines.push([
          'VEH-' + String(v.id).padStart(6, '0'),
          v.name || '',
          v.category || '',
          v.manufacturer || '',
          v.model || '',
          v.registration_number || '',
          v.vin || '',
          v.region ? v.region.name : '',
          v.condition || '',
          v.battery_percentage != null ? v.battery_percentage : '',
          v.odometer_km != null ? v.odometer_km : '',
          v.amount != null ? v.amount : '',
          v.status || '',
          v.created_at ? String(v.created_at).slice(0, 10) : ''
        ].map(csvCell).join(','));
      });
      const blob = new Blob([lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'vehicles-export.csv';
      a.click();
      setTimeout(function () { URL.revokeObjectURL(url); }, 10000);
    }).fail(function (xhr) {
      KV.notify(KV.errorMessage(xhr, 'Failed to export vehicles CSV.'), 'warning');
    });
  });

  $('#vehicleFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadVehicles(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadVehicles._t);
    loadVehicles._t = setTimeout(function () { currentPage = 1; loadVehicles(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterCategory, #filterVehicleCategory, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadVehicles(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterCategory, #filterVehicleCategory, #filterFrom, #filterTo').val('').trigger('change.select2');
    if ($('#filterFrom')[0]?._flatpickr) $('#filterFrom')[0]._flatpickr.clear();
    if ($('#filterTo')[0]?._flatpickr) $('#filterTo')[0]._flatpickr.clear();
    currentPage = 1;
    loadVehicles();
  });

  $(document).on('click', '[data-act="pdf"]', function () {
    const id = this.dataset.id;
    fetch(apiBase + '/admin/vehicles/' + id + '/pdf', { headers: { Authorization: 'Bearer ' + token } })
      .then(function (resp) {
        if (!resp.ok) throw new Error('Could not download PDF');
        return resp.blob();
      })
      .then(function (blob) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'vehicle-' + id + '.pdf';
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch(function () {
        KV.notify('Could not generate PDF.', 'warning');
      });
  });

  loadFilters();
  loadVehicles();
});
</script>
</body>
</html>
