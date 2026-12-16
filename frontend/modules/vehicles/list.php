<?php
$base        = '../../';
$title       = 'Vehicle inventory';
$activePage  = 'vehicles';
$crumb       = 'Commercial';
$isListing   = true;
$bannerImage = $base . 'assets/images/bike-detail.webp';
$actionsHtml = '<a class="light-action" href="new.php">＋ Add record</a>';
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
        <tr><td colspan="12" class="muted">Loading records...</td></tr>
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

  function statusLabelFor(status) {
    return status ? status.charAt(0).toUpperCase() + status.slice(1) : '—';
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
  }

  function renderRows(rows, meta) {
    if (!rows.length) {
      $('#vehiclesBody').html('<tr><td colspan="12" class="muted">No records found.</td></tr>');
      $('#vehicles-count').text('0');
      KV.renderPagination('#pagination', meta || { total: 0 });
      return;
    }

    const html = rows.map(function (v) {
      const code = 'EV-' + String(v.id).padStart(3, '0');
      const dateStr = v.created_at ? KV.formatDate(String(v.created_at).slice(0, 10)) : '—';
      const battery = v.battery_percentage != null ? v.battery_percentage + '%' : '—';
      const odometer = v.odometer_km != null ? Number(v.odometer_km).toLocaleString() + ' km' : '—';
      const viewUrl = 'view.php?id=' + encodeURIComponent(v.id);
      const editUrl = 'new.php?id=' + encodeURIComponent(v.id);

      return '<tr>'
        + '<td class="ref-cell">' + esc(code) + '</td>'
        + '<td><strong class="record-name">' + esc(v.name || '—') + '</strong></td>'
        + '<td>' + esc(v.model || '—') + '</td>'
        + '<td class="ref-cell">' + esc(v.registration_number || '—') + '</td>'
        + '<td class="ref-cell">' + esc(v.vin || '—') + '</td>'
        + '<td>' + esc(v.region ? v.region.name : '—') + '</td>'
        + '<td>' + esc(v.condition || '—') + '</td>'
        + '<td>' + esc(battery) + '</td>'
        + '<td>' + esc(odometer) + '</td>'
        + '<td class="date-cell">' + esc(dateStr) + '</td>'
        + '<td class="row-status"><span class="badge ' + badgeClassFor(v.status) + '">' + esc(statusLabelFor(v.status)) + '</span></td>'
        + '<td class="actions">'
        +   '<a class="row-open" href="' + viewUrl + '">Open</a>'
        +   '<a class="row-open row-action-icon" href="' + editUrl + '" title="Edit" aria-label="Edit">✎</a>'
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

  function loadVehicles() {
    const q = $('#filterSearch').val().trim();
    const st = $('#filterStatus').val();
    const rg = $('#filterRegion').val();
    const md = $('#filterCategory').val();
    const from = $('#filterFrom').val();
    const to = $('#filterTo').val();

    if (from && to && from > to) {
      $('#filterError').text('From date must be before To date.');
      return;
    }
    $('#filterError').text('');

    const activeCount = [st, rg, md, from, to].filter(Boolean).length;
    $('#filterSummary').text(activeCount ? 'Filters · ' + activeCount : 'Filters');
    $('#filterClearTop').prop('hidden', !q && activeCount === 0);

    const params = { per_page: 10, page: currentPage };
    if (q) params.search = q;
    if (st) params.status = st;
    if (rg) params.region_id = rg;
    if (md) params.model = md;
    if (from) params.date_from = from;
    if (to) params.date_to = to;

    $('#vehiclesBody').html('<tr><td colspan="12" class="muted">Loading records...</td></tr>');

    $.ajax({
      url: apiBase + '/admin/vehicles',
      method: 'GET',
      dataType: 'json',
      headers: authHeaders,
      data: params
    }).done(function (res) {
      renderRows((res && res.data) || [], res && res.meta ? res.meta : null);
    }).fail(function (xhr) {
      $('#vehiclesBody').html('<tr><td colspan="12" class="muted">' + esc(KV.errorMessage(xhr, 'Failed to load vehicles.')) + '</td></tr>');
    });
  }

  $('#vehicleFilterForm').on('submit', function (e) { e.preventDefault(); currentPage = 1; loadVehicles(); });
  $('#filterSearch').on('input', function () {
    clearTimeout(loadVehicles._t);
    loadVehicles._t = setTimeout(function () { currentPage = 1; loadVehicles(); }, 300);
  });
  $('#filterStatus, #filterRegion, #filterCategory, #filterFrom, #filterTo').on('change', function () { currentPage = 1; loadVehicles(); });
  $('#filterClear, #filterClearTop').on('click', function () {
    $('#filterSearch, #filterStatus, #filterRegion, #filterCategory, #filterFrom, #filterTo').val('').trigger('change.select2');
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
