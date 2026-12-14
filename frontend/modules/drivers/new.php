<?php
$base        = '../../';
$driverId    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$recordType  = $_GET['recordType'] ?? 'application';
$isEdit      = $driverId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Drivers and verification';
$activePage  = 'drivers';
$crumb       = 'Leasing';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

$agencies = [
    ['id' => 2, 'code' => 'AGT-002', 'name' => 'Example Agency (AGT-002)'],
];

$regions = [
    ['id' => 1, 'name' => 'Dar es Salaam'],
    ['id' => 2, 'name' => 'Dodoma'],
    ['id' => 3, 'name' => 'Arusha'],
    ['id' => 4, 'name' => 'Mwanza'],
    ['id' => 5, 'name' => 'Morogoro'],
    ['id' => 6, 'name' => 'Tanga'],
    ['id' => 7, 'name' => 'Mbeya'],
    ['id' => 8, 'name' => 'Kilimanjaro'],
];

/* Static record for edit mode (aligned with reference fields + kasiev.drivers) */
$driverRecord = $isEdit ? [
    'id'                     => $driverId,
    'name'                   => 'Dattaraj',
    'agency_id'              => 2,
    'identityType'           => 'National ID',
    'license_number'         => 'DL-123456',
    'licenceClass'           => 'Class A / C1',
    'license_expires_at'     => '2028-04-12',
    'verification'           => 'Verified',
    'operatingUse'           => 'Commercial passenger hire',
    'operatorPermit'         => 'OP-2026-014',
    'permitExpiry'           => '2027-12-31',
    'region_id'              => 1,
    'district'               => 'Ilala',
    'ward'                   => 'Kivukoni',
    'address'                => 'Dar es Salaam, Tanzania',
    'contact'                => '+255700123456',
    'email'                  => 'driver@gmail.com',
    'date_of_birth'          => '1995-04-12',
    'gender'                 => 'male',
    'emergency_contact_name' => 'Joseph Amina',
    'emergency_contact_phone'=> '+255700654321',
    'driving_since'          => '2018-01-01',
    'risk'                   => 'Low',
    'notes'                  => 'Self-registration',
] : [
    'id'                     => 0,
    'name'                   => '',
    'agency_id'              => '',
    'identityType'           => '',
    'license_number'         => '',
    'licenceClass'           => '',
    'license_expires_at'     => '',
    'verification'           => 'Pending',
    'operatingUse'           => '',
    'operatorPermit'         => '',
    'permitExpiry'           => '',
    'region_id'              => '',
    'district'               => '',
    'ward'                   => '',
    'address'                => '',
    'contact'                => '',
    'email'                  => '',
    'date_of_birth'          => '',
    'gender'                 => '',
    'emergency_contact_name' => '',
    'emergency_contact_phone'=> '',
    'driving_since'          => '',
    'risk'                   => '',
    'notes'                  => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="drivers" data-id="<?= (int) $driverRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Use sample details only. Record the evidence type, licence class and any applicable commercial operating permit.</span>
      <a target="_blank" rel="noopener noreferrer" href="https://oagmis.oag.go.tz/portal/acts/revised/272/download">Road Traffic Act</a>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Terms and additional details</span>
      <span><b>3</b>Evidence and review</span>
    </div>

    <!-- Step 1: Core details -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="180" required value="<?= htmlspecialchars($driverRecord['name']) ?>">
        </label>

        <label>Sponsor Agent *
          <select name="agency_id" required>
            <option value="">—</option>
            <?php foreach ($agencies as $ag): ?>
              <option value="<?= (int) $ag['id'] ?>" <?= (string) $driverRecord['agency_id'] === (string) $ag['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($ag['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Identity evidence reviewed
          <select name="identityType">
            <option value="">—</option>
            <?php foreach (['National ID', 'Passport', 'Other approved evidence'] as $idType): ?>
              <option value="<?= $idType ?>" <?= $driverRecord['identityType'] === $idType ? 'selected' : '' ?>><?= $idType ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Licence / ID *
          <input type="text" name="license_number" maxlength="120" required value="<?= htmlspecialchars($driverRecord['license_number']) ?>">
        </label>

        <label>Driving licence class
          <input type="text" name="licenceClass" maxlength="100" value="<?= htmlspecialchars($driverRecord['licenceClass']) ?>">
        </label>

        <label>Licence expiry
          <input type="date" name="license_expires_at" value="<?= htmlspecialchars($driverRecord['license_expires_at']) ?>">
        </label>

        <label>Verification result
          <select name="verification">
            <?php foreach (['Pending', 'Verified', 'Rejected'] as $ver): ?>
              <option value="<?= $ver ?>" <?= $driverRecord['verification'] === $ver ? 'selected' : '' ?>><?= $ver ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Intended operating use
          <select name="operatingUse">
            <option value="">—</option>
            <?php foreach (['Commercial passenger hire', 'Commercial goods', 'Private use'] as $use): ?>
              <option value="<?= $use ?>" <?= $driverRecord['operatingUse'] === $use ? 'selected' : '' ?>><?= $use ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Operating permit reference
          <input type="text" name="operatorPermit" maxlength="100" value="<?= htmlspecialchars($driverRecord['operatorPermit']) ?>">
        </label>

        <label>Permit expiry
          <input type="date" name="permitExpiry" value="<?= htmlspecialchars($driverRecord['permitExpiry']) ?>">
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Region *
          <select name="region_id" required>
            <option value="">—</option>
            <?php foreach ($regions as $r): ?>
              <option value="<?= (int) $r['id'] ?>" <?= (string) $driverRecord['region_id'] === (string) $r['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($r['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>District
          <input type="text" name="district" maxlength="100" value="<?= htmlspecialchars($driverRecord['district']) ?>">
        </label>

        <label>Ward
          <input type="text" name="ward" maxlength="100" value="<?= htmlspecialchars($driverRecord['ward']) ?>">
        </label>

        <label>Address
          <input type="text" name="address" maxlength="1000" value="<?= htmlspecialchars($driverRecord['address']) ?>">
        </label>

        <label>Contact * (+2556/7XXXXXXXX)
          <input type="tel" name="contact" maxlength="30" required placeholder="+255700123456" value="<?= htmlspecialchars($driverRecord['contact']) ?>">
        </label>

        <label>Email *
          <input type="email" name="email" maxlength="255" required value="<?= htmlspecialchars($driverRecord['email']) ?>">
        </label>

        <label>Date of birth
          <input type="date" name="date_of_birth" value="<?= htmlspecialchars($driverRecord['date_of_birth']) ?>">
        </label>

        <label>Gender
          <select name="gender">
            <option value="">—</option>
            <option value="male" <?= $driverRecord['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
            <option value="female" <?= $driverRecord['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
            <option value="other" <?= $driverRecord['gender'] === 'other' ? 'selected' : '' ?>>Other</option>
          </select>
        </label>

        <label>Emergency contact name
          <input type="text" name="emergency_contact_name" maxlength="180" value="<?= htmlspecialchars($driverRecord['emergency_contact_name']) ?>">
        </label>

        <label>Emergency contact phone
          <input type="tel" name="emergency_contact_phone" maxlength="30" value="<?= htmlspecialchars($driverRecord['emergency_contact_phone']) ?>">
        </label>

        <label>Driving since
          <input type="date" name="driving_since" value="<?= htmlspecialchars($driverRecord['driving_since']) ?>">
        </label>

        <label>Risk
          <select name="risk">
            <option value="">—</option>
            <?php foreach (['Low', 'Medium', 'High'] as $rk): ?>
              <option value="<?= $rk ?>" <?= $driverRecord['risk'] === $rk ? 'selected' : '' ?>><?= $rk ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="2000"><?= htmlspecialchars($driverRecord['notes']) ?></textarea>
        </label>

        <label class="span">Attachment
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $driverRecord['id'] : 'list.php' ?>">Cancel</a>
      <div class="row">
        <button type="button" id="wizardPrev" hidden>Back</button>
        <button type="button" class="primary" id="wizardNext">Continue</button>
        <button type="submit" class="primary wizard-save" id="wizardSave" hidden>
          <?= $isEdit ? 'Save record' : 'Submit application' ?>
        </button>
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

  function normaliseTzPhone(raw) {
    let digits = String(raw || '').replace(/\D+/g, '');
    if (digits.startsWith('0')) digits = '255' + digits.slice(1);
    else if (!digits.startsWith('255')) digits = '255' + digits;
    return '+' + digits;
  }

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  function clearError() {
    $msg.attr('class', '').text('');
  }

  function validateStep(currentStep) {
    clearError();
    const today = new Date().toISOString().slice(0, 10);

    if (currentStep === 0) {
      const name = form.elements.name.value.trim();
      const agencyId = form.elements.agency_id.value;
      const license = form.elements.license_number.value.trim();
      const licExpiry = form.elements.license_expires_at.value;
      const opPermit = form.elements.operatorPermit.value.trim();
      const permitExp = form.elements.permitExpiry.value;

      if (!name || name.length > 180) { showError('Name is required (max 180 characters).', form.elements.name); return false; }
      if (!agencyId) { showError('Sponsor Agent is required.', form.elements.agency_id); return false; }
      if (!license) { showError('Licence / ID is required.', form.elements.license_number); return false; }
      if (licExpiry && licExpiry <= today) { showError('Licence expiry must be after today.', form.elements.license_expires_at); return false; }
      if (permitExp && !opPermit) { showError('Permit expiry requires an operating permit reference.', form.elements.operatorPermit); return false; }
    }

    if (currentStep === 1) {
      const regionId = form.elements.region_id.value;
      const phone = normaliseTzPhone(form.elements.contact.value);
      const email = form.elements.email.value.trim().toLowerCase();
      const dob = form.elements.date_of_birth.value;
      const drivingSince = form.elements.driving_since.value;

      if (!regionId) { showError('Region is required.', form.elements.region_id); return false; }
      if (!/^\+255[67]\d{8}$/.test(phone)) {
        showError('Contact must be a valid Tanzanian mobile number (+2556/7XXXXXXXX).', form.elements.contact);
        return false;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showError('Enter a valid email address.', form.elements.email);
        return false;
      }
      if (dob && dob >= today) { showError('Date of birth must be before today.', form.elements.date_of_birth); return false; }
      if (drivingSince && drivingSince > today) { showError('Driving since cannot be in the future.', form.elements.driving_since); return false; }
    }

    if (currentStep === 2) {
      const file = form.elements.attachment.files[0];
      if (file) {
        const okTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
          showError('Attachment must be JPG, PNG, or PDF up to 2 MB.', form.elements.attachment);
          return false;
        }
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
    $('#wizardNext').prop('hidden', step === 2);
    $('#wizardSave').prop('hidden', step !== 2);

    if (step === 2) {
      const items = [
        ['Name', form.elements.name.value.trim() || '—'],
        ['Sponsor Agent', form.elements.agency_id.selectedOptions[0]?.text || '—'],
        ['Licence / ID', form.elements.license_number.value.trim() || '—'],
        ['Region', form.elements.region_id.selectedOptions[0]?.text || '—'],
        ['Contact', normaliseTzPhone(form.elements.contact.value)],
        ['Email', form.elements.email.value.trim().toLowerCase() || '—'],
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
    if (!validateStep(0) || !validateStep(1) || !validateStep(2)) return;

    /* Payload aligned to POST /api/v1/driver-applications (FormData) */
    const fd = new FormData();
    fd.append('agency_id', form.elements.agency_id.value);
    fd.append('name', form.elements.name.value.trim());
    fd.append('email', form.elements.email.value.trim().toLowerCase());
    fd.append('contact', normaliseTzPhone(form.elements.contact.value));
    fd.append('license_number', form.elements.license_number.value.trim());
    if (form.elements.region_id.value) fd.append('region_id', form.elements.region_id.value);
    if (form.elements.address.value.trim()) fd.append('address', form.elements.address.value.trim());
    if (form.elements.date_of_birth.value) fd.append('date_of_birth', form.elements.date_of_birth.value);
    if (form.elements.gender.value) fd.append('gender', form.elements.gender.value);
    if (form.elements.emergency_contact_name.value.trim()) fd.append('emergency_contact_name', form.elements.emergency_contact_name.value.trim());
    if (form.elements.emergency_contact_phone.value.trim()) fd.append('emergency_contact_phone', form.elements.emergency_contact_phone.value.trim());
    if (form.elements.driving_since.value) fd.append('driving_since', form.elements.driving_since.value);
    if (form.elements.license_expires_at.value) fd.append('license_expires_at', form.elements.license_expires_at.value);
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

    console.log('POST /api/v1/driver-applications payload:', Object.fromEntries(fd.entries()));
    $msg.attr('class', 'notice success').text('Driver record validated & payload ready (static demo mode).');
    $('#toast').text('Driver record validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

