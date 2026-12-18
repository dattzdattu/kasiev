<?php
$base   = 'frontend/';
$title  = 'Driver registration';
$public = true;
include 'frontend/includes/header.php';
?>
<style>
  .apply-card {
    max-width: 880px;
    width: 100%;
    margin: 22px auto;
    padding: 26px 30px;
    background: #fff;
    border: 1px solid #dce5ee;
    border-radius: 14px;
    box-shadow: 0 2px 8px rgba(23, 41, 66, .05);
  }
  .apply-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 16px;
    margin-bottom: 18px;
    border-bottom: 1px solid #e6edf4;
  }
  .apply-head .eyebrow {
    color: #367b79;
    font-size: .75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
  }
  .apply-head h1 {
    margin: 4px 0 2px;
    font-size: 1.55rem;
    color: #172942;
  }
  .apply-section-title {
    margin: 18px 0 10px;
    font-size: .92rem;
    font-weight: 700;
    color: #172942;
  }
  .apply-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 14px;
  }
  .apply-grid label,
  .apply-grid .apply-field {
    display: block;
    font-size: .84rem;
    font-weight: 600;
    color: #24364d;
    margin: 0;
  }
  .apply-grid label input,
  .apply-grid label select:not(.select2-hidden-accessible),
  .apply-grid .apply-field select:not(.select2-hidden-accessible),
  .apply-grid label textarea,
  .apply-grid label .select2-container,
  .apply-grid .apply-field .select2-container {
    margin-top: 5px;
    width: 100%;
  }
  .apply-grid label select.select2-hidden-accessible,
  .apply-grid .apply-field select.select2-hidden-accessible {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
    clip: rect(0, 0, 0, 0) !important;
    pointer-events: none !important;
  }
  .apply-grid .span-all {
    grid-column: 1 / -1;
  }
  .req-star {
    color: #dc2626;
    font-weight: 700;
  }
  .apply-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #e6edf4;
  }
  .apply-card .is-invalid,
  .apply-card .select2-container.is-invalid .select2-selection {
    border-color: #dc2626 !important;
    box-shadow: 0 0 0 2px rgba(220, 38, 38, .12);
  }
