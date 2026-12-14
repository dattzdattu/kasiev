<?php
$base        = '../../';
$editId      = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $editId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Agent applications';
$activePage  = 'agents';
$crumb       = 'Commercial';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

/* Static regions from kasiev.regions table (replace with GET /api/v1/regions on integration) */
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

/* Static record for edit mode (aligned with reference fields + kasiev.agencies) */
$record = $isEdit ? [
    'id'                    => $editId,
    'name'                  => 'Example Agency',
    'businessType'          => 'Company',
    'registrationAuthority' => 'BRELA',
    'businessId'            => 'BUS-001',
    'taxId'                 => 'TIN-001',
    'permitRef'             => 'PRM-2026-01',
    'permitExpiry'          => '2027-12-31',
    'contactName'           => 'Agency Owner',
    'license'               => 'LIC-001',
    'region_id'             => 1,
    'district'              => 'Ilala',
    'ward'                  => 'Kivukoni',
    'address'               => 'Dar es Salaam, Tanzania',
    'contact'               => '+255700000000',
    'email'                 => 'agent@gmail.com',
    'onboardingDate'        => '2026-12-10',
    'risk'                  => 'Low',
    'rating'                => '4',
    'notes'                 => 'Postman test',
] : [
    'id'                    => 0,
    'name'                  => '',
    'businessType'          => '',
    'registrationAuthority' => '',
    'businessId'            => '',
    'taxId'                 => '',
    'permitRef'             => '',
    'permitExpiry'          => '',
    'contactName'           => '',
    'license'               => '',
    'region_id'             => '',
    'district'              => '',
    'ward'                  => '',
    'address'               => '',
    'contact'               => '',
    'email'                 => '',
    'onboardingDate'        => date('Y-m-d'),
    'risk'                  => '',
    'rating'                => '',
    'notes'                 => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="agents" data-id="<?= (int) $record['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Use sample business details. Review registration and permit references when required.</span>
      <a target="_blank" rel="noopener noreferrer" href="https://www.brela.go.tz/services/registration-of-companies">BRELA</a>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Terms and additional details</span>
      <span><b>3</b>Evidence and review</span>
    </div>

    <!-- Step 1: Core details (matches reference recordSections.agents[0] + name/license) -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="180" required value="<?= htmlspecialchars($record['name']) ?>">
        </label>

        <label>Business structure
          <select name="businessType">
            <option value="">—</option>
            <?php foreach (['Sole proprietor', 'Partnership', 'Company', 'Other'] as $opt): ?>
              <option value="<?= $opt ?>" <?= $record['businessType'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Business registry
          <input type="text" name="registrationAuthority" maxlength="100" value="<?= htmlspecialchars($record['registrationAuthority']) ?>">
        </label>

        <label>Business registration
          <input type="text" name="businessId" maxlength="120" value="<?= htmlspecialchars($record['businessId']) ?>">
        </label>

        <label>Tax ID
          <input type="text" name="taxId" maxlength="120" value="<?= htmlspecialchars($record['taxId']) ?>">
        </label>

        <label>Business permit reference
          <input type="text" name="permitRef" maxlength="100" value="<?= htmlspecialchars($record['permitRef']) ?>">
        </label>

        <label>Permit expiry
          <input type="date" name="permitExpiry" value="<?= htmlspecialchars($record['permitExpiry']) ?>">
        </label>

        <label>Contact person
          <input type="text" name="contactName" maxlength="180" value="<?= htmlspecialchars($record['contactName']) ?>">
        </label>

        <label>Licence / ID <?= $isEdit ? '' : '*' ?>
          <input type="text" name="license" maxlength="120" <?= $isEdit ? '' : 'required' ?> value="<?= htmlspecialchars($record['license']) ?>">
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details (matches reference recordSections.agents[1] + kasiev_be password) -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Region *
          <select name="region_id" required>
            <option value="">—</option>
            <?php foreach ($regions as $r): ?>
              <option value="<?= (int) $r['id'] ?>" <?= (string) $record['region_id'] === (string) $r['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($r['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>District
          <input type="text" name="district" maxlength="100" value="<?= htmlspecialchars($record['district']) ?>">
        </label>

        <label>Ward
          <input type="text" name="ward" maxlength="100" value="<?= htmlspecialchars($record['ward']) ?>">
        </label>

        <label>Address <?= $isEdit ? '' : '*' ?>
          <input type="text" name="address" maxlength="1000" <?= $isEdit ? '' : 'required' ?> value="<?= htmlspecialchars($record['address']) ?>">
        </label>

        <label>Contact <?= $isEdit ? '' : '*' ?>
          <input type="tel" name="contact" maxlength="30" <?= $isEdit ? '' : 'required' ?> placeholder="+255700000000" value="<?= htmlspecialchars($record['contact']) ?>">
        </label>

        <label>Email *
          <input type="email" name="email" maxlength="255" required value="<?= htmlspecialchars($record['email']) ?>">
        </label>

        <label>Onboarding date
          <input type="date" name="onboardingDate" value="<?= htmlspecialchars($record['onboardingDate']) ?>">
        </label>

        <label>Risk
          <select name="risk">
            <option value="">—</option>
            <?php foreach (['Low', 'Medium', 'High'] as $risk): ?>
              <option value="<?= $risk ?>" <?= $record['risk'] === $risk ? 'selected' : '' ?>><?= $risk ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Rating (1–5)
          <input type="number" name="rating" min="1" max="5" step="0.1" value="<?= htmlspecialchars($record['rating']) ?>">
        </label>

        <?php if (!$isEdit): ?>
          <label>Account password * (min 12 chars)
            <input type="password" name="password" minlength="12" required autocomplete="new-password">
          </label>
          <label>Confirm password *
            <input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password">
          </label>
        <?php endif; ?>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($record['notes']) ?></textarea>
        </label>

        <label class="span">Attachment
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $record['id'] : 'list.php' ?>">Cancel</a>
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
      const license = form.elements.license.value.trim();
      const permitExpiry = form.elements.permitExpiry.value;
      const permitRef = form.elements.permitRef.value.trim();

      if (!name || name.length > 180) {
        showError('Name is required (max 180 characters).', form.elements.name);
        return false;
      }
      if (!isEdit && !license) {
        showError('Licence / ID is required.', form.elements.license);
        return false;
      }
      if (permitExpiry && !permitRef) {
        showError('Permit expiry requires a business permit reference.', form.elements.permitRef);
        return false;
      }
    }

    if (currentStep === 1) {
      const regionId = form.elements.region_id.value;
      const address = form.elements.address.value.trim();
      const contact = form.elements.contact.value.trim();
      const email = form.elements.email.value.trim().toLowerCase();
      const rating = form.elements.rating.value;

      if (!regionId) {
        showError('Region is required.', form.elements.region_id);
        return false;
      }
      if (!isEdit && !address) {
        showError('Address is required.', form.elements.address);
        return false;
      }
      if (!isEdit && (!contact || contact.replace(/\D/g, '').length < 7)) {
        showError('Contact phone is required (min 7 digits).', form.elements.contact);
        return false;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showError('Enter a valid email address.', form.elements.email);
        return false;
      }
      if (rating !== '' && (Number(rating) < 1 || Number(rating) > 5)) {
        showError('Rating must be between 1 and 5.', form.elements.rating);
        return false;
      }
      if (!isEdit) {
        const pw = form.elements.password.value;
        const pwc = form.elements.password_confirmation.value;
        if (pw.length < 12) {
          showError('Password must be at least 12 characters.', form.elements.password);
          return false;
        }
        if (pw !== pwc) {
          showError('Passwords do not match.', form.elements.password_confirmation);
          return false;
        }
      }
    }

    if (currentStep === 2) {
      const file = form.elements.attachment.files[0];
      if (file) {
        const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
          showError('Attachment must be JPG, PNG, WebP, or PDF up to 2 MB.', form.elements.attachment);
          return false;
        }
      }
    }

    return true;
  }

  function renderReview() {
    const regionText = form.elements.region_id.selectedOptions[0]?.text || '—';
    const items = [
      ['Name', form.elements.name.value.trim() || '—'],
      ['Business structure', form.elements.businessType.value || '—'],
      ['Licence / ID', form.elements.license.value.trim() || '—'],
      ['Region', regionText],
      ['Contact', form.elements.contact.value.trim() || '—'],
      ['Email', form.elements.email.value.trim().toLowerCase() || '—'],
      ['Risk', form.elements.risk.value || '—'],
    ];
    $('#wizardReview').html(items.map(function (pair) {
      return '<div><small>' + $('<div>').text(pair[0]).html() + '</small><b>' + $('<div>').text(pair[1]).html() + '</b></div>';
    }).join(''));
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

    if (step === 2) renderReview();
  }

  $('#wizardNext').on('click', function () {
    if (validateStep(step)) setStep(step + 1);
  });

  $('#wizardPrev').on('click', function () {
    clearError();
    setStep(Math.max(0, step - 1));
  });

  $(form).on('input change', clearError);

  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0) || !validateStep(1) || !validateStep(2)) return;

    const email = form.elements.email.value.trim().toLowerCase();

    if (!isEdit) {
      /* Payload mapped to POST /api/v1/agent-applications */
      const fd = new FormData();
      fd.append('name', form.elements.name.value.trim());
      fd.append('region_id', form.elements.region_id.value);
      fd.append('contact', form.elements.contact.value.trim());
      fd.append('email', email);
      fd.append('password', form.elements.password.value);
      fd.append('password_confirmation', form.elements.password_confirmation.value);
      fd.append('address', form.elements.address.value.trim());
      fd.append('license', form.elements.license.value.trim());
      if (form.elements.businessId.value.trim()) fd.append('business_id', form.elements.businessId.value.trim());
      if (form.elements.taxId.value.trim()) fd.append('tax_id', form.elements.taxId.value.trim());
      if (form.elements.contactName.value.trim()) fd.append('contact_name', form.elements.contactName.value.trim());
      if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
      if (form.elements.attachment.files[0]) fd.append('attachment', form.elements.attachment.files[0]);

      console.log('POST /api/v1/agent-applications payload:', Object.fromEntries(fd.entries()));
    } else {
      /* Payload mapped to PATCH /api/v1/agencies/{id} */
      const payload = {
        name: form.elements.name.value.trim(),
        region_id: Number(form.elements.region_id.value),
        business_id: form.elements.businessId.value.trim() || null,
        tax_id: form.elements.taxId.value.trim() || null,
        license_number: form.elements.license.value.trim() || null,
        contact_name: form.elements.contactName.value.trim() || null,
        email: email,
        phone: form.elements.contact.value.trim() || null,
        address: form.elements.address.value.trim() || null,
        onboarding_date: form.elements.onboardingDate.value || null,
        risk_level: form.elements.risk.value || null,
        rating: form.elements.rating.value !== '' ? Number(form.elements.rating.value) : null,
        notes: form.elements.notes.value.trim() || null
      };
      console.log('PATCH /api/v1/agencies/' + form.dataset.id + ' payload:', payload);
    }

    $msg.attr('class', 'notice success').text('Validated & payload ready (static demo mode).');
    $('#toast').text('Agent record validated.');
  });

  setStep(0);
});
</script>
</body>
</html>
