<?php
$base        = '../../';
$editId      = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $editId > 0;
$title       = $isEdit ? 'Edit Agent #' . $editId : 'New Agent';
$activePage  = 'agents';
$crumb       = $isEdit ? 'Edit Agent' : 'New Agent';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back to Agents</a>';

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

/* Static record for edit mode (aligned with kasiev.agencies) */
$record = $isEdit ? [
    'id'              => $editId,
    'name'            => 'Example Agency',
    'region_id'       => 1,
    'contact'         => '+255700000000',
    'email'           => 'agent@gmail.com',
    'contact_name'    => 'Agency Owner',
    'business_id'     => 'BUS-001',
    'tax_id'          => 'TIN-001',
    'license'         => 'LIC-001',
    'address'         => 'Dar es Salaam, Tanzania',
    'onboarding_date' => '2026-12-10',
    'risk_level'      => 'Low',
    'rating'          => '4.5',
    'notes'           => 'Postman test',
] : [
    'id'              => 0,
    'name'            => '',
    'region_id'       => '',
    'contact'         => '',
    'email'           => '',
    'contact_name'    => '',
    'business_id'     => '',
    'tax_id'          => '',
    'license'         => '',
    'address'         => '',
    'onboarding_date' => date('Y-m-d'),
    'risk_level'      => '',
    'rating'          => '',
    'notes'           => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel" id="editor">
  <div class="editor-guidance">
    <span>
      <?= $isEdit
        ? 'Update approved agency details. Fields match PATCH /api/v1/agencies/{id}.'
        : 'Submit a new Agent onboarding application. Fields match POST /api/v1/agent-applications.' ?>
    </span>
    <a href="list.php">View all agents</a>
  </div>

  <form id="agentForm" novalidate enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">

    <div class="wizard-page">
      <h2>Business &amp; Registration</h2>
      <div class="fields">
        <label>Agency / Business name *
          <input type="text" name="name" maxlength="180" required value="<?= htmlspecialchars($record['name']) ?>">
        </label>

        <label>Region *
          <select name="region_id" required>
            <option value="">Select region</option>
            <?php foreach ($regions as $r): ?>
              <option value="<?= (int) $r['id'] ?>" <?= (string) $record['region_id'] === (string) $r['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($r['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label><?= $isEdit ? 'Licence number' : 'Licence / ID *' ?>
          <input type="text" name="<?= $isEdit ? 'license_number' : 'license' ?>" maxlength="120" <?= $isEdit ? '' : 'required' ?> value="<?= htmlspecialchars($record['license']) ?>">
        </label>

        <label>Business registration ID
          <input type="text" name="business_id" maxlength="120" value="<?= htmlspecialchars($record['business_id']) ?>">
        </label>

        <label>Tax ID (TIN)
          <input type="text" name="tax_id" maxlength="120" value="<?= htmlspecialchars($record['tax_id']) ?>">
        </label>

        <label>Contact person
          <input type="text" name="contact_name" maxlength="180" value="<?= htmlspecialchars($record['contact_name']) ?>">
        </label>
      </div>
    </div>

    <div class="wizard-page" style="margin-top:22px;">
      <h2>Contact &amp; Account</h2>
      <div class="fields">
        <label><?= $isEdit ? 'Phone' : 'Contact phone *' ?>
          <input type="tel" name="<?= $isEdit ? 'phone' : 'contact' ?>" maxlength="30" <?= $isEdit ? '' : 'required' ?> placeholder="+255700000000" value="<?= htmlspecialchars($record['contact']) ?>">
        </label>

        <label>Email *
          <input type="email" name="email" maxlength="255" required value="<?= htmlspecialchars($record['email']) ?>">
        </label>

        <label class="span">Address <?= $isEdit ? '' : '*' ?>
          <input type="text" name="address" maxlength="1000" <?= $isEdit ? '' : 'required' ?> value="<?= htmlspecialchars($record['address']) ?>">
        </label>

        <?php if (!$isEdit): ?>
          <label>Account password * (min 12 chars)
            <input type="password" name="password" minlength="12" required autocomplete="new-password">
          </label>
          <label>Confirm password *
            <input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password">
          </label>
          <label class="span">Attachment (PDF / JPEG / PNG · max 2 MB)
            <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf">
          </label>
        <?php else: ?>
          <label>Onboarding date
            <input type="date" name="onboarding_date" value="<?= htmlspecialchars($record['onboarding_date']) ?>">
          </label>
          <label>Risk level
            <select name="risk_level">
              <option value="">—</option>
              <?php foreach (['Low', 'Medium', 'High'] as $risk): ?>
                <option value="<?= $risk ?>" <?= $record['risk_level'] === $risk ? 'selected' : '' ?>><?= $risk ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Rating (0–5)
            <input type="number" name="rating" min="0" max="5" step="0.1" value="<?= htmlspecialchars($record['rating']) ?>">
          </label>
        <?php endif; ?>

        <label class="span">Notes
          <textarea name="notes" rows="3" maxlength="<?= $isEdit ? '2000' : '700' ?>"><?= htmlspecialchars($record['notes']) ?></textarea>
        </label>
      </div>
    </div>

    <p id="formMessage" role="alert"></p>

    <div class="wizard-footer">
      <a class="light-action" href="list.php">Cancel</a>
      <button type="submit" class="primary" id="saveAgentBtn">
        <?= $isEdit ? 'Save changes' : 'Submit application' ?>
      </button>
    </div>
  </form>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const form = document.getElementById('agentForm');
  const isEdit = <?= $isEdit ? 'true' : 'false' ?>;
  const $msg = $('#formMessage');

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  $(form).on('input change', function () {
    $msg.attr('class', '').text('');
  });

  $(form).on('submit', function (e) {
    e.preventDefault();

    const name = form.elements.name.value.trim();
    const regionId = form.elements.region_id.value;
    const email = form.elements.email.value.trim().toLowerCase();
    const contactEl = isEdit ? form.elements.phone : form.elements.contact;
    const contact = contactEl.value.trim();
    const address = form.elements.address.value.trim();

    if (!name || name.length > 180) {
      return showError('Enter a valid agency name (max 180 characters).', form.elements.name);
    }
    if (!regionId) {
      return showError('Select a region.', form.elements.region_id);
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return showError('Enter a valid email address.', form.elements.email);
    }

    if (!isEdit) {
      const license = form.elements.license.value.trim();
      const password = form.elements.password.value;
      const confirm = form.elements.password_confirmation.value;
      const file = form.elements.attachment.files[0];

      if (!contact || contact.replace(/\D/g, '').length < 7) {
        return showError('Enter a valid contact phone number.', contactEl);
      }
      if (!license) {
        return showError('Enter a licence or registration number.', form.elements.license);
      }
      if (!address) {
        return showError('Enter the business address.', form.elements.address);
      }
      if (password.length < 12) {
        return showError('Password must be at least 12 characters.', form.elements.password);
      }
      if (password !== confirm) {
        return showError('Passwords do not match.', form.elements.password_confirmation);
      }
      if (file) {
        const okTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
          return showError('Attachment must be JPG, PNG, or PDF up to 2 MB.', form.elements.attachment);
        }
      }

      /* Ready for POST /api/v1/agent-applications */
      const payload = new FormData(form);
      payload.set('email', email);
      console.log('POST /api/v1/agent-applications payload:', Object.fromEntries(payload.entries()));
    } else {
      const rating = form.elements.rating.value;
      if (rating !== '' && (Number(rating) < 0 || Number(rating) > 5)) {
        return showError('Rating must be between 0 and 5.', form.elements.rating);
      }

      /* Ready for PATCH /api/v1/agencies/{id} */
      const payload = {
        name: name,
        region_id: Number(regionId),
        business_id: form.elements.business_id.value.trim() || null,
        tax_id: form.elements.tax_id.value.trim() || null,
        license_number: form.elements.license_number.value.trim() || null,
        contact_name: form.elements.contact_name.value.trim() || null,
        email: email,
        phone: contact || null,
        address: address || null,
        onboarding_date: form.elements.onboarding_date.value || null,
        risk_level: form.elements.risk_level.value || null,
        rating: rating !== '' ? Number(rating) : null,
        notes: form.elements.notes.value.trim() || null
      };
      console.log('PATCH /api/v1/agencies/' + form.elements.id.value + ' payload:', payload);
    }

    $msg.attr('class', 'notice success').text('Validated & payload ready (static demo mode).');
    $('#toast').text('Agent form validated successfully.');
  });
});
</script>
</body>
</html>

