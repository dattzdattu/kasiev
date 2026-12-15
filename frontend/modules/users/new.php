<?php
$base        = '../../';
$userId      = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $userId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Users';
$activePage  = 'users';
$crumb       = 'Administration';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

$regions = [
    'Dar es Salaam', 'Dodoma', 'Arusha', 'Mwanza',
    'Morogoro', 'Tanga', 'Mbeya', 'Kilimanjaro',
];

$rolesList = [
    'superadmin'       => 'Superadmin',
    'agent-admin-owner'=> 'Agent Admin / Owner',
    'agent-manager'    => 'Manager',
    'collection-agent' => 'Collection Agent',
    'driver'           => 'Driver',
];

$userRecord = $isEdit ? [
    'id'                => $userId,
    'name'              => 'Test Collection Agent',
    'email'             => 'collector@gmail.com',
    'role'              => 'collection-agent',
    'region'            => 'Dar es Salaam',
    'contact'           => '+255712345678',
    'firstName'         => 'Test',
    'lastName'          => 'Collector',
    'employeeId'        => 'EMP-004',
    'organization'      => 'Example Agency',
    'department'        => 'Collections',
    'jobTitle'          => 'Collection Agent',
    'branch'            => 'Ilala Branch',
    'manager'           => 'Test Agent Manager',
    'timezone'          => 'Africa/Dar_es_Salaam',
    'preferredLanguage' => 'Kiswahili',
    'mfa'               => 'Pending',
    'lastLogin'         => '2026-12-10',
    'locked'            => 'No',
    'startDate'         => '2026-12-10',
    'notes'             => 'Assigned to Example Agency collections.',
] : [
    'id'                => 0,
    'name'              => '',
    'email'             => '',
    'role'              => 'collection-agent',
    'region'            => 'Dar es Salaam',
    'contact'           => '',
    'firstName'         => '',
    'lastName'          => '',
    'employeeId'        => '',
    'organization'      => 'KasiEV',
    'department'        => '',
    'jobTitle'          => '',
    'branch'            => '',
    'manager'           => '',
    'timezone'          => 'Africa/Dar_es_Salaam',
    'preferredLanguage' => 'Kiswahili',
    'mfa'               => 'Pending',
    'lastLogin'         => '',
    'locked'            => 'No',
    'startDate'         => date('Y-m-d'),
    'notes'             => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="users" data-id="<?= (int) $userRecord['id'] ?>" data-step="0" novalidate>
    <div class="editor-guidance">
      <span>Create user membership, assign a role, and enforce unique normalised email.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Evidence and review</span>
    </div>

    <!-- Step 1: Core details (all user fields) -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="180" required value="<?= htmlspecialchars($userRecord['name']) ?>">
        </label>
        <label>Email *
          <input type="email" name="email" maxlength="255" required value="<?= htmlspecialchars($userRecord['email']) ?>">
        </label>
        <label>Role *
          <select name="role" required>
            <?php foreach ($rolesList as $slug => $label): ?>
              <option value="<?= $slug ?>" <?= $userRecord['role'] === $slug ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Region *
          <select name="region" required>
            <option value="">—</option>
            <?php foreach ($regions as $r): ?>
              <option value="<?= htmlspecialchars($r) ?>" <?= $userRecord['region'] === $r ? 'selected' : '' ?>><?= htmlspecialchars($r) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Contact
          <input type="tel" name="contact" maxlength="30" placeholder="+255712345678" value="<?= htmlspecialchars($userRecord['contact']) ?>">
        </label>
        <label>First name
          <input type="text" name="firstName" maxlength="150" value="<?= htmlspecialchars($userRecord['firstName']) ?>">
        </label>
        <label>Last name
          <input type="text" name="lastName" maxlength="150" value="<?= htmlspecialchars($userRecord['lastName']) ?>">
        </label>
        <label>Employee ID
          <input type="text" name="employeeId" maxlength="150" value="<?= htmlspecialchars($userRecord['employeeId']) ?>">
        </label>
        <label>Organisation
          <input type="text" name="organization" maxlength="150" value="<?= htmlspecialchars($userRecord['organization']) ?>">
        </label>
        <label>Department
          <input type="text" name="department" maxlength="150" value="<?= htmlspecialchars($userRecord['department']) ?>">
        </label>
        <label>Job title
          <input type="text" name="jobTitle" maxlength="150" value="<?= htmlspecialchars($userRecord['jobTitle']) ?>">
        </label>
        <label>Branch
          <input type="text" name="branch" maxlength="150" value="<?= htmlspecialchars($userRecord['branch']) ?>">
        </label>
        <label>Manager
          <input type="text" name="manager" maxlength="150" value="<?= htmlspecialchars($userRecord['manager']) ?>">
        </label>
        <label>Time zone
          <input type="text" name="timezone" maxlength="150" value="<?= htmlspecialchars($userRecord['timezone']) ?>">
        </label>
        <label>Preferred language
          <select name="preferredLanguage">
            <?php foreach (['Kiswahili', 'English', 'Français'] as $lng): ?>
              <option value="<?= $lng ?>" <?= $userRecord['preferredLanguage'] === $lng ? 'selected' : '' ?>><?= $lng ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Two-factor status
          <select name="mfa">
            <?php foreach (['Enrolled', 'Pending'] as $mfa): ?>
              <option value="<?= $mfa ?>" <?= $userRecord['mfa'] === $mfa ? 'selected' : '' ?>><?= $mfa ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Last sign-in
          <input type="date" name="lastLogin" value="<?= htmlspecialchars($userRecord['lastLogin']) ?>">
        </label>
        <label>Account locked
          <select name="locked">
            <?php foreach (['No', 'Yes'] as $lk): ?>
              <option value="<?= $lk ?>" <?= $userRecord['locked'] === $lk ? 'selected' : '' ?>><?= $lk ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Start date
          <input type="date" name="startDate" value="<?= htmlspecialchars($userRecord['startDate']) ?>">
        </label>

        <?php if (!$isEdit): ?>
          <label>Password * (min 12 chars)
            <input type="password" name="password" minlength="12" required autocomplete="new-password">
          </label>
          <label>Confirm password *
            <input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password">
          </label>
        <?php endif; ?>
      </div>
    </section>

    <!-- Step 2: Evidence and review -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($userRecord['notes']) ?></textarea>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $userRecord['id'] : 'list.php' ?>">Cancel</a>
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
  const isEdit = <?= $isEdit ? 'true' : 'false' ?>;
  const $msg = $('#formMessage');
  let step = 0;

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  function clearError() {
    $msg.attr('class', '').text('');
  }

  function validateStep(currentStep) {
    clearError();
    if (currentStep === 0) {
      const name = form.elements.name.value.trim();
      const email = form.elements.email.value.trim().toLowerCase();
      const contact = form.elements.contact.value.trim();
      if (!name || name.length > 180) { showError('Name is required (max 180 chars).', form.elements.name); return false; }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showError('Valid email is required.', form.elements.email); return false; }
      if (!form.elements.role.value) { showError('Role is required.', form.elements.role); return false; }
      if (!form.elements.region.value) { showError('Region is required.', form.elements.region); return false; }
      if (contact && contact.replace(/\D/g, '').length < 7) {
        showError('Contact phone must have at least 7 digits.', form.elements.contact);
        return false;
      }
      if (!isEdit) {
        const pw = form.elements.password.value;
        const pwc = form.elements.password_confirmation.value;
        if (pw.length < 12) { showError('Password must be at least 12 characters.', form.elements.password); return false; }
        if (pw !== pwc) { showError('Passwords do not match.', form.elements.password_confirmation); return false; }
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
        ['Email', form.elements.email.value.trim().toLowerCase()],
        ['Role', form.elements.role.selectedOptions[0]?.text || '—'],
        ['Region', form.elements.region.value || '—'],
        ['Language', form.elements.preferredLanguage.value],
      ];
      $('#wizardReview').html(items.map(function (p) {
        return '<div><small>' + $('<div>').text(p[0]).html() + '</small><b>' + $('<div>').text(p[1]).html() + '</b></div>';
      }).join(''));
    }
  }

  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { clearError(); setStep(Math.max(0, step - 1)); });
  $(form).on('input change', clearError);
  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0)) return;

    /* Payload aligned to StoreAgencyStaffRequest (POST /api/v1/agency/users) */
    const payload = {
      name: form.elements.name.value.trim(),
      email: form.elements.email.value.trim().toLowerCase(),
      phone: form.elements.contact.value.trim() || null,
      role_slug: form.elements.role.value
    };
    if (!isEdit) {
      payload.password = form.elements.password.value;
      payload.password_confirmation = form.elements.password_confirmation.value;
    }

    console.log((isEdit ? 'PATCH /api/v1/agency/users/' + form.dataset.id : 'POST /api/v1/agency/users') + ' payload:', payload);
    $msg.attr('class', 'notice success').text('User validated & payload ready (static demo mode).');
    $('#toast').text('User validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

