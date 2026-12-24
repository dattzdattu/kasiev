<?php
$base       = '../../';
$masterId   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$rawType    = str_replace('_', '-', $_GET['type'] ?? 'regions');
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'masters';
$crumb      = 'Administration';

$masterTypes = [
    'regions'               => 'Regions',
    'districts'             => 'Districts',
    'support-categories'    => 'Support categories',
    'vehicle-manufacturers' => 'Vehicle manufacturers',
    'vehicle-models'        => 'Vehicle models',
];

$masterType  = array_key_exists($rawType, $masterTypes) ? $rawType : 'regions';
$typeLabel   = $masterTypes[$masterType];
$title       = $typeLabel . ' #' . $masterId;
$actionsHtml = '<a class="light-action" href="list.php?type=' . urlencode($masterType) . '">← Back</a>'
    . ($masterId > 0 ? '<a class="primary" href="new.php?type=' . urlencode($masterType) . '&id=' . (int) $masterId . '">Edit</a>' : '');

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <div class="ops-card-head">
    <div>
      <strong id="recordCode">—</strong> ·
      <span class="badge" id="recordStatusBadge">Loading...</span>
    </div>
  </div>

  <div class="tabs" role="tablist" aria-label="Record sections">
    <button type="button" role="tab" data-tab="overview" class="<?= $activeTab === 'overview' ? 'current' : '' ?>">Overview</button>
    <button type="button" role="tab" data-tab="workflow" class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Status</button>
  </div>

  <div class="tab-body" data-tab-panel="overview" <?= $activeTab !== 'overview' ? 'hidden' : '' ?>>
    <section class="record-section">
      <h2>Core details</h2>
      <dl class="record-facts" id="coreFacts"></dl>
    </section>
  </div>

  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Record status</h2>
        <div class="decision-actions" id="decisionActions"></div>
      </div>
      <ol class="record-progress" id="recordProgress"></ol>
      <p id="transitionMessage" role="alert"></p>
    </section>
  </div>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const masterId = <?= (int) $masterId ?>;
  const masterType = <?= json_encode($masterType) ?>;
  const typeLabel = <?= json_encode($typeLabel) ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#transitionMessage');

  const codePrefixes = {
    'regions': 'REG-',
    'districts': 'DST-',
    'support-categories': 'SUP-',
    'vehicle-manufacturers': 'MFR-',
    'vehicle-models': 'MOD-'
  };

  function fact(label, val) {
    return '<div><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function formatDateStr(val) {
    return val ? KV.formatDate(String(val).slice(0, 10)) : '—';
  }

  function renderRecord(rec, mfrMap) {
    const code = (codePrefixes[masterType] || 'MST-') + String(rec.id).padStart(6, '0');
    const isActive = !!rec.active;

    $('.ops-heading h1').text(rec.name || (typeLabel + ' #' + rec.id));
    document.title = (rec.name || typeLabel) + ' · KasiEV';
    $('#recordCode').text(code);
    $('#recordStatusBadge')
      .attr('class', 'badge ' + (isActive ? '' : 'fail'))
      .text(isActive ? 'Active' : 'Inactive');

    const facts = [
      fact('Master type', typeLabel),
      fact('Code', code),
      fact('Name', rec.name)
    ];
    if (masterType === 'vehicle-models') {
      facts.push(fact('Vehicle manufacturer', mfrMap[rec.manufacturer_id] || ('#' + rec.manufacturer_id)));
    }
    facts.push(fact('Status', isActive ? 'Active' : 'Inactive'));
    facts.push(fact('Created', formatDateStr(rec.created_at)));
    facts.push(fact('Updated', formatDateStr(rec.updated_at)));
    $('#coreFacts').html(facts.join(''));

    $('#recordProgress').html(
      '<li class="' + (!isActive ? 'current' : 'passed') + '">Inactive</li>'
      + '<li class="' + (isActive ? 'current' : '') + '">Active</li>'
    );

    const btnHtml = isActive
      ? '<button type="button" class="light-action" data-active="0">Deactivate</button>'
      : '<button type="button" class="light-action decision-primary" data-active="1">Activate</button>';
    $('#decisionActions').html(btnHtml);
  }

  function loadRecord() {
    if (!masterId) return;
    const reqList = $.ajax({
      url: apiBase + '/admin/masters/' + encodeURIComponent(masterType),
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    });
    const reqMfr = masterType === 'vehicle-models'
      ? $.ajax({
          url: apiBase + '/admin/masters/vehicle-manufacturers',
          method: 'GET',
          dataType: 'json',
          headers: authHeaders
        })
      : $.Deferred().resolve([{ data: [] }]).promise();

    $.when(reqList, reqMfr).done(function (listRes, mfrRes) {
      const list = (listRes && listRes[0] ? listRes[0].data : listRes?.data) || [];
      const rec = list.find(function (item) { return Number(item.id) === masterId; });
      if (!rec) {
        KV.notify('Master record not found.', 'warning');
        return;
      }
      const mfrs = (mfrRes && mfrRes[0] ? mfrRes[0].data : mfrRes?.data) || [];
      const mfrMap = {};
      mfrs.forEach(function (m) { mfrMap[m.id] = m.name; });
      renderRecord(rec, mfrMap);
    }).fail(function (xhr) {
      KV.notify(KV.errorMessage(xhr, 'Failed to load master record.'), 'warning');
    });
  }

  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  $(document).on('click', '[data-active]', function () {
    const nextActive = this.dataset.active === '1';
    $msg.attr('class', '').text('');

    $.ajax({
      url: apiBase + '/admin/masters/' + encodeURIComponent(masterType) + '/' + masterId,
      method: 'PATCH',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ active: nextActive })
    }).done(function (res) {
      KV.notify(res?.message || 'Master status updated.', 'success');
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update status.'));
    });
  });

  loadRecord();
});
</script>
</body>
</html>
