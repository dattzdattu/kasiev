<?php
$base   = 'frontend/';
$title  = 'Driver registration';
$public = true;
include 'frontend/includes/header.php';
?>
<style>
  .driver-access-page {
    box-sizing: border-box;
    height: calc(100vh - 66px);
    min-height: 0;
    padding: 10px 2vw;
    align-content: start;
    overflow-y: auto;
  }
  .top.site-top.driver-site-top {
    box-sizing: border-box;
    height: 66px;
    min-height: 66px;
    padding: 4px 4vw;
  }
  .driver-site-top .brand {
    width: 150px;
  }
  .driver-site-top .tools select {
    box-sizing: border-box;
    min-height: 40px;
    height: 40px;
    padding: 6px 28px 6px 12px;
    line-height: 1.2;
    vertical-align: middle;
  }
  .driver-apply-card {
    max-width: 1280px;
    width: 100%;
    margin: 0 auto;
    padding: 10px 18px;
    background: #fff;
    border: 1px solid #dce5ee;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(23, 41, 66, .05);
  }
  .apply-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-bottom: 8px;
    margin-bottom: 8px;
    border-bottom: 1px solid #e6edf4;
  }
  .apply-head .eyebrow {
    color: #367b79;
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
  }
  .apply-head h1 {
    margin: 3px 0 2px;
    font-size: 1.18rem;
    line-height: 1.2;
    color: #172942;
  }
  .apply-head p.muted {
    font-size: .82rem;
    line-height: 1.45;
  }
  .apply-section-title {
    margin: 9px 0 5px;
    font-size: .76rem;
    font-weight: 700;
    color: #526178;
  }
  .apply-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 7px 10px;
  }
  .apply-grid label,
  .apply-grid .apply-field {
    display: block;
    font-size: .72rem;
    line-height: 1.35;
    font-weight: 600;
    color: #526178;
    margin: 0;
  }
  .apply-grid label input,
  .apply-grid label select:not(.select2-hidden-accessible),
  .apply-grid .apply-field select:not(.select2-hidden-accessible),
  .apply-grid label textarea,
  .apply-grid label .select2-container,
  .apply-grid .apply-field .select2-container {
    margin-top: 3px;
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
  .driver-apply-card input:not([type="file"]),
  .driver-apply-card select:not(.select2-hidden-accessible),
  .driver-apply-card textarea,
  .driver-apply-card .select2-container--default .select2-selection--single {
    min-height: 32px;
    border-radius: 6px;
    font-size: .76rem;
    color: #526178;
  }
  .driver-apply-card input:not([type="file"]),
  .driver-apply-card select:not(.select2-hidden-accessible),
  .driver-apply-card textarea {
    padding: 6px 8px;
  }
  .driver-apply-card .select2-container--default .select2-selection--single {
    height: 32px;
  }
  .driver-apply-card .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 30px;
    padding-left: 8px;
    font-size: .76rem;
    color: #526178;
  }
  .driver-apply-card .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 30px;
  }
  .driver-apply-card .driver-address-field {
    grid-column: span 2;
  }
  .driver-apply-card .driver-notes-field {
    grid-column: span 1;
  }
  .driver-apply-card .driver-document-field {
    grid-column: 1 / -1;
  }
  .driver-apply-card input[type="file"],
  .driver-apply-card small.muted {
    font-size: .76rem;
  }
  .driver-apply-card input[type="file"] {
    max-height: 34px;
    padding: 4px;
  }
  .driver-apply-card textarea {
    min-height: 44px;
  }
  .req-star {
    color: #dc2626;
    font-weight: 700;
  }
  .apply-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-top: 9px;
    padding-top: 8px;
    border-top: 1px solid #e6edf4;
  }
  .driver-apply-card .primary,
  .driver-apply-card .light-action,
  .driver-apply-card .inline {
    min-height: 32px;
    padding: 6px 10px;
    border-radius: 7px;
    font-size: .74rem;
  }
  .driver-apply-card .inline {
    padding-inline: 4px;
  }
  .driver-apply-card #applyMessage {
    font-size: .8rem;
    line-height: 1.45;
  }
  .driver-apply-card .flatpickr-calendar {
    max-width: min(315px, calc(100vw - 24px));
    font-size: .76rem;
    box-shadow: 0 8px 24px rgba(23, 41, 66, .16);
  }
  .driver-apply-card .primary[aria-busy="true"] {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    opacity: .82;
    cursor: wait;
  }
  .driver-submit-spinner {
    width: 13px;
    height: 13px;
    border: 2px solid rgba(255, 255, 255, .5);
    border-top-color: #fff;
    border-radius: 50%;
    animation: driver-submit-spin .7s linear infinite;
  }
  @keyframes driver-submit-spin {
    to { transform: rotate(360deg); }
  }
  .apply-card .is-invalid,
  .apply-card .select2-container.is-invalid .select2-selection {
    border-color: #dc2626 !important;
    box-shadow: 0 0 0 2px rgba(220, 38, 38, .12);
  }
  @media (max-width: 700px) {
    .driver-access-page {
      height: auto;
      min-height: 0;
      padding: 8px 12px 12px;
      align-content: start;
    }
    .driver-apply-card {
      padding: 12px;
      border-radius: 12px;
    }
    .apply-head {
      align-items: flex-start;
    }
    .apply-head h1 {
      font-size: 1.2rem;
    }
    .apply-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 7px;
    }
    .driver-apply-card .driver-address-field,
    .driver-apply-card .driver-notes-field,
    .driver-apply-card .driver-document-field {
      grid-column: 1 / -1;
    }
  }
  @media (max-width: 480px) {
    .apply-grid {
      grid-template-columns: minmax(0, 1fr);
    }
  }
