<?php
$base        = '../../';
$ticketId    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $ticketId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Support tickets';
$activePage  = 'support';
$crumb       = 'Administration';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

$categories = ['Payments', 'Lease', 'Breakdown', 'Accident', 'Theft', 'Account access', 'Vehicle service request', 'Other'];

$ticketRecord = $isEdit ? [
    'id'           => $ticketId,
    'name'         => 'Dattaraj · Vehicle breakdown incident',
    'category'     => 'Breakdown',
    'contact'      => '+255700123456',
    'due'          => '2026-12-15',
    'priority'     => 'Critical',
    'source'       => 'Driver app',
    'assignee'     => 'Fleet Supervisor',
    'response'     => 'Dispatching nearest workshop technician.',
    'resolvedDate' => '',
    'notes'        => 'The vehicle stopped while I was driving in Dar es Salaam.',
] : [
    'id'           => 0,
    'name'         => '',
    'category'     => 'Payments',
    'contact'      => '',
    'due'          => date('Y-m-d', strtotime('+2 days')),
    'priority'     => 'Medium',
    'source'       => 'Web portal',
    'assignee'     => '',
    'response'     => '',
    'resolvedDate' => '',
    'notes'        => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="support" data-id="<?= (int) $ticketRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Open, assign, respond, and resolve support tickets and driver incident reports.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Evidence and review</span>
    </div>

    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($ticketRecord['name']) ?>">
        </label>
        <label>Category *
          <select name="category" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat ?>" <?= $ticketRecord['category'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Contact *
          <input type="tel" name="contact" maxlength="30" required value="<?= htmlspecialchars($ticketRecord['contact']) ?>">
        </label>
        <label>Due date *
          <input type="date" name="due" required value="<?= htmlspecialchars($ticketRecord['due']) ?>">
        </label>
        <label>Priority
          <select name="priority">
            <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $pr): ?>
              <option value="<?= $pr ?>" <?= $ticketRecord['priority'] === $pr ? 'selected' : '' ?>><?= $pr ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Source
          <input type="text" name="source" maxlength="150" value="<?= htmlspecialchars($ticketRecord['source']) ?>">
        </label>
        <label>Assigned to
          <input type="text" name="assignee" maxlength="150" value="<?= htmlspecialchars($ticketRecord['assignee']) ?>">
        </label>
        <label>Resolved date
          <input type="date" name="resolvedDate" value="<?= htmlspecialchars($ticketRecord['resolvedDate']) ?>">
        </label>
        <label class="span">Response
          <textarea name="response" rows="2" maxlength="700"><?= htmlspecialchars($ticketRecord['response']) ?></textarea>
        </label>
      </div>
    </section>

    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($ticketRecord['notes']) ?></textarea>
        </label>
        <label class="span">Attachment
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $ticketRecord['id'] : 'list.php' ?>">Cancel</a>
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
      if (!form.elements.category.value) { showError('Category is required.', form.elements.category); return false; }
      if (form.elements.contact.value.replace(/\D/g, '').length < 7) {
        showError('Valid contact phone is required (min 7 digits).', form.elements.contact);
        return false;
      }
      if (!form.elements.due.value) { showError('Due date is required.', form.elements.due); return false; }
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
        ['Category', form.elements.category.value],
        ['Priority', form.elements.priority.value],
        ['Due date', form.elements.due.value],
        ['Assigned to', form.elements.assignee.value.trim() || '—'],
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
    console.log('Support ticket payload:', {
      name: form.elements.name.value.trim(),
      category: form.elements.category.value,
      contact: form.elements.contact.value.trim(),
      due: form.elements.due.value,
      priority: form.elements.priority.value,
      notes: form.elements.notes.value.trim()
    });
    $msg.attr('class', 'notice success').text('Support ticket validated & payload ready (static demo mode).');
    $('#toast').text('Support ticket validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

