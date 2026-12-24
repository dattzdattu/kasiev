<?php
$base       = '../../';
$vehicleId  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$activeTab  = $_GET['tab'] ?? 'overview';
$activePage = 'vehicles';
$crumb      = 'Commercial';
$title      = 'Vehicle details';

$actionsHtml = '<a class="light-action" href="list.php">← Back</a>'
    . ($vehicleId > 0 ? '<a class="primary" href="new.php?id=' . (int) $vehicleId . '">Edit</a>' : '');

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
    <button type="button" role="tab" data-tab="documents" class="<?= $activeTab === 'documents' ? 'current' : '' ?>">Documents and photos</button>
    <button type="button" role="tab" data-tab="workflow" class="<?= $activeTab === 'workflow' ? 'current' : '' ?>">Status</button>
  </div>

  <!-- Tab 1: Overview -->
  <div class="tab-body" data-tab-panel="overview" <?= $activeTab !== 'overview' ? 'hidden' : '' ?>>
    <section class="record-section">
      <h2>Core details</h2>
      <dl class="record-facts" id="coreFacts"></dl>
    </section>

    <section class="record-section" style="margin-top:18px;">
      <h2>Terms and additional details</h2>
      <dl class="record-facts" id="extraFacts"></dl>
    </section>

    <section class="record-section" style="margin-top:18px;" id="notesSection" hidden>
      <h2>Notes / Reason</h2>
      <p class="record-notes" id="notesText"></p>
    </section>
  </div>

  <!-- Tab 2: Documents and photos -->
  <div class="tab-body" data-tab-panel="documents" <?= $activeTab !== 'documents' ? 'hidden' : '' ?>>
    <div class="evidence-grid" id="galleryGrid">
      <p class="muted">No photos uploaded</p>
    </div>
    <h3>Attachment</h3>
    <div class="doc-list" id="attachmentList">
      <p class="muted">No attachments</p>
    </div>
  </div>

  <!-- Tab 3: Status -->
  <div class="tab-body" data-tab-panel="workflow" <?= $activeTab !== 'workflow' ? 'hidden' : '' ?>>
    <section class="decision-panel">
      <div class="decision-heading">
        <h2 tabindex="-1">Vehicle status</h2>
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
  const vehicleId = <?= (int) $vehicleId ?>;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#transitionMessage');

  function fact(label, val, isLong) {
    return '<div class="' + (isLong ? 'long-fact' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(val || '—') + '</dd></div>';
  }

  function downloadProtected(url, filename) {
    fetch(url, { headers: { Authorization: 'Bearer ' + token } })
      .then(function (r) { return r.blob(); })
      .then(function (blob) {
        const objUrl = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = objUrl;
        a.download = filename || 'file';
        a.click();
        URL.revokeObjectURL(objUrl);
      });
  }

  function renderRecord(v) {
    const code = 'VEH-' + String(v.id).padStart(6, '0');
    const status = v.status || 'available';
    const badgeCls = (status === 'reserved' || status === 'maintenance') ? 'warn' : (status === 'retired' ? 'fail' : '');
    const statusLabel = status === 'available'
      ? (v.agency ? 'Available for lease' : 'Available for quotation')
      : status.charAt(0).toUpperCase() + status.slice(1);

    $('.ops-heading h1').text(v.name || code);
    document.title = (v.name || code) + ' · KasiEV';
    $('#recordCode').text(code);
    $('#recordStatusBadge').attr('class', 'badge ' + badgeCls).text(statusLabel);

    $('#coreFacts').html([
      fact('Name', v.name),
      fact('Manufacturer', v.manufacturer),
      fact('Vehicle model', v.model),
      fact('Vehicle category', v.category),
      fact('Model year', v.year != null ? String(v.year) : ''),
      fact('Chassis / VIN', v.vin),
      fact('Registration plate', v.registration_number),
      fact('Registration stage', v.registration_state),
      fact('Registration certificate reference', v.registration_document_reference),
      fact('Intended vehicle use', v.vehicle_use),
      fact('Motor (kW)', v.motor_kw != null ? String(v.motor_kw) : ''),
      fact('Battery serial', v.battery_serial),
      fact('Colour', v.color),
      fact('Payload (kg)', v.payload_kg != null ? String(v.payload_kg) : ''),
      fact('Battery (%)', v.battery_percentage != null ? v.battery_percentage + '%' : ''),
      fact('Odometer (km)', v.odometer_km != null ? String(v.odometer_km) : ''),
      fact('Vehicle condition', v.condition)
    ].join(''));

    $('#extraFacts').html([
      fact('Region', v.region ? v.region.name : ''),
      fact('Supplier', v.supplier),
      fact('Warranty expiry', v.warranty_expiry ? KV.formatDate(v.warranty_expiry) : ''),
      fact('Amount (TZS)', v.amount != null ? 'TZS ' + Number(v.amount).toLocaleString() : ''),
      fact('Agency', v.agency ? v.agency.name : '')
    ].join(''));

    if (v.notes) {
      $('#notesSection').removeAttr('hidden');
      $('#notesText').text(v.notes);
    } else {
      $('#notesSection').attr('hidden', true);
    }

    if (v.attachment && v.attachment.available) {
      $('#attachmentList').html(
        '<a href="#" id="downloadAttachmentBtn">⌑ &nbsp; ' + esc(v.attachment.name || 'Attachment') + ' <span>⇩</span></a>'
      );
      $('#downloadAttachmentBtn').on('click', function (e) {
        e.preventDefault();
        downloadProtected(v.attachment.download_url, v.attachment.name);
      });
    } else {
      $('#attachmentList').html('<p class="muted">No attachments</p>');
    }

    const gallery = v.gallery || [];
    if (gallery.length) {
      $('#galleryGrid').html(gallery.map(function (g, i) {
        return '<figure><figcaption><a href="#" class="gallery-dl" data-url="' + esc(g.download_url) + '" data-name="' + esc(g.name) + '">Photo ' + (i + 1) + ': ' + esc(g.name) + ' ⇩</a></figcaption></figure>';
      }).join(''));
      $('.gallery-dl').on('click', function (e) {
        e.preventDefault();
        downloadProtected(this.dataset.url, this.dataset.name);
      });
    } else {
      $('#galleryGrid').html('<p class="muted">No photos uploaded</p>');
    }

    const flow = ['available', 'reserved', 'assigned', 'maintenance', 'retired'];
    const idx = flow.indexOf(status);
    $('#recordProgress').html(flow.map(function (s, i) {
      const cls = status === s ? 'current' : (idx !== -1 && i < idx ? 'passed' : '');
      const label = s === 'available' ? statusLabel : s.charAt(0).toUpperCase() + s.slice(1);
      return '<li class="' + cls + '">' + esc(label) + '</li>';
    }).join(''));

    let btns = '';
    if (status === 'available') {
      btns = '<button type="button" class="light-action" data-status="maintenance">Mark maintenance</button>'
           + '<button type="button" class="light-action" data-status="retired">Retire</button>';
    } else if (status === 'maintenance' || status === 'retired') {
      btns = '<button type="button" class="light-action decision-primary" data-status="available">Mark available</button>';
    } else if (status === 'assigned') {
      btns = '<button type="button" class="light-action" data-return="1">Return to inventory</button>';
    }
    $('#decisionActions').html(btns);
  }

  function loadRecord() {
    if (!vehicleId) return;
    $.ajax({
      url: apiBase + '/admin/vehicles/' + vehicleId,
      method: 'GET',
      dataType: 'json',
      headers: authHeaders
    }).done(function (res) {
      if (res && res.data) renderRecord(res.data);
    }).fail(function (xhr) {
      KV.notify(KV.errorMessage(xhr, 'Failed to load vehicle record.'), 'warning');
    });
  }

  $('[role="tab"]').on('click', function () {
    const tab = this.dataset.tab;
    $('[role="tab"]').removeClass('current');
    $(this).addClass('current');
    $('[data-tab-panel]').attr('hidden', true);
    $('[data-tab-panel="' + tab + '"]').removeAttr('hidden');
  });

  $(document).on('click', '[data-status]', function () {
    const nextStatus = this.dataset.status;
    $msg.attr('class', '').text('');
    $.ajax({
      url: apiBase + '/admin/vehicles/' + vehicleId,
      method: 'PATCH',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({ status: nextStatus })
    }).done(function (res) {
      KV.notify(res?.message || 'Vehicle status updated.', 'success');
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not update status.'));
    });
  });

  $(document).on('click', '[data-return]', function () {
    $msg.attr('class', '').text('');
    $.ajax({
      url: apiBase + '/admin/vehicles/' + vehicleId + '/return',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: authHeaders,
      data: JSON.stringify({})
    }).done(function (res) {
      KV.notify(res?.message || 'Vehicle returned to inventory.', 'success');
      loadRecord();
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not return vehicle.'));
    });
  });

  loadRecord();
});
</script>
</body>
</html>