</style>
<div id="app">
  <header class="top site-top driver-site-top">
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

  <main class="access-page driver-access-page">
    <section class="apply-card driver-apply-card">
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

          <label>Date of birth <span class="req-star">*</span>
            <input type="date" name="date_of_birth" required max="<?= (new DateTimeImmutable('today', new DateTimeZone('Africa/Dar_es_Salaam')))->modify('-18 years')->format('Y-m-d') ?>" placeholder="DD-MMM-YYYY">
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
            <input type="date" name="driving_since" max="<?= (new DateTimeImmutable('today', new DateTimeZone('Africa/Dar_es_Salaam')))->format('Y-m-d') ?>" placeholder="DD-MMM-YYYY">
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
        <div class="apply-grid driver-doc-grid">
          <label class="span-all driver-address-field">Address
            <input type="text" name="address" maxlength="1000" placeholder="Street, ward or district">
          </label>

          <label class="span-all driver-notes-field">Notes
            <textarea name="notes" rows="2" maxlength="2000"></textarea>
          </label>

          <label class="span-all driver-document-field">Licence / ID document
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
        allowInput: true,
        disableMobile: true,
        static: false,
        position: 'auto'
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
    const dateOfBirth = form.elements.date_of_birth.value;
    const drivingSince = form.elements.driving_since.value;
    const license = form.elements.license_number.value.trim();
    const file = form.elements.attachment.files[0];

    if (!agencyId) errors.push({ field: form.elements.agency_id, msg: 'Sponsor Agent is required.' });
    if (!name) errors.push({ field: form.elements.name, msg: 'Full name is required.' });
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push({ field: form.elements.email, msg: 'Enter a valid email address.' });
    if (!/^\+255[67]\d{8}$/.test(contact)) errors.push({ field: form.elements.contact, msg: 'Enter a valid Tanzania mobile number (e.g. +255712345678).' });
    if (!dateOfBirth) errors.push({ field: form.elements.date_of_birth, msg: 'Date of birth is required.' });
    else if (dateOfBirth > form.elements.date_of_birth.max) errors.push({ field: form.elements.date_of_birth, msg: 'Driver must be at least 18 years old.' });
    if (drivingSince && drivingSince > form.elements.driving_since.max) errors.push({ field: form.elements.driving_since, msg: 'Driving since cannot be a future date.' });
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
    fd.append('date_of_birth', dateOfBirth);
    if (form.elements.gender.value) fd.append('gender', form.elements.gender.value);
    if (form.elements.driving_since.value) fd.append('driving_since', form.elements.driving_since.value);
    if (form.elements.license_expires_at.value) fd.append('license_expires_at', form.elements.license_expires_at.value);
    if (form.elements.emergency_contact_name.value.trim()) fd.append('emergency_contact_name', form.elements.emergency_contact_name.value.trim());
    if (form.elements.emergency_contact_phone.value.trim()) fd.append('emergency_contact_phone', form.elements.emergency_contact_phone.value.trim());
    if (form.elements.address.value.trim()) fd.append('address', form.elements.address.value.trim());
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (file) fd.append('attachment', file);

    const $btn = $('#submitApplyBtn');
    const originalButtonHtml = $btn.html();
    $btn.prop('disabled', true)
      .attr('aria-busy', 'true')
      .html('<span class="driver-submit-spinner" aria-hidden="true"></span><span>Submitting...</span>');
    let applicationSubmitted = false;
    $.ajax({
      url: apiBase + '/driver-applications',
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: { Accept: 'application/json' }
    }).done(function (res) {
      applicationSubmitted = true;
      form.reset();
      $('#agencySelect, #regionSelect, select[name="gender"]').val('').trigger('change.select2');
      $(form).find('input[type="date"]').each(function () { if (this._flatpickr) this._flatpickr.clear(); });
      $msg.attr('class', 'notice').text(
        (res?.message || 'Driver application submitted.') + ' Once approved by the agency, use the enrollment link to set your password and sign in.'
      );
      setTimeout(function () {
        window.location.href = new URL('index.php', window.location.href).href;
      }, 1200);
      KV.notify('Application submitted for review.', 'success');
    }).fail(function (xhr) {
      $btn.html(originalButtonHtml).removeAttr('aria-busy');
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not submit driver application.'));
    }).always(function () {
      if (!applicationSubmitted) $btn.prop('disabled', false);
    });
  });
});
</script>
</body>
</html>
