<?php
$base        = '../../';
$contractId  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $contractId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · ENERSCI–Agent contracts';
$activePage  = 'contracts';
$crumb       = 'Leasing';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

$agencies = [
    ['id' => 2, 'name' => 'Example Agency (AGT-002)'],
    ['id' => 101, 'name' => 'Kilimanjaro EV Partners (AGT-101)'],
];

$contractRecord = $isEdit ? [
    'id'       => $contractId,
    'name'     => 'Example Agency Master Contract',
    'agentRef' => 2,
    'version'  => 'v1.0',
    'date'     => '2026-12-10',
    'due'      => '2027-12-09',
    'notes'    => 'Signed master agency agreement.',
] : [
    'id'       => 0,
    'name'     => '',
    'agentRef' => '',
    'version'  => 'v1.0',
    'date'     => date('Y-m-d'),
    'due'      => date('Y-m-d', strtotime('+1 year')),
    'notes'    => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="contracts" data-id="<?= (int) $contractRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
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
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($contractRecord['name']) ?>">
        </label>
        <label>Agent application *
          <select name="agentRef" required>
            <option value="">—</option>
            <?php foreach ($agencies as $ag): ?>
              <option value="<?= (int) $ag['id'] ?>" <?= (string) $contractRecord['agentRef'] === (string) $ag['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ag['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Version
          <input type="text" name="version" maxlength="150" value="<?= htmlspecialchars($contractRecord['version']) ?>">
        </label>
        <label>Date *
          <input type="date" name="date" required value="<?= htmlspecialchars($contractRecord['date']) ?>">
        </label>
        <label>Due date *
          <input type="date" name="due" required value="<?= htmlspecialchars($contractRecord['due']) ?>">
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($contractRecord['notes']) ?></textarea>
        </label>
        <label class="span">Attachment (Signed contract PDF / Image)
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $contractRecord['id'] : 'list.php' ?>">Cancel</a>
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
  const $msg = $('#formMessage');
  let step = 0;

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  function validateStep(currentStep) {
    $msg.attr('class', '').text('');
    if (currentStep === 0) {
      if (!form.elements.name.value.trim()) { showError('Name is required.', form.elements.name); return false; }
      if (!form.elements.agentRef.value) { showError('Agent application is required.', form.elements.agentRef); return false; }
      if (!form.elements.date.value) { showError('Date is required.', form.elements.date); return false; }
      if (!form.elements.due.value) { showError('Due date is required.', form.elements.due); return false; }
      if (form.elements.due.value < form.elements.date.value) {
        showError('Due date must be on or after Date.', form.elements.due);
        return false;
      }
    }
    return true;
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
    if (step === 1) {
      const items = [
        ['Name', form.elements.name.value.trim()],
        ['Agent application', form.elements.agentRef.selectedOptions[0]?.text || '—'],
        ['Version', form.elements.version.value.trim() || '—'],
        ['Date', form.elements.date.value],
        ['Due date', form.elements.due.value],
      ];
      $('#wizardReview').html(items.map(function (p) {
        return '<div><small>' + p[0] + '</small><b>' + p[1] + '</b></div>';
      }).join(''));
    }
  }

  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { setStep(Math.max(0, step - 1)); });
  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0)) return;
    console.log('Contract payload:', {
      name: form.elements.name.value.trim(),
      agentRef: form.elements.agentRef.value,
      version: form.elements.version.value.trim(),
      date: form.elements.date.value,
      due: form.elements.due.value
    });
    $msg.attr('class', 'notice success').text('Contract validated & payload ready (static demo mode).');
    $('#toast').text('Contract validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