</style>
<div id="app">
  <header class="top site-top">
    <a href="index.php" aria-label="KasiEV">
      <img class="brand" src="frontend/assets/images/brand.webp" alt="Kasi EV, powered by ENERSCI Ltd">
    </a>
    <div class="tools">
      <select id="language" aria-label="Language">
        <option value="0" selected="">🇹🇿 &nbsp; Kiswahili</option>
        <option value="1">🇬🇧 &nbsp; English</option>
        <option value="2">🇫🇷 &nbsp; Français</option>
      </select>
    </div>
  </header>

  <main class="access-page">
    <section class="apply-card">
      <div class="apply-head">
        <div>
          <div class="eyebrow">KasiEV · Driver onboarding</div>
          <h1>Driver self-registration</h1>
          <p class="muted" style="margin:0;">Submit your details to an approved sponsoring Agent for verification.</p>
        </div>
        <a class="light-action" href="login.php" style="text-decoration:none;">← Back to sign in</a>
      </div>

      <form id="driverApplyForm" novalidate enctype="multipart/form-data">
        <div class="apply-section-title" style="margin-top:0;">Sponsor &amp; personal details</div>
        <div class="apply-grid">
          <div class="apply-field">
            <label for="agencySelect">Sponsor Agent <span class="req-star">*</span></label>
            <select name="agency_id" id="agencySelect" required>
              <option value="">Select sponsor agent</option>
            </select>
          </div>

          <label>Full name <span class="req-star">*</span>
            <input type="text" name="name" maxlength="180" required placeholder="e.g. Juma Amani">
          </label>

          <label>Email <span class="req-star">*</span>
            <input type="email" name="email" maxlength="255" required placeholder="driver@example.com">
          </label>

          <label>Mobile phone <span class="req-star">*</span>
            <input type="tel" name="contact" maxlength="30" required placeholder="+255712345678">
          </label>

          <div class="apply-field">
            <label for="regionSelect">Region</label>
            <select name="region_id" id="regionSelect">
              <option value="">Select region</option>
            </select>
          </div>

          <label>Date of birth
            <input type="date" name="date_of_birth" placeholder="DD-MMM-YYYY">
          </label>

          <div class="apply-field">
            <label for="genderSelect">Gender</label>
            <select name="gender" id="genderSelect">
              <option value="">Select gender</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
            </select>
          </div>
        </div>

        <div class="apply-section-title">Licence &amp; emergency contact</div>
        <div class="apply-grid">
          <label>Driving licence number <span class="req-star">*</span>
            <input type="text" name="license_number" maxlength="120" required placeholder="e.g. DL-2042">
          </label>

          <label>Driving since
            <input type="date" name="driving_since" placeholder="DD-MMM-YYYY">
          </label>

          <label>Licence expiry
            <input type="date" name="license_expires_at" placeholder="DD-MMM-YYYY">
          </label>

          <label>Emergency contact name
            <input type="text" name="emergency_contact_name" maxlength="180">
          </label>

          <label>Emergency contact phone
            <input type="tel" name="emergency_contact_phone" maxlength="30" placeholder="+255712345678">
          </label>
        </div>

        <div class="apply-section-title">Address &amp; supporting document</div>
        <div class="apply-grid">
          <label class="span-all">Address
            <input type="text" name="address" maxlength="1000" placeholder="Street, ward or district">
          </label>

          <label class="span-all">Notes
            <textarea name="notes" rows="2" maxlength="2000"></textarea>
          </label>

          <label class="span-all">Licence / ID document
            <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf">
            <small class="muted">JPEG, PNG, WebP or PDF up to 2 MB</small>
          </label>
        </div>

        <div class="apply-actions">
          <button type="submit" class="primary" id="submitApplyBtn">Submit application</button>
          <a class="inline" href="login.php">Already have an account? Sign in</a>
        </div>

        <p id="applyMessage" role="alert" style="margin-top:12px;"></p>
      </form>
    </section>
  </main>
