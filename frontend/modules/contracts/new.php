<?php
$base        = '../../';
$contractId  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $contractId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · ENERSCI–Agent contracts';
$activePage  = 'contracts';
$crumb       = 'Leasing';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="contracts" data-id="<?= (int) $contractId ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Record the ENERSCI–Agent agreement and upload the signed document. Signed evidence is mandatory for approval.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Evidence and review</span>
    </div>

    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="150" required>
        </label>
        <label>Agent application *
          <select name="agentRef" id="agentRefSelect" required>
            <option value="">Select agent application</option>
          </select>
        </label>
        <label>Version
          <input type="text" name="version" maxlength="150" value="v1.0">
        </label>
        <label>Date *
          <input type="date" name="date" required placeholder="DD-MMM-YYYY">
        </label>
        <label>Due date *
          <input type="date" name="due" required placeholder="DD-MMM-YYYY">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"></textarea>
        </label>
        <label class="span">Attachment (Signed contract PDF / Image)
          <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf">
          <small>PDF / JPEG / PNG / WebP · 2 MB</small>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $contractId : 'list.php' ?>">Cancel</a>
      <div class="row">
        <button type="button" id="wizardPrev" hidden>Back</button>
        <button type="button" class="primary" id="wizardNext">Continue</button>
        <button type="submit" class="primary wizard-save" id="wizardSave" hidden>Save record</button>
      </div>
    </div>

    <p id="formMessage" role="alert"></p>
  </form>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const form = document.getElementById('editor');
  const editId = Number(form.dataset.id || 0);
  const isEdit = editId > 0;
  const token = KV.getToken();
  const apiBase = KV.apiBase;
  const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + token };
  const esc = KV.escapeHtml;
  const $msg = $('#formMessage');
  let step = 0;

  function markInvalid(field) {
    if (!field) return;
    const $f = $(field);
    $f.addClass('is-invalid');
    const $s2 = $f.next('.select2-container');
    if ($s2.length) $s2.addClass('is-invalid');
  }

  function clearFieldInvalid(field) {
    if (!field) return;
    const $f = $(field);
    $f.removeClass('is-invalid');
    const $s2 = $f.next('.select2-container');
    if ($s2.length) $s2.removeClass('is-invalid');
  }

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) {
      if ($(field).hasClass('select2-hidden-accessible')) {
        $(field).next('.select2-container').find('.select2-selection').trigger('focus');
      } else {
        field.focus();
      }
    }
  }

  function clearError() {
    $msg.attr('class', '').text('');
    $(form).find('.is-invalid').removeClass('is-invalid');
  }

  function setDateVal(el, iso) {
    if (!el) return;
    if (el._flatpickr) el._flatpickr.setDate(iso || '', false);
    else el.value = iso || '';
  }

  function populateForm(c) {
    if (!['draft', 'review'].includes(c.status)) {
      showError('Approved contracts cannot be edited.');
      $('#wizardNext, #wizardSave').prop('disabled', true);
    }
    form.elements.name.value = c.name || '';
    if (c.application_id) {
      const $ag = $('#agentRefSelect');
      if (!$ag.find('option[value="' + c.application_id + '"]').length && c.agent_application) {
        $ag.append('<option value="' + esc(c.application_id) + '">' + esc(c.agent_application.name || ('APP-' + c.application_id)) + '</option>');
      }
      $ag.val(String(c.application_id)).trigger('change.select2');
    }
    form.elements.version.value = c.version || '';
    setDateVal(form.elements.date, c.date || '');
    setDateVal(form.elements.due, c.due || '');
    form.elements.notes.value = c.notes || '';
  }

  $.ajax({
    url: apiBase + '/workspace/options',
    method: 'GET',
    dataType: 'json',
    headers: authHeaders
  }).done(function (res) {
    const apps = (res && res.data && res.data.agent_applications) || [];
    KV.fillSelect('#agentRefSelect', apps, {
      placeholder: 'Select agent application',
      value: function (a) { return a.id; },
      label: function (a) { return (a.name || 'Application') + ' (APP-' + String(a.id).padStart(3, '0') + ')'; }
    });
  }).always(function () {
    if (isEdit) {
      $.ajax({
        url: apiBase + '/workspace/contracts/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load contract record.'));
      });
    }
  });

  function validateStep(currentStep) {
    clearError();
    const errors = [];

    if (currentStep === 0) {
      const name = form.elements.name.value.trim();
      const agentRef = form.elements.agentRef.value;
      const date = form.elements.date.value;
      const due = form.elements.due.value;

      if (!name) errors.push({ field: form.elements.name, msg: 'Name is required.' });
      if (!agentRef) errors.push({ field: form.elements.agentRef, msg: 'Agent application is required.' });
      if (!date) errors.push({ field: form.elements.date, msg: 'Date is required.' });
      if (!due) errors.push({ field: form.elements.due, msg: 'Due date is required.' });
      if (date && due && due < date) errors.push({ field: form.elements.due, msg: 'Due date must be on or after Date.' });
    }

    if (currentStep === 1) {
      const file = form.elements.attachment.files[0];
      if (file) {
        const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
          errors.push({ field: form.elements.attachment, msg: 'Attachment must be JPG, PNG, WebP, or PDF up to 2 MB.' });
        }
      }
    }

    if (errors.length) {
      errors.forEach(function (err) { markInvalid(err.field); });
      const summary = errors.length > 1
        ? errors[0].msg + ' (' + errors.length + ' fields need attention.)'
        : errors[0].msg;
      showError(summary, errors[0].field);
      return false;
    }
    return true;
  }

  function renderReview() {
    const agentText = form.elements.agentRef.value ? (form.elements.agentRef.selectedOptions[0]?.text || '—') : '—';
    const items = [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Agent application', agentText],
      ['Version', form.elements.version.value.trim() || '—'],
      ['Date', form.elements.date.value || '—'],
      ['Due date', form.elements.due.value || '—']
    ];
    $('#wizardReview').html(items.map(function (pair) {
      return '<div><small>' + esc(pair[0]) + '</small><b>' + esc(pair[1]) + '</b></div>';
    }).join(''));
  }

  function setStep(nextStep) {
    step = nextStep;
    form.dataset.step = String(step);
    $('.wizard-page').attr('hidden', true).eq(step).removeAttr('hidden');
    $('.wizard-header span').removeClass('selected').removeAttr('aria-current')
      .eq(step).addClass('selected').attr('aria-current', 'step');
    $('#wizardPrev').prop('hidden', step === 0);
    $('#wizardNext').prop('hidden', step === 1);
    $('#wizardSave').prop('hidden', step !== 1);
    if (step === 1) renderReview();
  }

  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { clearError(); setStep(Math.max(0, step - 1)); });
  $(form).on('input change', 'input, select, textarea', function () {
    clearFieldInvalid(this);
    if (!$(form).find('.is-invalid').length) $msg.attr('class', '').text('');
  });

  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0) || !validateStep(1)) return;

    const $btn = $('#wizardSave').prop('disabled', true);
    const fd = new FormData();
    if (isEdit) fd.append('_method', 'PATCH');
    fd.append('name', form.elements.name.value.trim());
    fd.append('agentRef', form.elements.agentRef.value);
    if (form.elements.version.value.trim()) fd.append('version', form.elements.version.value.trim());
    fd.append('date', form.elements.date.value);
    fd.append('due', form.elements.due.value);
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

    $.ajax({
      url: apiBase + '/workspace/contracts' + (isEdit ? '/' + editId : ''),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: authHeaders
    })
      .done(function (res) {
        KV.notify(res?.message || (isEdit ? 'Contract updated.' : 'Agent contract created.'), 'success');
        const newId = (res && res.data && res.data.id) || editId;
        setTimeout(function () { location.href = newId ? 'view.php?id=' + newId : 'list.php'; }, 900);
      })
      .fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not save contract.'));
      })
      .always(function () { $btn.prop('disabled', false); });
  });

  setStep(0);
});
</script>
</body>
</html>