</div>
<div id="toast" role="status"></div>
<?php include 'frontend/includes/footer.php'; ?>
<script>
$(function () {
  const form = document.getElementById('driverApplyForm');
  const apiBase = KV.apiBase;
  const $msg = $('#applyMessage');

  if ($.fn.select2) {
    $(form).find('select').select2({ width: '100%', minimumResultsForSearch: 0 });
  }
  if (typeof flatpickr === 'function') {
    $(form).find('input[type="date"]').each(function () {
      flatpickr(this, {
        altInput: true,
        altFormat: 'd-M-Y',
        dateFormat: 'Y-m-d',
        allowInput: true
      });
    });
  }

  function normalizeTzPhone(phone) {
    let digits = String(phone || '').replace(/\D+/g, '');
    if (digits.startsWith('0')) digits = '255' + digits.slice(1);
    else if (digits && !digits.startsWith('255')) digits = '255' + digits;
    return digits ? ('+' + digits) : String(phone || '').trim();
  }

  function markInvalid(field) {
    if (!field) return;
    $(field).addClass('is-invalid');
    const $s2 = $(field).next('.select2-container');
    if ($s2.length) $s2.addClass('is-invalid');
  }

  function clearInvalid() {
    $msg.attr('class', '').text('');
    $(form).find('.is-invalid').removeClass('is-invalid');
  }

  $.when(
    $.ajax({ url: apiBase + '/driver-registration/agencies', method: 'GET', dataType: 'json', headers: { Accept: 'application/json' } }),
    $.ajax({ url: apiBase + '/regions', method: 'GET', dataType: 'json', headers: { Accept: 'application/json' } })
  ).done(function (agRes, regRes) {
    const agencies = agRes?.[0]?.data || [];
    const regions = regRes?.[0]?.data || [];
    KV.fillSelect('#agencySelect', agencies, {
      placeholder: 'Select sponsor agent',
      value: function (a) { return a.id; },
      label: function (a) { return a.name + (a.agentCode ? ' (' + a.agentCode + ')' : ''); }
    });
    KV.fillSelect('#regionSelect', regions, {
      placeholder: 'Select region',
      value: function (r) { return r.id; },
      label: function (r) { return r.name; }
    });
  });

  $(form).on('input change', 'input, select, textarea', function () {
    $(this).removeClass('is-invalid');
    $(this).next('.select2-container').removeClass('is-invalid');
  });

  $(form).on('submit', function (e) {
    e.preventDefault();
    clearInvalid();

    const errors = [];
    const agencyId = form.elements.agency_id.value;
    const name = form.elements.name.value.trim();
    const email = form.elements.email.value.trim().toLowerCase();
    const contact = normalizeTzPhone(form.elements.contact.value.trim());
    const license = form.elements.license_number.value.trim();
    const file = form.elements.attachment.files[0];

    if (!agencyId) errors.push({ field: form.elements.agency_id, msg: 'Sponsor Agent is required.' });
    if (!name) errors.push({ field: form.elements.name, msg: 'Full name is required.' });
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push({ field: form.elements.email, msg: 'Enter a valid email address.' });
    if (!/^\+255[67]\d{8}$/.test(contact)) errors.push({ field: form.elements.contact, msg: 'Enter a valid Tanzania mobile number (e.g. +255712345678).' });
    if (!license) errors.push({ field: form.elements.license_number, msg: 'Driving licence number is required.' });
    if (file) {
      const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
      if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
        errors.push({ field: form.elements.attachment, msg: 'Attachment must be JPG, PNG, WebP or PDF up to 2 MB.' });
      }
    }

    if (errors.length) {
      errors.forEach(function (err) { markInvalid(err.field); });
      $msg.attr('class', 'notice danger').text(errors.length > 1 ? errors[0].msg + ' (' + errors.length + ' fields need attention.)' : errors[0].msg);
      errors[0].field.focus();
      return;
    }

    const fd = new FormData();
    fd.append('agency_id', agencyId);
    fd.append('name', name);
    fd.append('email', email);
    fd.append('contact', contact);
    fd.append('license_number', license);
    if (form.elements.region_id.value) fd.append('region_id', form.elements.region_id.value);
    if (form.elements.date_of_birth.value) fd.append('date_of_birth', form.elements.date_of_birth.value);
    if (form.elements.gender.value) fd.append('gender', form.elements.gender.value);
    if (form.elements.driving_since.value) fd.append('driving_since', form.elements.driving_since.value);
    if (form.elements.license_expires_at.value) fd.append('license_expires_at', form.elements.license_expires_at.value);
    if (form.elements.emergency_contact_name.value.trim()) fd.append('emergency_contact_name', form.elements.emergency_contact_name.value.trim());
    if (form.elements.emergency_contact_phone.value.trim()) fd.append('emergency_contact_phone', form.elements.emergency_contact_phone.value.trim());
    if (form.elements.address.value.trim()) fd.append('address', form.elements.address.value.trim());
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (file) fd.append('attachment', file);

    const $btn = $('#submitApplyBtn').prop('disabled', true);
    $.ajax({
      url: apiBase + '/driver-applications',
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: { Accept: 'application/json' }
    }).done(function (res) {
      form.reset();
      $('#agencySelect, #regionSelect, select[name="gender"]').val('').trigger('change.select2');
      $(form).find('input[type="date"]').each(function () { if (this._flatpickr) this._flatpickr.clear(); });
      $msg.attr('class', 'notice').text(
        (res?.message || 'Driver application submitted.') + ' Once approved by the agency, use the enrollment link to set your password and sign in.'
      );
      KV.notify('Application submitted for review.', 'success');
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not submit driver application.'));
    }).always(function () {
      $btn.prop('disabled', false);
    });
  });
});
</script>
</body>
</html>
